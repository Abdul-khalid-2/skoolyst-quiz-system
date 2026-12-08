<?php
/**
 * Security helpers: client IP, login throttling, Content-Security-Policy nonce and response headers.
 */

const LOGIN_MAX_FAILURES_PER_EMAIL = 5;
const LOGIN_MAX_FAILURES_PER_IP = 20;
const LOGIN_WINDOW_MINUTES = 15;

/**
 * The visitor's IP. Uses REMOTE_ADDR unless TRUSTED_PROXY_HEADER is set in .env
 * (e.g. CF-Connecting-IP behind Cloudflare, X-Forwarded-For behind a load balancer) -
 * forwarded headers are spoofable, so they are only read when you opt in.
 */
function client_ip(): string {
    $header = trim((string) ($_ENV['TRUSTED_PROXY_HEADER'] ?? ''));
    if ($header !== '') {
        $key = 'HTTP_' . strtoupper(str_replace('-', '_', $header));
        $first = trim(explode(',', (string) ($_SERVER[$key] ?? ''))[0]);
        if ($first !== '' && filter_var($first, FILTER_VALIDATE_IP)) {
            return $first;
        }
    }
    return (string) ($_SERVER['REMOTE_ADDR'] ?? '');
}

function login_throttle_hashes(string $email): array {
    return [hash('sha256', strtolower(trim($email))), hash('sha256', client_ip())];
}

/**
 * True when this email or IP has too many recent failed logins.
 * Fails open (returns false) if the mcq_login_attempts table is missing, so a forgotten
 * migration can never lock everyone out.
 */
function login_is_throttled(string $email): bool {
    try {
        [$emailHash, $ipHash] = login_throttle_hashes($email);
        $since = date('Y-m-d H:i:s', time() - LOGIN_WINDOW_MINUTES * 60);
        $stmt = \Skoolyst\Core\Database::connection()->prepare(
            'SELECT COALESCE(SUM(email_hash = ?), 0) AS by_email, COALESCE(SUM(ip_hash = ?), 0) AS by_ip
             FROM mcq_login_attempts WHERE created_at >= ? AND (email_hash = ? OR ip_hash = ?)'
        );
        $stmt->execute([$emailHash, $ipHash, $since, $emailHash, $ipHash]);
        $row = $stmt->fetch(\PDO::FETCH_ASSOC) ?: [];
        return (int) ($row['by_email'] ?? 0) >= LOGIN_MAX_FAILURES_PER_EMAIL
            || (int) ($row['by_ip'] ?? 0) >= LOGIN_MAX_FAILURES_PER_IP;
    } catch (\Throwable $e) {
        error_log('login throttle unavailable: ' . $e->getMessage());
        return false;
    }
}

function login_record_failure(string $email): void {
    try {
        [$emailHash, $ipHash] = login_throttle_hashes($email);
        $pdo = \Skoolyst\Core\Database::connection();
        $pdo->prepare('INSERT INTO mcq_login_attempts (email_hash, ip_hash, created_at) VALUES (?, ?, ?)')
            ->execute([$emailHash, $ipHash, date('Y-m-d H:i:s')]);

        // Housekeeping: now and then drop rows older than a day.
        if (random_int(1, 50) === 1) {
            $pdo->prepare('DELETE FROM mcq_login_attempts WHERE created_at < ?')
                ->execute([date('Y-m-d H:i:s', time() - 86400)]);
        }
    } catch (\Throwable $e) {
        error_log('login throttle unavailable: ' . $e->getMessage());
    }
}

function login_clear_failures(string $email): void {
    try {
        [$emailHash] = login_throttle_hashes($email);
        \Skoolyst\Core\Database::connection()
            ->prepare('DELETE FROM mcq_login_attempts WHERE email_hash = ?')
            ->execute([$emailHash]);
    } catch (\Throwable $e) {
        error_log('login throttle unavailable: ' . $e->getMessage());
    }
}

/** Per-request random value that lets our own inline <script nonce="..."> run under the CSP. */
function csp_nonce(): string {
    static $nonce = null;
    return $nonce ??= base64_encode(random_bytes(16));
}

function request_is_https(): bool {
    return (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
}

/**
 * Sends the security headers that need PHP (HSTS, CSP with nonce, no-store on private pages).
 * CSP_MODE in .env: "report" (default, only logs violations in the browser console),
 * "enforce" (blocks them) or "off".
 */
function send_security_headers(): void {
    if (headers_sent()) return;

    header_remove('X-Powered-By');
    header('Cross-Origin-Opener-Policy: same-origin-allow-popups');

    $host = strtolower((string) preg_replace('/:\d+$/', '', (string) ($_SERVER['HTTP_HOST'] ?? '')));
    $isLocal = $host === '' || $host === 'localhost' || $host === '127.0.0.1' || str_ends_with($host, '.test') || str_ends_with($host, '.local');

    if (request_is_https() && !$isLocal) {
        $maxAge = max(0, (int) ($_ENV['HSTS_MAX_AGE'] ?? 31536000));
        if ($maxAge > 0) header('Strict-Transport-Security: max-age=' . $maxAge);
    }

    // Pages with personal or admin content must not be kept in the browser/proxy cache.
    $path = (string) parse_url((string) ($_SERVER['REQUEST_URI'] ?? '/'), PHP_URL_PATH);
    if (preg_match('#(^|/)(dashboard|login|register)(/|$)|/mock-tests/[^/]+/(take|result)$|/topics/[^/]+/result$#', $path)) {
        header('Cache-Control: no-store, max-age=0');
    }

    $mode = strtolower(trim((string) ($_ENV['CSP_MODE'] ?? 'report')));
    if ($mode === 'off') return;

    $nonce = csp_nonce();
    $policy = implode('; ', [
        "default-src 'self'",
        "script-src 'self' 'nonce-{$nonce}' https://cdn.jsdelivr.net",
        "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
        "font-src 'self' https://cdn.jsdelivr.net data:",
        "img-src 'self' data: https:",
        "connect-src 'self'",
        "frame-ancestors 'self'",
        "base-uri 'self'",
        "form-action 'self'",
        "object-src 'none'",
    ]);

    header(($mode === 'enforce' ? 'Content-Security-Policy' : 'Content-Security-Policy-Report-Only') . ': ' . $policy);
}

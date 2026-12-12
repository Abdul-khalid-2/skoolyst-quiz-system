<?php
function route(string $name, mixed $params = null): string {
    return url(\Skoolyst\Core\Router::urlFor($name, $params));
}

/**
 * URL of a file in /public. Local files get ?v=<last-modified time>, so browsers can cache them for a
 * year and still pick up a change immediately after you deploy.
 */
function asset(string $path): string {
    $url = url($path);
    $clean = ltrim($path, '/');
    if ($clean !== '' && !str_contains($clean, '..') && !str_contains($clean, '?')) {
        $file = dirname(__DIR__, 2) . '/public/' . $clean;
        if (is_file($file)) {
            $url .= '?v=' . (int) filemtime($file);
        }
    }
    return $url;
}

/**
 * Like asset(), but serves the minified copy (style.min.css / app.min.js) when it exists and was built from
 * the current source. Run `npm run build:assets` after editing a CSS/JS file; if you forget, the readable
 * source is served automatically, so a stale minified file can never reach visitors.
 */
function asset_min(string $path): string {
    static $memo = [];
    if (isset($memo[$path])) return asset($memo[$path]);

    $chosen = $path;
    if (!config('app.debug', false) && preg_match('/\.(css|js)$/', $path)) {
        $min = (string) preg_replace('/\.(css|js)$/', '.min.$1', $path);
        $root = dirname(__DIR__, 2) . '/public/';
        $srcFile = $root . ltrim($path, '/');
        $minFile = $root . ltrim($min, '/');
        if (is_file($srcFile) && is_file($minFile)) {
            $head = (string) @file_get_contents($minFile, false, null, 0, 80);
            if (preg_match('#^/\*sk-src:([0-9a-f]{40})\*/#', $head, $m) && hash_equals($m[1], sha1_file($srcFile))) {
                $chosen = $min;
            }
        }
    }

    $memo[$path] = $chosen;
    return asset($chosen);
}

/**
 * Public origin (scheme + host) of the site. Prefers the host from APP_URL so a spoofed
 * Host header can never leak into canonical URLs, OG tags or JSON-LD. Falls back to the
 * request host only for local development (APP_URL pointing at localhost).
 */
function site_origin(): string {
    $appUrl = trim((string) ($_ENV['APP_URL'] ?? ''));
    $parts = $appUrl !== '' ? parse_url($appUrl) : false;
    $appHost = is_array($parts) ? strtolower((string) ($parts['host'] ?? '')) : '';
    $isLocal = $appHost === '' || $appHost === 'localhost' || $appHost === '127.0.0.1' || str_ends_with($appHost, '.test') || str_ends_with($appHost, '.local');

    if (!$isLocal) {
        return ($parts['scheme'] ?? 'https') . '://' . $appHost . (isset($parts['port']) ? ':' . $parts['port'] : '');
    }

    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';
    $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
    if (!preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $host)) {
        $host = $appHost !== '' ? $appHost : 'localhost';
    }
    return ($https ? 'https' : 'http') . '://' . $host;
}

/** Canonical URL of the current page: clean origin + path, no query string, no trailing slash. */
function canonical_url(): string {
    $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $path = $path === '/' ? '/' : rtrim($path, '/');
    return site_origin() . $path;
}

function base_url(): string {
    return site_origin();
}

/** Trim/clean text into a meta description (max ~158 chars, cut on a word boundary). */
function meta_description(string $text, int $max = 158): string {
    $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)) ?? '');
    if (mb_strlen($text) <= $max) return $text;
    $cut = mb_substr($text, 0, $max - 1);
    $space = mb_strrpos($cut, ' ');
    if ($space !== false && $space > $max * 0.6) $cut = mb_substr($cut, 0, $space);
    return rtrim($cut, " ,;:-.") . '…';
}

/**
 * Page title "Main - Context". Google shows about 60 characters, and the layout
 * adds " | <site name>" to every title. If the full title would be longer than
 * $max, the " - Context" part is dropped and only the main part is kept.
 */
function title_with_context(string $main, string $context, int $max = 60, ?string $siteName = null): string {
    $main = trim($main);
    $context = trim($context);
    if ($context === '') return $main;
    $site = $siteName ?? (string) config('seo.site_name', 'Skoolyst MCQs');
    $full = $main . ' - ' . $context;
    return mb_strlen($full . ' | ' . $site) > $max ? $main : $full;
}

/** Absolute URL for a stored asset (OG image etc). */
function absolute_asset(string $path): string {
    if (preg_match('#^https?://#i', $path)) return $path;
    return site_origin() . '/' . ltrim($path, '/');
}

function request(): \Skoolyst\Core\CurrentRequest {
    return new \Skoolyst\Core\CurrentRequest();
}

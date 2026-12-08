<?php
declare(strict_types=1);

namespace Skoolyst\Core;

class Session {
    public static function start(): void {
        if (session_status() === PHP_SESSION_ACTIVE) return;

        $name = $_ENV['SESSION_NAME'] ?? '';
        if ($name !== '') session_name($name);

        // Reject session ids the server did not issue, accept them only from cookies (never the URL).
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.use_trans_sid', '0');

        session_set_cookie_params([
            'lifetime' => 0,
            'path' => '/',
            'secure' => filter_var($_ENV['SESSION_SECURE'] ?? false, FILTER_VALIDATE_BOOLEAN)
                || (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https',
            'httponly' => filter_var($_ENV['SESSION_HTTP_ONLY'] ?? true, FILTER_VALIDATE_BOOLEAN),
            'samesite' => 'Lax',
        ]);

        session_start();
    }
}

<?php
declare(strict_types=1);

/**
 * Test bootstrap. No MySQL, no web server: tests that need a database use an in-memory SQLite
 * connection (see tests/Support/TestDatabase.php).
 */
$root = dirname(__DIR__);

// Production-like settings for helpers that read $_ENV/config() (asset_min, cache, security headers).
$_ENV['APP_DEBUG'] = 'false';
$_ENV['APP_URL'] = 'https://mcqs.test';
$_ENV['CACHE_ENABLED'] = 'true';
$_ENV['TRUSTED_PROXY_HEADER'] = '';

if (is_file($root . '/vendor/autoload.php')) {
    require $root . '/vendor/autoload.php';
    return;
}

// Fallback when `composer install` has not been run: PSR-4 for app/ and tests/ plus the global helpers.
spl_autoload_register(static function (string $class) use ($root): void {
    foreach (['Skoolyst\\Tests\\' => '/tests/', 'Skoolyst\\' => '/app/'] as $prefix => $dir) {
        if (str_starts_with($class, $prefix)) {
            $file = $root . $dir . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
            if (is_file($file)) require $file;
            return;
        }
    }
});
require $root . '/bootstrap/helpers.php';

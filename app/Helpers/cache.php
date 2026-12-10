<?php
/**
 * Tiny file cache for public, read-heavy data (home page counts, sitemap, search suggestions).
 * Values are stored as JSON in storage/cache/data. Never cache anything user-specific here.
 *
 * - Disabled automatically when APP_DEBUG=true (local development always sees fresh data);
 *   force it with CACHE_ENABLED=true/false in .env.
 * - Cleared automatically after every admin POST request (see AdminMiddleware), so edits made in
 *   the dashboard show up straight away.
 * - Fails open: if the folder is not writable the value is simply computed every time.
 */
function cache_enabled(): bool {
    if (isset($_ENV['CACHE_ENABLED']) && $_ENV['CACHE_ENABLED'] !== '') {
        return filter_var($_ENV['CACHE_ENABLED'], FILTER_VALIDATE_BOOLEAN);
    }
    return !config('app.debug', false);
}

function cache_dir(): string {
    return dirname(__DIR__, 2) . '/storage/cache/data';
}

/**
 * $cacheNull = false means a null result (for example "slug not found") is returned but never stored,
 * so bots probing random URLs cannot fill the cache folder with 404 entries.
 */
function cache_remember(string $key, int $ttlSeconds, callable $compute, bool $cacheNull = true): mixed {
    if ($ttlSeconds <= 0 || !cache_enabled()) {
        return $compute();
    }

    $file = cache_dir() . '/' . hash('sha256', $key) . '.json';

    if (is_file($file) && (time() - (int) @filemtime($file)) < $ttlSeconds) {
        $raw = @file_get_contents($file);
        $decoded = $raw === false ? null : json_decode($raw, true);
        if (is_array($decoded) && array_key_exists('v', $decoded)) {
            return $decoded['v'];
        }
    }

    $value = $compute();

    if ($value === null && !$cacheNull) {
        return null;
    }

    try {
        $dir = cache_dir();
        if (!is_dir($dir)) @mkdir($dir, 0775, true);
        $json = json_encode(['v' => $value], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PARTIAL_OUTPUT_ON_ERROR);
        if ($json !== false && is_dir($dir) && is_writable($dir)) {
            $tmp = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
            if (@file_put_contents($tmp, $json, LOCK_EX) !== false) {
                @rename($tmp, $file);
            }
        }

        // Housekeeping: now and then remove entries older than a day (many different search terms pile up).
        if (random_int(1, 200) === 1) {
            foreach (glob($dir . '/*.json') ?: [] as $old) {
                if (time() - (int) @filemtime($old) > 86400) @unlink($old);
            }
        }
    } catch (\Throwable $e) {
        error_log('cache write failed: ' . $e->getMessage());
    }

    return $value;
}

function cache_flush(): void {
    foreach (glob(cache_dir() . '/*.json') ?: [] as $file) {
        @unlink($file);
    }
}

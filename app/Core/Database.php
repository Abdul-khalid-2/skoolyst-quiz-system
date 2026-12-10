<?php
declare(strict_types=1);

namespace Skoolyst\Core;

use PDO;
use PDOException;

class Database {
    private static ?PDO $connection = null;

    /**
     * MySQL/MariaDB client error numbers that mean "could not connect right now" and are worth a
     * quick retry: 2002 can't connect (socket/TCP, includes "Operation not permitted"), 2003,
     * 2006 server gone away, 2013 lost connection, 1040 too many connections,
     * 1203/1226 per-user connection or resource limit.
     * Wrong password (1045) or unknown database (1049) are NOT retried: retrying cannot fix them.
     */
    private const RETRYABLE_CODES = [2002, 2003, 2006, 2013, 1040, 1203, 1226];

    public static function connection(): PDO {
        if (!self::$connection) {
            $dsn = 'mysql:host=' . ($_ENV['DB_HOST'] ?? '127.0.0.1') .
                ';port=' . ($_ENV['DB_PORT'] ?? '3306') .
                ';dbname=' . ($_ENV['DB_DATABASE'] ?? '') . ';charset=utf8mb4';
            $user = $_ENV['DB_USERNAME'] ?? 'root';
            $pass = $_ENV['DB_PASSWORD'] ?? '';

            self::$connection = self::connectWithRetry(
                static fn(): PDO => new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 5,
                ])
            );
        }
        return self::$connection;
    }

    /**
     * Calls $factory (which creates the PDO) up to $attempts times with a short, growing pause,
     * retrying only connection-level failures. Throws DatabaseUnavailableException when it gives
     * up on those; any other PDOException is rethrown unchanged.
     *
     * @param callable():PDO $factory
     * @param (callable(int):void)|null $sleep receives microseconds; injectable so tests do not wait
     */
    public static function connectWithRetry(callable $factory, int $attempts = 3, int $delayMs = 150, ?callable $sleep = null): PDO {
        $sleep ??= static function (int $us): void { usleep($us); };
        $attempts = max(1, $attempts);

        for ($try = 1; ; $try++) {
            try {
                return $factory();
            } catch (PDOException $e) {
                if (!self::isRetryable($e)) {
                    throw $e;
                }
                if ($try >= $attempts) {
                    throw new DatabaseUnavailableException(
                        'Database unreachable after ' . $attempts . ' attempts: ' . $e->getMessage(),
                        $e
                    );
                }
                // 150 ms, 300 ms, ... plus a little jitter so concurrent requests do not retry in lockstep.
                $sleep((int) (($delayMs * $try + random_int(0, 50)) * 1000));
            }
        }
    }

    private static function isRetryable(PDOException $e): bool {
        $code = 0;
        if (isset($e->errorInfo[1])) {
            $code = (int) $e->errorInfo[1];
        } elseif (preg_match('/\[(\d{3,4})\]/', $e->getMessage(), $m)) {
            // PDO::__construct failures carry the driver code only inside the message: SQLSTATE[HY000] [2002] ...
            $code = (int) $m[1];
        }
        return in_array($code, self::RETRYABLE_CODES, true);
    }
}

<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Support;

use PDO;
use ReflectionProperty;
use Skoolyst\Core\Database;

/** Swaps the app's MySQL connection for an in-memory SQLite one, so DB code runs without MySQL. */
final class TestDatabase {
    public static function install(): PDO {
        $pdo = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        // MySQL's NOW() is used by the models; give SQLite the same function.
        $pdo->sqliteCreateFunction('NOW', static fn (): string => date('Y-m-d H:i:s'), 0);
        $prop = new ReflectionProperty(Database::class, 'connection');
        $prop->setValue(null, $pdo);
        return $pdo;
    }

    public static function uninstall(): void {
        (new ReflectionProperty(Database::class, 'connection'))->setValue(null, null);
    }

    /** Same columns as database/migrations/2026_12_08_100000_create_mcq_login_attempts_table.sql. */
    public static function createLoginAttempts(PDO $pdo): void {
        $pdo->exec('CREATE TABLE mcq_login_attempts (id INTEGER PRIMARY KEY AUTOINCREMENT, email_hash TEXT NOT NULL, ip_hash TEXT NOT NULL, created_at TEXT NOT NULL)');
    }

    /** Only the columns the login code uses (plus the SSO ids, so User::find* queries run). */
    public static function createUsers(PDO $pdo): void {
        $pdo->exec("CREATE TABLE mcq_users (id INTEGER PRIMARY KEY AUTOINCREMENT, skoolyst_id INTEGER NULL, google_id TEXT NULL, name TEXT NOT NULL, email TEXT NOT NULL UNIQUE, password TEXT NOT NULL, role TEXT NOT NULL DEFAULT 'user', created_at TEXT NOT NULL, updated_at TEXT NOT NULL)");
    }
}

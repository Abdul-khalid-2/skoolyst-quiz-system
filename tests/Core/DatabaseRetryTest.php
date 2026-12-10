<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Core;

use PDO;
use PDOException;
use PHPUnit\Framework\TestCase;
use Skoolyst\Core\Database;
use Skoolyst\Core\DatabaseUnavailableException;

final class DatabaseRetryTest extends TestCase {
    private function sqlite(): PDO {
        return new PDO('sqlite::memory:');
    }

    private function connectFailure(string $code = '2002'): PDOException {
        return new PDOException("SQLSTATE[HY000] [$code] Operation not permitted");
    }

    public function testReturnsConnectionWithoutRetryWhenFirstAttemptWorks(): void {
        $calls = 0;
        $pdo = Database::connectWithRetry(function () use (&$calls) { $calls++; return $this->sqlite(); }, 3, 1, fn() => null);

        $this->assertInstanceOf(PDO::class, $pdo);
        $this->assertSame(1, $calls);
    }

    public function testRetriesConnectionErrorsAndSucceedsLater(): void {
        $calls = 0;
        $sleeps = 0;
        $pdo = Database::connectWithRetry(function () use (&$calls) {
            if (++$calls < 3) throw $this->connectFailure();
            return $this->sqlite();
        }, 3, 1, function () use (&$sleeps) { $sleeps++; });

        $this->assertInstanceOf(PDO::class, $pdo);
        $this->assertSame(3, $calls);
        $this->assertSame(2, $sleeps);
    }

    public function testGivesUpWithDatabaseUnavailableAfterAllAttempts(): void {
        $calls = 0;
        try {
            Database::connectWithRetry(function () use (&$calls) { $calls++; throw $this->connectFailure(); }, 3, 1, fn() => null);
            $this->fail('Expected DatabaseUnavailableException');
        } catch (DatabaseUnavailableException $e) {
            $this->assertSame(3, $calls);
            $this->assertInstanceOf(PDOException::class, $e->getPrevious());
        }
    }

    public function testWrongPasswordIsNotRetried(): void {
        $calls = 0;
        try {
            Database::connectWithRetry(function () use (&$calls) {
                $calls++;
                throw new PDOException("SQLSTATE[HY000] [1045] Access denied for user 'x'@'localhost'");
            }, 3, 1, fn() => null);
            $this->fail('Expected PDOException');
        } catch (PDOException $e) {
            $this->assertSame(1, $calls);
            $this->assertStringContainsString('[1045]', $e->getMessage());
        }
    }

    public function testTooManyConnectionsIsRetried(): void {
        $calls = 0;
        $this->expectException(DatabaseUnavailableException::class);
        try {
            Database::connectWithRetry(function () use (&$calls) { $calls++; throw $this->connectFailure('1040'); }, 2, 1, fn() => null);
        } finally {
            $this->assertSame(2, $calls);
        }
    }
}

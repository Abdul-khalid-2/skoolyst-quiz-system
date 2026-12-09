<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Services;

use PDO;
use PHPUnit\Framework\TestCase;
use ReflectionClassConstant;
use Skoolyst\Services\AuthService;
use Skoolyst\Tests\Support\TestDatabase;

final class AuthServiceTest extends TestCase {
    private PDO $pdo;
    private AuthService $auth;

    protected function setUp(): void {
        $this->pdo = TestDatabase::install();
        TestDatabase::createUsers($this->pdo);
        $this->auth = new AuthService();
        $_SESSION = [];
    }

    protected function tearDown(): void {
        TestDatabase::uninstall();
        $_SESSION = [];
    }

    private function addUser(string $email, string $passwordHash, string $role = 'user'): int {
        $stmt = $this->pdo->prepare("INSERT INTO mcq_users (name, email, password, role, created_at, updated_at) VALUES ('Ali', ?, ?, ?, '2026-01-01', '2026-01-01')");
        $stmt->execute([$email, $passwordHash, $role]);
        return (int) $this->pdo->lastInsertId();
    }

    public function testCorrectPasswordLogsInAndStoresOnlySafeFieldsInTheSession(): void {
        $id = $this->addUser('ali@x.com', password_hash('secret-pass', PASSWORD_DEFAULT), 'admin');

        $this->assertTrue($this->auth->attemptLogin('ali@x.com', 'secret-pass'));
        $this->assertSame($id, (int) $_SESSION['user']['id']);
        $this->assertSame('Ali', $_SESSION['user']['name']);
        $this->assertSame('ali@x.com', $_SESSION['user']['email']);
        $this->assertSame('admin', $_SESSION['user']['role']);
        $this->assertArrayNotHasKey('password', $_SESSION['user']);
    }

    public function testWrongPasswordFailsAndStartsNoSession(): void {
        $this->addUser('ali@x.com', password_hash('secret-pass', PASSWORD_DEFAULT));

        $this->assertFalse($this->auth->attemptLogin('ali@x.com', 'wrong'));
        $this->assertArrayNotHasKey('user', $_SESSION);
    }

    public function testUnknownEmailFailsLikeAWrongPassword(): void {
        $this->assertFalse($this->auth->attemptLogin('nobody@x.com', 'whatever'));
        $this->assertArrayNotHasKey('user', $_SESSION);
    }

    public function testAccountWithEmptyPasswordCannotBeLoggedIntoWithAnEmptyPassword(): void {
        $this->addUser('sso@x.com', '');
        $this->assertFalse($this->auth->attemptLogin('sso@x.com', ''));
    }

    public function testOverlongPasswordIsRejectedWithoutHashing(): void {
        $this->addUser('ali@x.com', password_hash('secret-pass', PASSWORD_DEFAULT));
        $this->assertFalse($this->auth->attemptLogin('ali@x.com', str_repeat('a', 1025)));
    }

    public function testDummyHashIsAValidBcryptHashSoUnknownEmailsCostTheSameTime(): void {
        $dummy = (new ReflectionClassConstant(AuthService::class, 'DUMMY_HASH'))->getValue();
        $info = password_get_info($dummy);
        $this->assertSame('2y', $info['algo']);
        $this->assertFalse(password_verify('anything', $dummy));   // runs a real bcrypt comparison
    }

    public function testLoginRotatesTheCsrfToken(): void {
        $this->addUser('ali@x.com', password_hash('secret-pass', PASSWORD_DEFAULT));
        $before = csrf_token();

        $this->auth->attemptLogin('ali@x.com', 'secret-pass');

        $this->assertNotSame($before, $_SESSION['_csrf'] ?? null);   // old token gone (a new one is issued lazily)
    }

    public function testOldLowCostHashIsUpgradedAfterASuccessfulLogin(): void {
        $weak = password_hash('secret-pass', PASSWORD_BCRYPT, ['cost' => 4]);
        $id = $this->addUser('ali@x.com', $weak);

        $this->assertTrue($this->auth->attemptLogin('ali@x.com', 'secret-pass'));

        $stored = (string) $this->pdo->query("SELECT password FROM mcq_users WHERE id = {$id}")->fetchColumn();
        $this->assertNotSame($weak, $stored);
        $this->assertFalse(password_needs_rehash($stored, PASSWORD_DEFAULT));
        $this->assertTrue(password_verify('secret-pass', $stored));
    }

    public function testLogoutClearsTheSessionAndRotatesCsrf(): void {
        $_SESSION = ['user' => ['id' => 1], '_csrf' => 'old'];
        $this->auth->logout();
        $this->assertArrayNotHasKey('user', $_SESSION);
        $this->assertNotSame('old', $_SESSION['_csrf'] ?? null);
    }
}

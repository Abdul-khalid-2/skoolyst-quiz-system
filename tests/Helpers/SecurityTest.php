<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Helpers;

use PDO;
use PHPUnit\Framework\TestCase;
use Skoolyst\Tests\Support\TestDatabase;

final class SecurityTest extends TestCase {
    private PDO $pdo;
    private string|false $oldErrorLog;

    protected function setUp(): void {
        $this->pdo = TestDatabase::install();
        TestDatabase::createLoginAttempts($this->pdo);
        $_SERVER['REMOTE_ADDR'] = '203.0.113.7';
        $_ENV['TRUSTED_PROXY_HEADER'] = '';
        unset($_SERVER['HTTP_X_FORWARDED_FOR'], $_SERVER['HTTP_CF_CONNECTING_IP']);
        $this->oldErrorLog = ini_set('error_log', '/dev/null');   // the fail-open test logs on purpose
    }

    protected function tearDown(): void {
        TestDatabase::uninstall();
        $_ENV['TRUSTED_PROXY_HEADER'] = '';
        if ($this->oldErrorLog !== false) ini_set('error_log', $this->oldErrorLog);
    }

    private function recordFailedLogins(string $email, int $times): void {
        for ($i = 0; $i < $times; $i++) login_record_failure($email);
    }

    // ---- throttle: per email ----

    public function testFourFailuresAreStillAllowed(): void {
        $this->recordFailedLogins('a@x.com', 4);
        $this->assertFalse(login_is_throttled('a@x.com'));
    }

    public function testFifthFailureLocksTheEmail(): void {
        $this->recordFailedLogins('a@x.com', 5);
        $this->assertTrue(login_is_throttled('a@x.com'));
    }

    public function testEmailIsNormalisedBeforeCounting(): void {
        $this->recordFailedLogins('  A@X.com ', 5);
        $this->assertTrue(login_is_throttled('a@x.com'));
    }

    public function testOtherEmailFromAnotherIpIsNotLocked(): void {
        $this->recordFailedLogins('a@x.com', 5);
        $_SERVER['REMOTE_ADDR'] = '198.51.100.9';
        $this->assertFalse(login_is_throttled('b@x.com'));
    }

    // ---- throttle: per IP ----

    public function testTwentyFailuresFromOneIpLockThatIpForEveryEmail(): void {
        for ($i = 0; $i < LOGIN_MAX_FAILURES_PER_IP; $i++) login_record_failure("user{$i}@x.com");
        $this->assertTrue(login_is_throttled('brand-new@x.com'));
    }

    public function testNineteenFailuresFromOneIpAreStillAllowed(): void {
        for ($i = 0; $i < LOGIN_MAX_FAILURES_PER_IP - 1; $i++) login_record_failure("user{$i}@x.com");
        $this->assertFalse(login_is_throttled('brand-new@x.com'));
    }

    // ---- window, clearing, privacy ----

    public function testFailuresOlderThanTheWindowAreIgnored(): void {
        [$emailHash, $ipHash] = login_throttle_hashes('a@x.com');
        $old = date('Y-m-d H:i:s', time() - (LOGIN_WINDOW_MINUTES + 1) * 60);
        $stmt = $this->pdo->prepare('INSERT INTO mcq_login_attempts (email_hash, ip_hash, created_at) VALUES (?, ?, ?)');
        for ($i = 0; $i < 10; $i++) $stmt->execute([$emailHash, $ipHash, $old]);

        $this->assertFalse(login_is_throttled('a@x.com'));
    }

    public function testSuccessfulLoginClearsThatEmailsFailures(): void {
        $this->recordFailedLogins('a@x.com', 5);
        login_clear_failures('a@x.com');
        $this->assertFalse(login_is_throttled('a@x.com'));
    }

    public function testClearingOneEmailKeepsOthers(): void {
        $this->recordFailedLogins('a@x.com', 2);
        $this->recordFailedLogins('b@x.com', 3);
        login_clear_failures('a@x.com');
        $count = (int) $this->pdo->query('SELECT COUNT(*) FROM mcq_login_attempts')->fetchColumn();
        $this->assertSame(3, $count);
    }

    public function testOnlyHashesAreStoredNeverTheRawEmailOrIp(): void {
        $this->recordFailedLogins('secret@x.com', 1);
        $row = $this->pdo->query('SELECT * FROM mcq_login_attempts')->fetch(PDO::FETCH_ASSOC);
        $this->assertSame(64, strlen($row['email_hash']));
        $this->assertSame(64, strlen($row['ip_hash']));
        $this->assertStringNotContainsString('secret', implode('|', $row));
        $this->assertStringNotContainsString('203.0.113.7', implode('|', $row));
    }

    public function testMissingTableFailsOpenSoNobodyIsLockedOut(): void {
        $this->pdo->exec('DROP TABLE mcq_login_attempts');
        $this->assertFalse(login_is_throttled('a@x.com'));
        login_record_failure('a@x.com');            // must not throw
        login_clear_failures('a@x.com');            // must not throw
        $this->addToAssertionCount(1);
    }

    // ---- client_ip ----

    public function testClientIpUsesRemoteAddrByDefault(): void {
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '1.2.3.4';   // spoofable, must be ignored
        $this->assertSame('203.0.113.7', client_ip());
    }

    public function testClientIpReadsTheTrustedProxyHeaderWhenConfigured(): void {
        $_ENV['TRUSTED_PROXY_HEADER'] = 'X-Forwarded-For';
        $_SERVER['HTTP_X_FORWARDED_FOR'] = '198.51.100.20, 10.0.0.1';
        $this->assertSame('198.51.100.20', client_ip());
    }

    public function testClientIpFallsBackWhenTheHeaderIsNotAnIp(): void {
        $_ENV['TRUSTED_PROXY_HEADER'] = 'CF-Connecting-IP';
        $_SERVER['HTTP_CF_CONNECTING_IP'] = 'not-an-ip';
        $this->assertSame('203.0.113.7', client_ip());
    }

    public function testCspNonceIsStableWithinARequestAndLooksRandom(): void {
        $this->assertSame(csp_nonce(), csp_nonce());
        $this->assertSame(24, strlen(csp_nonce()));   // 16 random bytes in base64
    }
}

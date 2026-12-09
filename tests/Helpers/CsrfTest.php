<?php
declare(strict_types=1);

namespace Skoolyst\Tests\Helpers;

use PHPUnit\Framework\TestCase;

final class CsrfTest extends TestCase {
    protected function setUp(): void {
        $_SESSION = [];
        $_POST = [];
    }

    protected function tearDown(): void {
        $_SESSION = [];
        $_POST = [];
    }

    public function testTokenIs64HexCharsAndStaysTheSameInASession(): void {
        $a = csrf_token();
        $this->assertMatchesRegularExpression('/^[0-9a-f]{64}$/', $a);
        $this->assertSame($a, csrf_token());
    }

    public function testMatchingTokenPasses(): void {
        $_POST['_csrf'] = csrf_token();
        $this->assertTrue(csrf_verify());
    }

    public function testWrongTokenFails(): void {
        csrf_token();
        $_POST['_csrf'] = str_repeat('a', 64);
        $this->assertFalse(csrf_verify());
    }

    public function testMissingPostTokenFails(): void {
        csrf_token();
        $this->assertFalse(csrf_verify());
    }

    public function testEmptyTokensFailEvenWhenBothEmpty(): void {
        // Old bug: an empty _csrf passed when the session had no token yet.
        $_POST['_csrf'] = '';
        $this->assertFalse(csrf_verify());
        $_SESSION['_csrf'] = '';
        $this->assertFalse(csrf_verify());
    }

    public function testNoSessionTokenFailsEvenWithPostToken(): void {
        $_POST['_csrf'] = 'abc';
        $this->assertFalse(csrf_verify());
    }

    public function testArrayTokenReturnsFalseInsteadOfCrashing(): void {
        // `_csrf[]=x` used to throw a TypeError inside hash_equals().
        csrf_token();
        $_POST['_csrf'] = ['x'];
        $this->assertFalse(csrf_verify());
    }

    public function testRotateIssuesANewTokenAndKillsTheOldOne(): void {
        $old = csrf_token();
        csrf_rotate();
        $_POST['_csrf'] = $old;
        $this->assertFalse(csrf_verify());
        $this->assertNotSame($old, csrf_token());
    }

    public function testFieldContainsTheTokenAsHiddenInput(): void {
        $field = csrf_field();
        $this->assertStringContainsString('type="hidden" name="_csrf"', $field);
        $this->assertStringContainsString(csrf_token(), $field);
    }
}

<?php
declare(strict_types=1);

namespace Skoolyst\Services;

use Skoolyst\Models\User;

class AuthService {
    /** Valid bcrypt hash used to burn the same CPU time when the email is unknown (stops user enumeration by timing). */
    private const DUMMY_HASH = '$2y$10$.vGA1O9wmRjrwAVXD98HNOgsNpDczlqm3Jq7KnEd1rVAGv3Fykk1a';

    public function attemptLogin(string $email, string $password): bool {
        $user = User::findByEmail($email);
        $hash = ($user !== null && is_string($user['password'] ?? null) && $user['password'] !== '') ? $user['password'] : self::DUMMY_HASH;

        // bcrypt only uses the first 72 bytes; refuse absurdly long input instead of hashing megabytes.
        $verified = strlen($password) <= 1024 && password_verify($password, $hash);

        if ($user === null || !$verified) {
            return false;
        }

        // Upgrade old hashes to the current default algorithm/cost transparently.
        if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
            User::updatePassword((int) $user['id'], password_hash($password, PASSWORD_DEFAULT));
        }

        $this->startSession($user);
        return true;
    }

    public function register(string $name, string $email, string $password): array {
        if (User::findByEmail($email) !== null) {
            return ['email' => 'An account with this email already exists.'];
        }

        $user = User::create($name, $email, password_hash($password, PASSWORD_DEFAULT));
        $this->startSession($user);

        EmailService::send(
            $email,
            'Welcome to Skoolyst MCQs',
            "Hi {$name},\n\nYour Skoolyst MCQs account has been created successfully. You can now log in and start practicing.\n\nSkoolyst MCQs"
        );

        return [];
    }

    public function logout(): void {
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
        csrf_rotate();
    }

    /**
     * Starts a local session for an already-resolved user record, without checking a
     * password — used by SSO logins (e.g. "Login with Skoolyst") once the identity
     * provider has confirmed who the user is.
     */
    public function loginAs(array $user): void {
        $this->startSession($user);
    }

    private function startSession(array $user): void {
        // Prevent session fixation: issue a fresh session id whenever someone logs in.
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        csrf_rotate();

        $_SESSION['user'] = [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'role' => $user['role'] ?? 'user',
        ];
    }
}

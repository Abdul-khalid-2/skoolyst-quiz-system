<?php
function csrf_token(): string { return $_SESSION['_csrf'] ??= bin2hex(random_bytes(32)); }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="' . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">'; }

/**
 * Both tokens must be non-empty strings. (An empty `_csrf` used to pass when the session had no
 * token yet, and an array `_csrf[]=x` used to crash hash_equals with a TypeError.)
 */
function csrf_verify(): bool {
    $sent = $_POST['_csrf'] ?? null;
    $expected = $_SESSION['_csrf'] ?? null;
    return is_string($sent) && is_string($expected) && $expected !== '' && $sent !== '' && hash_equals($expected, $sent);
}

/** Issue a fresh token (called on login/logout so a token from before the login cannot be reused). */
function csrf_rotate(): void { unset($_SESSION['_csrf']); }

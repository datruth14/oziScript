<?php

namespace Ozi\Security;

/**
 * Session-backed CSRF token helper.
 */
final class Csrf
{
    private const KEY = 'ozi_csrf_token';

    /** @var string Used when no session is active (CLI, tests). */
    private static string $fallbackToken = '';

    public function token(): string
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            if (self::$fallbackToken === '') {
                self::$fallbackToken = bin2hex(random_bytes(32));
            }

            return self::$fallbackToken;
        }

        if (empty($_SESSION[self::KEY]) || !is_string($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::KEY];
    }

    public function verify(?string $token): bool
    {
        if (!is_string($token) || $token === '') {
            return false;
        }

        return hash_equals($this->token(), $token);
    }

    public function field(): string
    {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars($this->token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    public function regenerate(): string
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            unset($_SESSION[self::KEY]);
        } else {
            self::$fallbackToken = '';
        }

        return $this->token();
    }
}

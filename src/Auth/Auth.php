<?php

namespace Ozi\Auth;

/**
 * Session-backed authentication and role checks.
 */
final class Auth
{
    private const KEY = 'ozi_auth';

    public function login(array $user, array $roles = []): void
    {
        if (!isset($_SESSION) || !is_array($_SESSION)) {
            $_SESSION = [];
        }

        $user['roles'] = $roles ?: (array) ($user['roles'] ?? []);
        $_SESSION[self::KEY] = $user;

        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }

    public function logout(): void
    {
        unset($_SESSION[self::KEY]);
    }

    public function user(): ?array
    {
        $user = $_SESSION[self::KEY] ?? null;

        return is_array($user) ? $user : null;
    }

    public function id(): int|string|null
    {
        $user = $this->user();

        return $user['id'] ?? null;
    }

    public function check(): bool
    {
        return $this->user() !== null;
    }

    public function roles(): array
    {
        $user = $this->user();

        return is_array($user['roles'] ?? null) ? $user['roles'] : [];
    }

    public function hasRole(string|array $role): bool
    {
        $wanted = is_array($role) ? $role : [$role];
        $roles  = array_map('strtolower', $this->roles());

        foreach ($wanted as $item) {
            if (in_array(strtolower((string) $item), $roles, true)) {
                return true;
            }
        }

        return false;
    }

    public function can(string $permission): bool
    {
        $user = $this->user();
        $permissions = is_array($user['permissions'] ?? null) ? $user['permissions'] : [];

        return in_array($permission, $permissions, true) || $this->hasRole('admin');
    }

    public function requireLogin(): void
    {
        if (!$this->check()) {
            throw new AuthenticationException('Authentication required.');
        }
    }

    public function requireRole(string|array $role): void
    {
        $this->requireLogin();

        if (!$this->hasRole($role)) {
            throw new AuthorizationException('You do not have permission for this action.');
        }
    }
}

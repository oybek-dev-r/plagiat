<?php

namespace App\Core;

/**
 * Session-based authentication + RBAC helper.
 */
class Auth
{
    protected static ?array $user = null;
    protected static ?array $permissions = null;

    /**
     * Attempt to log in by username (login) and password.
     */
    public static function attempt(string $login, string $password): bool
    {
        $db = Database::instance();
        $user = $db->fetch(
            "SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u
             JOIN roles r ON r.id = u.role_id
             WHERE u.username = ? AND u.status = 'active'
             LIMIT 1",
            [$login]
        );

        if (!$user || !password_verify($password, $user['password'])) {
            return false;
        }

        self::loginUser($user);
        return true;
    }

    protected static function loginUser(array $user): void
    {
        unset($user['password']);
        Session::regenerate();
        Session::set('user_id', $user['id']);
        Session::set('user', $user);
        self::$user = $user;
        self::$permissions = null;

        // Update last login timestamp
        Database::instance()->run(
            "UPDATE users SET last_login_at = NOW() WHERE id = ?",
            [$user['id']]
        );
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function user(): ?array
    {
        if (self::$user !== null) {
            return self::$user;
        }
        if (Session::has('user')) {
            self::$user = Session::get('user');
            return self::$user;
        }
        return null;
    }

    public static function id(): ?int
    {
        $user = self::user();
        return $user ? (int) $user['id'] : null;
    }

    public static function role(): ?string
    {
        $user = self::user();
        return $user['role_slug'] ?? null;
    }

    public static function hasRole(string|array $roles): bool
    {
        $current = self::role();
        if ($current === null) {
            return false;
        }
        $roles = (array) $roles;
        return in_array($current, $roles, true);
    }

    public static function isAdmin(): bool
    {
        return self::role() === 'admin';
    }

    /**
     * Check whether the current user has a permission (by slug).
     * Admin role implicitly has all permissions.
     */
    public static function can(string $permission): bool
    {
        if (!self::check()) {
            return false;
        }
        if (self::isAdmin()) {
            return true;
        }
        return in_array($permission, self::permissions(), true);
    }

    public static function permissions(): array
    {
        if (self::$permissions !== null) {
            return self::$permissions;
        }
        $user = self::user();
        if (!$user) {
            return self::$permissions = [];
        }
        $rows = Database::instance()->fetchAll(
            "SELECT p.slug
             FROM role_permissions rp
             JOIN permissions p ON p.id = rp.permission_id
             WHERE rp.role_id = ?",
            [$user['role_id']]
        );
        self::$permissions = array_column($rows, 'slug');
        return self::$permissions;
    }

    public static function logout(): void
    {
        self::$user = null;
        self::$permissions = null;
        Session::destroy();
    }

    /** Refresh cached user data from the database (after profile changes). */
    public static function refresh(): void
    {
        $id = self::id();
        if (!$id) {
            return;
        }
        $user = Database::instance()->fetch(
            "SELECT u.*, r.slug AS role_slug, r.name AS role_name
             FROM users u JOIN roles r ON r.id = u.role_id
             WHERE u.id = ? LIMIT 1",
            [$id]
        );
        if ($user) {
            unset($user['password']);
            Session::set('user', $user);
            self::$user = $user;
        }
    }
}

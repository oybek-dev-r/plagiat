<?php

namespace App\Core;

/**
 * Session helper: start, flash messages, get/set, regenerate.
 */
class Session
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $name = Config::get('session.name', 'PLAGIAT_SESSID');
        session_name($name);
        session_set_cookie_params([
            'lifetime' => Config::get('session.lifetime', 7200),
            'path'     => '/',
            'httponly' => true,
            'secure'   => self::isHttps(),   // HTTPS'da cookie faqat xavfsiz ulanishda yuboriladi
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /** HTTPS aniqlash (reverse-proxy / load balancer orqasida ham). */
    public static function isHttps(): bool
    {
        return (!empty($_SERVER['HTTPS']) && strtolower($_SERVER['HTTPS']) !== 'off')
            || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
            || (($_SERVER['HTTP_X_FORWARDED_SSL'] ?? '') === 'on')
            || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
    }

    public static function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        return isset($_SESSION[$key]);
    }

    public static function remove(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'] ?? '', $params['secure'] ?? false, $params['httponly'] ?? true);
        }
        session_destroy();
    }

    /** Flash message: available on the next request only. */
    public static function flash(string $key, ?string $message = null): mixed
    {
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return null;
        }
        $value = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $value;
    }
}

<?php

use App\Core\Config;
use App\Core\Csrf;
use App\Core\Auth;

/**
 * Global helper functions available everywhere (loaded in bootstrap).
 */

if (!function_exists('e')) {
    /** Escape output for HTML context (XSS protection). */
    function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('config')) {
    function config(string $key, mixed $default = null): mixed
    {
        return Config::get($key, $default);
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        $base = rtrim((string) Config::get('app.url'), '/');
        return $base . '/' . ltrim($path, '/');
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        return '/assets/' . ltrim($path, '/');
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return Csrf::token();
    }
}

if (!function_exists('auth')) {
    function auth(): ?array
    {
        return Auth::user();
    }
}

if (!function_exists('can')) {
    function can(string $permission): bool
    {
        return Auth::can($permission);
    }
}

if (!function_exists('old')) {
    function old(string $key, mixed $default = ''): mixed
    {
        return $_SESSION['_old'][$key] ?? $default;
    }
}

if (!function_exists('dd')) {
    function dd(mixed ...$vars): never
    {
        echo '<pre style="background:#1e1e1e;color:#d4d4d4;padding:1rem;border-radius:6px;">';
        foreach ($vars as $var) {
            var_dump($var);
        }
        echo '</pre>';
        exit;
    }
}

if (!function_exists('format_date')) {
    function format_date(?string $datetime, string $format = 'd.m.Y H:i'): string
    {
        if (empty($datetime)) {
            return '—';
        }
        $ts = strtotime($datetime);
        return $ts ? date($format, $ts) : '—';
    }
}

if (!function_exists('status_badge')) {
    /** Returns a Bootstrap badge class + label for a submission status. */
    function status_badge(string $status): array
    {
        return match ($status) {
            'pending'              => ['secondary', 'Kutilmoqda'],
            'processing'           => ['info', 'Tekshirilmoqda'],
            'waiting_review'       => ['warning', 'Tekshiruv kutilmoqda'],
            'under_review'         => ['primary', 'Ko\'rib chiqilmoqda'],
            'approved'             => ['success', 'Tasdiqlangan'],
            'rejected'             => ['danger', 'Rad etilgan'],
            'rejected_auto'        => ['danger', 'Avtomatik rad etilgan'],
            default                => ['secondary', ucfirst($status)],
        };
    }
}

if (!function_exists('percent_color')) {
    function percent_color(float $percent): string
    {
        if ($percent >= 60) return 'danger';
        if ($percent >= 30) return 'warning';
        return 'success';
    }
}

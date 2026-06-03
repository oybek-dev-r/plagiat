<?php

namespace App\Core;

/**
 * Middleware runner. Supports parameterized middleware like "role:admin,teacher".
 */
class Middleware
{
    public static function run(string $definition, Request $request): void
    {
        $name = $definition;
        $param = null;
        if (str_contains($definition, ':')) {
            [$name, $param] = explode(':', $definition, 2);
        }

        match ($name) {
            'auth'  => self::auth($request),
            'guest' => self::guest(),
            'role'  => self::role($param),
            'can'   => self::can($param),
            default => null,
        };
    }

    protected static function auth(Request $request): void
    {
        if (!Auth::check()) {
            if ($request->isAjax()) {
                Response::error('Avtorizatsiyadan o\'ting.', 401);
            }
            Session::flash('error', 'Iltimos, tizimga kiring.');
            Response::redirect('/login');
        }
    }

    protected static function guest(): void
    {
        if (Auth::check()) {
            Response::redirect(self::homeForRole(Auth::role()));
        }
    }

    protected static function role(?string $param): void
    {
        $roles = explode(',', (string) $param);
        if (!Auth::hasRole($roles)) {
            Response::abort(403, 'Bu sahifaga kirishga ruxsatingiz yo\'q.');
        }
    }

    protected static function can(?string $param): void
    {
        if (!Auth::can((string) $param)) {
            Response::abort(403, 'Bu amalni bajarishga ruxsatingiz yo\'q.');
        }
    }

    public static function homeForRole(?string $role): string
    {
        return match ($role) {
            'admin'   => '/admin/dashboard',
            'teacher' => '/teacher/dashboard',
            'student' => '/student/dashboard',
            default   => '/login',
        };
    }
}

<?php

namespace App\Core;

/**
 * CSRF token generation and verification.
 */
class Csrf
{
    public static function token(): string
    {
        if (!Session::has('_csrf_token')) {
            Session::set('_csrf_token', bin2hex(random_bytes(32)));
        }
        return Session::get('_csrf_token');
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf" value="' . self::token() . '">';
    }

    public static function verify(?string $token): bool
    {
        $stored = Session::get('_csrf_token');
        return is_string($token) && is_string($stored) && hash_equals($stored, $token);
    }

    /** Returns the token from POST body or the X-CSRF-Token header. */
    public static function fromRequest(): ?string
    {
        return $_POST['_csrf']
            ?? $_SERVER['HTTP_X_CSRF_TOKEN']
            ?? null;
    }
}

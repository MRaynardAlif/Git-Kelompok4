<?php

declare(strict_types=1);

class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    public static function token(): string
    {
        Auth::start();

        if (empty($_SESSION[self::SESSION_KEY]) || !is_string($_SESSION[self::SESSION_KEY])) {
            $_SESSION[self::SESSION_KEY] = bin2hex(random_bytes(32));
        }

        return $_SESSION[self::SESSION_KEY];
    }

    public static function field(): string
    {
        return '<input type="hidden" name="_csrf_token" value="' . e(self::token()) . '">';
    }

    public static function verify(): void
    {
        Auth::start();

        $rawToken = $_POST['_csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        $expected = $_SESSION[self::SESSION_KEY] ?? '';

        if (
            !is_string($rawToken) ||
            !is_string($expected) ||
            $rawToken === '' ||
            $expected === '' ||
            !hash_equals($expected, $rawToken)
        ) {
            flash('error', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');

            $fallback = Auth::check() ? '/dashboard' : '/login';
            $referer  = (string) ($_SERVER['HTTP_REFERER'] ?? '');
            $path     = $referer !== '' ? request_path($referer) : '';

            if ($path === '' || str_contains($path, '\\')) {
                $path = $fallback;
            }

            redirect($path);
        }
    }

    public static function regenerate(): void
    {
        Auth::start();
        unset($_SESSION[self::SESSION_KEY]);
    }
}

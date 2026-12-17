<?php

declare(strict_types=1);

class Auth
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || ((string) ($_SERVER['SERVER_PORT'] ?? '') === '443');

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'domain'   => '',
            'secure'   => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax',
        ]);

        ini_set('session.use_strict_mode', '1');
        session_start();
    }

    public static function user(): ?array
    {
        self::start();

        $user = $_SESSION['user'] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function role(): string
    {
        $user = self::user();
        if (!is_array($user)) {
            return '';
        }

        return (string) ($user['peran'] ?? 'usaha');
    }

    /**
     * id_usaha hanya untuk sesi pemilik usaha; sesi admin mengembalikan null
     * agar controller usaha tidak pernah berjalan dengan id palsu.
     */
    public static function id(): ?int
    {
        $user = self::user();
        if (!is_array($user) || self::role() !== 'usaha' || empty($user['id_usaha'])) {
            return null;
        }

        return (int) $user['id_usaha'];
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function name(string $default = 'Tamu'): string
    {
        $user = self::user();
        if (!is_array($user)) {
            return $default;
        }

        if (self::role() === 'admin') {
            $label = $user['nama_admin'] ?? $default;
            return (string) $label;
        }

        $label = $user['nama_pemilik'] ?? $user['nama_usaha'] ?? $default;
        return (string) $label;
    }

    public static function login(array $row, string $peran = 'usaha'): void
    {
        self::start();
        session_regenerate_id(true);

        if ($peran === 'admin') {
            $_SESSION['user'] = [
                'peran'      => 'admin',
                'id_admin'   => (int) ($row['id_admin'] ?? 0),
                'nama_admin' => (string) ($row['nama_admin'] ?? ''),
                'email'      => (string) ($row['email'] ?? ''),
            ];
            return;
        }

        $_SESSION['user'] = [
            'peran'        => 'usaha',
            'id_usaha'     => (int) ($row['id_usaha'] ?? 0),
            'nama_usaha'   => (string) ($row['nama_usaha'] ?? ''),
            'nama_pemilik' => (string) ($row['nama_pemilik'] ?? ''),
            'email'        => (string) ($row['email'] ?? ''),
        ];
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];

        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => (string) ($params['path'] ?? '/'),
                'domain'   => (string) ($params['domain'] ?? ''),
                'secure'   => (bool) ($params['secure'] ?? false),
                'httponly' => (bool) ($params['httponly'] ?? true),
                'samesite' => (string) ($params['samesite'] ?? 'Lax'),
            ]);
        }

        session_destroy();
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            flash('error', 'Silakan masuk terlebih dahulu.');
            redirect('/login');
        }
    }

    public static function requireRole(string $peran): void
    {
        if (!self::check()) {
            flash('error', 'Silakan masuk terlebih dahulu.');
            redirect('/login');
        }

        if (self::role() !== $peran) {
            flash('error', 'Anda tidak memiliki akses ke halaman tersebut.');
            redirect(self::role() === 'admin' ? '/admin/questions' : '/dashboard');
        }
    }
}

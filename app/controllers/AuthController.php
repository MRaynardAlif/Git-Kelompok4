<?php

declare(strict_types=1);

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            redirect(Auth::role() === 'admin' ? '/admin/questions' : '/dashboard');
        }

        view('auth/login', [
            'pageTitle'  => 'Masuk',
            'activeMenu' => '',
        ]);
    }


    public function login(): void
    {
        $email    = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password = (string) ($_POST['password'] ?? '');

        if ($this->isLoginRateLimited($email)) {
            with_old(['email' => $email]);
            flash('error', 'Terlalu banyak percobaan masuk gagal. Silakan coba beberapa saat lagi.');
            redirect('/login');
        }

        if ($email === '' || $password === '') {
            with_old(['email' => $email]);
            flash('error', 'Email dan kata sandi wajib diisi.');
            redirect('/login');
        }

        if (strlen($email) > 150 || strlen($password) > 255) {
            with_old(['email' => $email]);
            $this->recordFailedLogin($email);
            flash('error', 'Email atau kata sandi tidak valid.');
            redirect('/login');
        }

        $stmt = db()->prepare(
            'SELECT id_usaha, nama_usaha, nama_pemilik, email, kata_sandi
             FROM usaha
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => $email]);
        $usaha = $stmt->fetch();

        $dummyHash = '$2y$12$3ew19XVv4rju3ye4Xv2PEeduRwzmhQ3MvJJXhI8QzSUlRAog85B..';

        $hasStoredHash = is_array($usaha)
            && isset($usaha['kata_sandi'])
            && is_string($usaha['kata_sandi'])
            && $usaha['kata_sandi'] !== '';

        $hash = $hasStoredHash ? $usaha['kata_sandi'] : $dummyHash;
        $passwordMatches = password_verify($password, $hash);
        $valid = $hasStoredHash && $passwordMatches;

        // Fallback aktor kedua: admin mengelola pertanyaan_sjh.
        $admin = null;
        if (!$valid) {
            $admin = Admin::findByEmail($email);

            $adminHash  = is_array($admin)
                && isset($admin['kata_sandi'])
                && is_string($admin['kata_sandi'])
                && $admin['kata_sandi'] !== ''
                ? $admin['kata_sandi']
                : $dummyHash;
            $adminValid = is_array($admin) && password_verify($password, $adminHash);

            $admin = $adminValid ? $admin : null;
        }

        if (!$valid && $admin === null) {
            with_old(['email' => $email]);
            $this->recordFailedLogin($email);
            usleep(300000);
            flash('error', 'Email atau kata sandi tidak valid.');
            redirect('/login');
        }

        $this->clearFailedLogin($email);

        if ($admin !== null) {
            Auth::login($admin, 'admin');
            flash('success', 'Selamat datang, ' . (string) ($admin['nama_admin'] ?? '') . '.');
            redirect('/admin/questions');
        }

        if (password_needs_rehash($usaha['kata_sandi'], PASSWORD_DEFAULT)) {
            $newHash = password_hash($password, PASSWORD_DEFAULT);

            $hashStmt = db()->prepare(
                'UPDATE usaha SET kata_sandi = :kata_sandi WHERE id_usaha = :id_usaha'
            );
            $hashStmt->execute([
                'kata_sandi' => $newHash,
                'id_usaha'   => (int) $usaha['id_usaha'],
            ]);
        }

        Auth::login($usaha);
        flash('success', 'Selamat datang kembali, ' . (string) ($usaha['nama_pemilik'] ?? '') . '.');
        redirect('/dashboard');
    }


    public function showRegister(): void
    {
        if (Auth::check()) {
            redirect(Auth::role() === 'admin' ? '/admin/questions' : '/dashboard');
        }

        view('auth/register', [
            'pageTitle'  => 'Daftar Usaha',
            'activeMenu' => '',
        ]);
    }

    public function register(): void
    {
        $namaUsaha   = trim((string) ($_POST['nama_usaha'] ?? ''));
        $namaPemilik = trim((string) ($_POST['nama_pemilik'] ?? ''));
        $email       = strtolower(trim((string) ($_POST['email'] ?? '')));
        $password    = (string) ($_POST['password'] ?? '');
        $confirmPass = (string) ($_POST['password_confirmation'] ?? '');

        if ($namaUsaha === '' || $namaPemilik === '' || $email === '' || $password === '') {
            with_old([
                'nama_usaha'   => $namaUsaha,
                'nama_pemilik' => $namaPemilik,
                'email'        => $email,
            ]);
            flash('error', 'Semua kolom pendaftaran wajib diisi.');
            redirect('/register');
        }

        if (mb_strlen($namaUsaha) > 150 || mb_strlen($namaPemilik) > 100 || strlen($email) > 120) {
            flash('error', 'Panjang nama usaha, nama pemilik, atau email melebihi batas maksimum.');
            redirect('/register');
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            flash('error', 'Format email tidak valid.');
            redirect('/register');
        }

        if (strlen($password) < 8 || strlen($password) > 255) {
            flash('error', 'Kata sandi harus terdiri dari 8 hingga 255 karakter.');
            redirect('/register');
        }

        if ($password !== $confirmPass) {
            flash('error', 'Konfirmasi kata sandi tidak cocok.');
            redirect('/register');
        }

        $checkStmt = db()->prepare('SELECT id_usaha FROM usaha WHERE email = :email LIMIT 1');
        $checkStmt->execute(['email' => $email]);
        if ($checkStmt->fetch()) {
            flash('error', 'Email sudah terdaftar.');
            redirect('/register');
        }

        $hash = password_hash($password, PASSWORD_DEFAULT);

        $insertStmt = db()->prepare(
            'INSERT INTO usaha (nama_usaha, nama_pemilik, email, kata_sandi)
             VALUES (:nama_usaha, :nama_pemilik, :email, :kata_sandi)'
        );

        try {
            $insertStmt->execute([
                'nama_usaha'   => $namaUsaha,
                'nama_pemilik' => $namaPemilik,
                'email'        => $email,
                'kata_sandi'   => $hash,
            ]);
        } catch (PDOException $e) {
            if ($e->getCode() === '23000') {
                flash('error', 'Email sudah terdaftar.');
                redirect('/register');
            }

            throw $e;
        }

        $newId = (int) db()->lastInsertId();

        Auth::login([
            'id_usaha'     => $newId,
            'nama_usaha'   => $namaUsaha,
            'nama_pemilik' => $namaPemilik,
            'email'        => $email,
        ]);

        flash('success', 'Pendaftaran usaha berhasil.');
        redirect('/dashboard');
    }

    public function logout(): void
    {
        Auth::logout();
        Auth::start();
        flash('success', 'Anda telah keluar.');
        redirect('/login');
    }

    private function loginThrottleKey(string $email): string
    {
        $ip = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        return sha1($ip . '|' . $email);
    }

    private function isLoginRateLimited(string $email): bool
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Auth::start();
        }

        $key    = $this->loginThrottleKey($email);
        $bucket = $_SESSION['_login_attempts'][$key] ?? null;
        if (!is_array($bucket)) {
            return false;
        }

        $lockUntil = (int) ($bucket['lock_until'] ?? 0);
        if ($lockUntil > time()) {
            return true;
        }

        if ($lockUntil > 0 && $lockUntil <= time()) {
            unset($_SESSION['_login_attempts'][$key]);
        }

        return false;
    }

    private function recordFailedLogin(string $email): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Auth::start();
        }

        $key    = $this->loginThrottleKey($email);
        $bucket = is_array($_SESSION['_login_attempts'][$key] ?? null) ? $_SESSION['_login_attempts'][$key] : [];
        $count  = (int) ($bucket['count'] ?? 0) + 1;

        $lockUntil = $count >= 5 ? time() + 300 : 0;
        $_SESSION['_login_attempts'][$key] = [
            'count'      => $count,
            'lock_until' => $lockUntil,
        ];
    }

    private function clearFailedLogin(string $email): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            Auth::start();
        }

        $key = $this->loginThrottleKey($email);
        unset($_SESSION['_login_attempts'][$key]);
    }
}

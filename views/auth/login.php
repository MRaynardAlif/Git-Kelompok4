<?php
// D:\Apps\XAMPP\xampp\htdocs\Git-Kelompok4\views\auth\login.php
//
declare(strict_types=1);

$title  = $title ?? 'Masuk';
$active = $active ?? '';
?>
<div class="auth-split">
    <aside class="auth-brand-panel">
        <div class="auth-brand-top">HalalChain</div>

        <div class="auth-brand-hero">
            <div class="auth-illustration-box">Ilustrasi / logo</div>
            <h2 class="auth-hero-title">Masuk ke HalalChain</h2>
            <p class="auth-hero-desc">
                Catat bahan baku, kelola pemasok, dan ukur kesiapan sertifikasi halal usaha Anda.
            </p>
        </div>

        <div class="auth-brand-footer">&copy; HalalChain</div>
    </aside>

    <main class="auth-form-panel">
        <div class="card auth-card">
            <h1>Masuk</h1>
            <p class="subtitle">Masuk untuk mengelola usaha Anda.</p>

            <form method="post" action="<?= e(url('/login')) ?>" style="margin-top: 1.15rem;">
                <?= Csrf::field() ?>

                <div>
                    <label for="email">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        value="<?= old('email') ?>"
                        placeholder="nama@usaha.com"
                        required
                        autocomplete="email"
                    >
                </div>

                <div style="margin-top: 0.9rem;">
                    <label for="password">Kata Sandi</label>
                    <div class="password-row">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            placeholder="Kata sandi"
                            required
                            autocomplete="current-password"
                        >
                        <button type="button" id="togglePassword" class="password-toggle">Tampilkan</button>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary auth-submit-btn">Masuk</button>
            </form>

            <p class="subtitle auth-footer-link">
                Belum punya akun? <a href="<?= e(url('/register')) ?>">Daftar</a>
            </p>
        </div>
    </main>
</div>

<script>
(function () {
    var btn = document.getElementById('togglePassword');
    var input = document.getElementById('password');
    if (!btn || !input) return;

    btn.addEventListener('click', function () {
        var isHidden = input.getAttribute('type') === 'password';
        input.setAttribute('type', isHidden ? 'text' : 'password');
        btn.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
    });
})();
</script>

<?php
// D:\Apps\XAMPP\xampp\htdocs\Git-Kelompok4\views\auth\register.php
//
declare(strict_types=1);

$title  = $title ?? 'Daftar Usaha';
$active = $active ?? '';
?>
<div class="auth-split">
    <aside class="auth-brand-panel">
        <div class="auth-brand-top">HalalChain</div>

        <div class="auth-brand-hero">
            <div class="auth-illustration-box">Ilustrasi / logo</div>
            <h2 class="auth-hero-title">Daftarkan usaha Anda</h2>
            <p class="auth-hero-desc">
                Catat bahan baku, kelola pemasok, dan ukur kesiapan sertifikasi halal usaha Anda.
            </p>
        </div>

        <div class="auth-brand-footer">&copy; HalalChain</div>
    </aside>

    <main class="auth-form-panel">
        <div class="card auth-card">
            <h1>Daftar Usaha</h1>
            <p class="subtitle">Buat akun untuk UMKM pangan Anda.</p>

            <form method="post" action="<?= e(url('/register')) ?>" style="margin-top: 1.15rem;">
                <?= Csrf::field() ?>

                <div>
                    <label for="nama_usaha">Nama Usaha</label>
                    <input
                        id="nama_usaha"
                        name="nama_usaha"
                        type="text"
                        maxlength="150"
                        value="<?= old('nama_usaha') ?>"
                        placeholder="Nama usaha"
                        required
                    >
                </div>

                <div style="margin-top: 0.85rem;">
                    <label for="nama_pemilik">Nama Pemilik</label>
                    <input
                        id="nama_pemilik"
                        name="nama_pemilik"
                        type="text"
                        maxlength="100"
                        value="<?= old('nama_pemilik') ?>"
                        placeholder="Nama pemilik"
                        required
                    >
                </div>

                <div style="margin-top: 0.85rem;">
                    <label for="email">Email</label>
                    <input
                        id="email"
                        name="email"
                        type="email"
                        maxlength="120"
                        value="<?= old('email') ?>"
                        placeholder="nama@usaha.com"
                        required
                        autocomplete="email"
                    >
                </div>

                <div style="margin-top: 0.85rem;">
                    <label for="password">Kata Sandi</label>
                    <div class="password-row">
                        <input
                            id="password"
                            name="password"
                            type="password"
                            minlength="8"
                            maxlength="255"
                            placeholder="Minimal 8 karakter"
                            required
                            autocomplete="new-password"
                        >
                        <button type="button" id="toggleRegPassword" class="password-toggle">Tampilkan</button>
                    </div>
                </div>

                <div style="margin-top: 0.85rem;">
                    <label for="password_confirmation">Konfirmasi Kata Sandi</label>
                    <input
                        id="password_confirmation"
                        name="password_confirmation"
                        type="password"
                        minlength="8"
                        maxlength="255"
                        placeholder="Ulangi kata sandi"
                        required
                        autocomplete="new-password"
                    >
                </div>

                <button type="submit" class="btn btn-primary auth-submit-btn">Daftar</button>
            </form>

            <p class="subtitle auth-footer-link">
                Sudah punya akun? <a href="<?= e(url('/login')) ?>">Masuk</a>
            </p>
        </div>
    </main>
</div>

<script>
(function () {
    var btn = document.getElementById('toggleRegPassword');
    var passInput = document.getElementById('password');
    var confirmInput = document.getElementById('password_confirmation');
    if (!btn || !passInput) return;

    btn.addEventListener('click', function () {
        var isHidden = passInput.getAttribute('type') === 'password';
        var nextType = isHidden ? 'text' : 'password';
        passInput.setAttribute('type', nextType);
        if (confirmInput) {
            confirmInput.setAttribute('type', nextType);
        }
        btn.textContent = isHidden ? 'Sembunyikan' : 'Tampilkan';
    });
})();
</script>

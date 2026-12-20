<?php
// views/layout/sidebar.php
// $active selects the highlighted item (set it in each page view).

if (Auth::role() === 'admin') {
    $menu = [
        'admin_questions' => ['Pertanyaan SJH', '/admin/questions'],
    ];
} else {
    $menu = [
        'dashboard' => ['Dashboard',     '/dashboard'],
        'materials' => ['Bahan Baku',    '/materials'],
        'suppliers' => ['Pemasok',       '/suppliers'],
        'checklist' => ['Checklist SJH', '/checklist'],
        'reports'   => ['Laporan SJH',   '/reports'],
    ];
}
?>
<aside class="sidebar" id="app-sidebar">
    <div class="brand"><?= e(APP_NAME) ?></div>

    <nav aria-label="Menu utama">
        <?php foreach ($menu as $key => [$label, $path]): ?>
            <a class="nav-link<?= ($active ?? '') === $key ? ' active' : '' ?>"
               href="<?= e(url($path)) ?>"
               <?= ($active ?? '') === $key ? 'aria-current="page"' : '' ?>><?= e($label) ?></a>
        <?php endforeach; ?>
    </nav>

    <?php if (Auth::check()): ?>
        <form class="sidebar-foot" method="post" action="<?= e(url('/logout')) ?>">
            <?= Csrf::field() ?>
            <button type="submit" class="btn btn-outline btn-block">Keluar</button>
        </form>
    <?php endif; ?>
</aside>

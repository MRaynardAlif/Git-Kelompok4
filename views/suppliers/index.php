<?php
// views/suppliers/index.php
declare(strict_types=1);

$title     = $title ?? 'Pemasok';
$active    = $active ?? 'suppliers';
$suppliers = $suppliers ?? [];
$search    = (string) ($search ?? '');
$status    = (string) ($status ?? '');

$selectedSupplier = $selectedSupplier ?? null;
$selectedSupplier = is_array($selectedSupplier) ? $selectedSupplier : [];

$linkedMaterials = $linkedMaterials ?? [];
$linkedMaterials = is_array($linkedMaterials) ? $linkedMaterials : [];

$panelId        = (int) ($selectedSupplier['id_pemasok'] ?? 0);
$panelActionUrl = $panelId > 0 ? url("/suppliers/{$panelId}") : url('/suppliers');
$isEdit = $panelId > 0;
$old    = old_input();
$hasOld = $old !== [];
$src    = fn(string $k, string $d = '') => (string) ($old[$k] ?? $selectedSupplier[$k] ?? $d);

$panelName    = $src('nama_pemasok');
$panelAddress = $src('alamat');
$panelCity    = $src('kota');
$panelPhone   = $src('telepon');
$panelEmail   = $src('email');
$panelNotes   = $src('catatan_sertifikasi_halal');
$panelStatus  = $src('status', 'aktif');
?>
<div class="suppliers-page">
    <div style="display: grid; grid-template-columns: minmax(0, 2fr) minmax(270px, 1fr); gap: 1.25rem; align-items: start;">
        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
                <div>
                    <h2>Daftar Pemasok</h2>
                    <p class="subtitle">Kelola data pemasok dan catatan sertifikasi halal untuk usaha Anda.</p>
                </div>
                <?php if (empty($action)): ?>
                    <a href="<?= e(url('/suppliers') . '#detail-pemasok') ?>" class="btn btn-primary">+ Tambah Pemasok</a>
                <?php endif; ?>
            </div>

            <form method="get" action="<?= e(url('/suppliers')) ?>" class="filter-form">
                <div>
                    <label for="q">Cari</label>
                    <input
                        id="q"
                        type="text"
                        name="q"
                        value="<?= e($search) ?>"
                        placeholder="Cari nama pemasok"
                    >
                </div>

                <div>
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="">Pilih...</option>
                        <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>

                <div class="filter-actions">
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <?php if ($search !== '' || $status !== ''): ?>
                        <a href="<?= e(url('/suppliers')) ?>" class="btn-outline">Reset</a>
                    <?php endif; ?>
                </div>
            </form>

            <div style="overflow-x: auto; margin-top: 1.25rem;">
                <table class="table">
                    <thead>
                        <tr>
                            <th>Nama Pemasok</th>
                            <th>Kota</th>
                            <th>Kontak</th>
                            <th>Jumlah Bahan</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($suppliers)): ?>
                            <tr>
                                <td colspan="6">Belum ada data pemasok.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($suppliers as $row): ?>
                                <?php
                                if (!is_array($row)) {
                                    continue;
                                }
                                $id         = (int) ($row['id_pemasok'] ?? 0);
                                $namaSup    = (string) ($row['nama_pemasok'] ?? '-');
                                $kotaSup    = (string) ($row['kota'] ?? '-');
                                $teleponSup = (string) ($row['telepon'] ?? '');
                                $emailSup   = (string) ($row['email'] ?? '');
                                $kontakSup  = $teleponSup !== '' ? $teleponSup : ($emailSup !== '' ? $emailSup : '-');
                                $jmlBahan   = (int) ($row['jumlah_bahan'] ?? 0);
                                $statusSup = (string) ($row['status'] ?? 'aktif');
                                // The fragment scrolls the detail panel into view on small screens,
                                // where it sits below the table.
                                $viewUrl    = url('/suppliers?selected=' . $id) . '#detail-pemasok';
                                ?>
                                <tr class="<?= $id === $panelId ? 'is-selected' : '' ?>">
                                    <td>
                                        <a href="<?= e($viewUrl) ?>" class="row-link"<?= $id === $panelId ? ' aria-current="true"' : '' ?>>
                                            <strong><?= e($namaSup) ?></strong>
                                        </a>
                                        <?php if (!empty($row['catatan_sertifikasi_halal'])): ?>
                                            <div class="subtitle">
                                                <?= e(mb_strimwidth((string) $row['catatan_sertifikasi_halal'], 0, 80, '…')) ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= e($kotaSup !== '' ? $kotaSup : '-') ?></td>
                                    <td><?= e($kontakSup) ?></td>
                                    <td><?= e(str_pad((string) $jmlBahan, 2, '0', STR_PAD_LEFT)) ?></td>
                                    <td><span class="badge status-<?= e($statusSup) ?>"><?= e(ucfirst($statusSup)) ?></span></td>
                                    <td style="white-space: nowrap;">
                                        <a href="<?= e($viewUrl) ?>" class="btn-outline">Ubah</a>
                                        <form
                                            method="post"
                                            action="<?= e(url("/suppliers/{$id}/delete")) ?>"
                                            style="display: inline; margin-left: 0.35rem;"
                                            onsubmit="return confirm('Hapus pemasok ini?');"
                                        >
                                            <?= Csrf::field() ?>
                                            <button
                                                type="submit"
                                                class="btn-outline btn-outline-danger"
                                                <?= $jmlBahan > 0 ? 'disabled title="Masih dipakai ' . $jmlBahan . ' bahan baku"' : '' ?>
                                            >Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <aside class="card" id="detail-pemasok" aria-label="Detail Pemasok">
            <div class="panel-head">
                <h3><?= $isEdit ? 'Ubah Pemasok' : 'Tambah Pemasok Baru' ?></h3>
                <?php if ($isEdit): ?>
                    <a href="<?= e(url('/suppliers') . '#detail-pemasok') ?>" class="btn-outline">+ Pemasok Baru</a>
                <?php endif; ?>
            </div>
            <p class="subtitle">
                <?= $isEdit
                    ? 'Anda sedang mengubah: ' . e((string) ($selectedSupplier['nama_pemasok'] ?? ''))
                    : 'Isi data di bawah, lalu klik Simpan Pemasok.' ?>
            </p>

            <form method="post" action="<?= e($panelActionUrl) ?>" style="margin-top: 1rem;">
                <?= Csrf::field() ?>

                <div>
                    <label for="panel_nama_pemasok">Nama Pemasok</label>
                    <input
                        id="panel_nama_pemasok"
                        name="nama_pemasok"
                        type="text"
                        maxlength="150"
                        placeholder="Nama pemasok"
                        value="<?= e($panelName) ?>"
                        required
                        <?= ($isEdit || $hasOld) ? 'autofocus' : '' ?>
                    >
                </div>

                <div style="margin-top: 0.75rem;">
                    <label for="panel_alamat">Alamat</label>
                    <input
                        id="panel_alamat"
                        name="alamat"
                        type="text"
                        maxlength="255"
                        placeholder="Alamat pemasok"
                        value="<?= e($panelAddress) ?>"
                    >
                </div>

                <div style="margin-top: 0.75rem;">
                    <label for="panel_kota">Kota</label>
                    <input
                        id="panel_kota"
                        name="kota"
                        type="text"
                        maxlength="80"
                        placeholder="Kota pemasok"
                        value="<?= e($panelCity) ?>"
                    >
                </div>

                <div style="margin-top: 0.75rem;">
                    <label for="panel_telepon">Telepon</label>
                    <input
                        id="panel_telepon"
                        name="telepon"
                        type="tel"
                        maxlength="20"
                        placeholder="08xx-xxxx-xxxx"
                        value="<?= e($panelPhone) ?>"
                    >
                </div>

                <div style="margin-top: 0.75rem;">
                    <label for="panel_email">Email</label>
                    <input
                        id="panel_email"
                        name="email"
                        type="email"
                        maxlength="120"
                        placeholder="email@pemasok.com"
                        value="<?= e($panelEmail) ?>"
                    >
                </div>

                <div style="margin-top: 0.75rem;">
                    <label for="panel_catatan_halal">Catatan Sertifikasi Halal Pemasok</label>
                    <textarea
                        id="panel_catatan_halal"
                        name="catatan_sertifikasi_halal"
                        rows="3"
                        placeholder="Catatan sertifikasi halal"
                    ><?= e($panelNotes) ?></textarea>
                </div>

                <div style="margin-top: 0.75rem;">
                    <label for="panel_status">Status</label>
                    <select id="panel_status" name="status" required>
                        <option value="aktif" <?= $panelStatus === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                        <option value="nonaktif" <?= $panelStatus === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                    </select>
                </div>

                <div style="margin-top: 0.9rem;" role="group" aria-labelledby="linked-materials-label">
                    <p id="linked-materials-label" style="font-size: 0.85rem; font-weight: 500; color: #374151;">Bahan Baku Terkait</p>
                    <div style="display: flex; flex-direction: column; gap: 0.45rem; margin-top: 0.35rem;">
                        <?php if (!empty($linkedMaterials)): ?>
                            <?php foreach ($linkedMaterials as $mat): ?>
                                <?php if (!is_array($mat)) continue; ?>
                                <div class="trace-step" style="padding: 0.6rem 0.75rem;">
                                    <?= e((string) ($mat['nama_bahan'] ?? 'Nama bahan')) ?> &middot;
                                    <?= e((string) ($mat['status_halal'] ?? 'Status')) ?>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <p class="subtitle">Belum ada bahan baku terkait.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="margin-top: 1rem; display: flex; gap: 0.6rem; align-items: center;">
                    <button type="submit" class="btn btn-primary">
                        <?= $isEdit ? 'Simpan Perubahan' : 'Simpan Pemasok' ?>
                    </button>
                    <a href="<?= e(url('/suppliers')) ?>" class="btn-outline">Batal</a>
                </div>
            </form>
        </aside>
    </div>
</div>

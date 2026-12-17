<?php
// D:\Apps\XAMPP\xampp\htdocs\Git-Kelompok4\views\materials\index.php
declare(strict_types=1);

$title      = $title ?? 'Bahan Baku';
$active     = $active ?? 'materials';
$materials  = $materials ?? [];
$search     = $search ?? '';
$category   = $category ?? '';
$status     = $status ?? '';
$categories = $categories ?? [];
$totalCount = count($materials);
?>
<div class="materials-page">
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <div>
                <h2>Daftar Bahan Baku</h2>
                <p class="subtitle">Kelola bahan baku, pemasok, sertifikat halal, dan masa berlakunya.</p>
            </div>
            <?php if (empty($action)): ?>
                <a href="<?= e(url('/materials/create')) ?>" class="btn btn-primary">+ Tambah Bahan Baku</a>
            <?php endif; ?>
        </div>

        <form
            method="get"
            action="<?= e(url('/materials')) ?>"
            style="margin-top: 1.15rem; display: grid; grid-template-columns: minmax(220px, 2fr) minmax(160px, 1fr) minmax(170px, 1fr) auto; gap: 0.65rem; align-items: end;"
        >
            <div>
                <label for="q">Cari</label>
                <input
                    id="q"
                    type="text"
                    name="q"
                    value="<?= e((string) $search) ?>"
                    placeholder="Cari nama bahan atau pemasok..."
                >
            </div>

            <div>
                <label for="kategori">Kategori</label>
                <select id="kategori" name="kategori">
                    <option value="">Semua Kategori</option>
                    <?php foreach ($categories as $cat): ?>
                        <?php $catStr = (string) $cat; ?>
                        <option value="<?= e($catStr) ?>" <?= (string) $category === $catStr ? 'selected' : '' ?>>
                            <?= e($catStr) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="status">Status Halal</label>
                <select id="status" name="status">
                    <option value="">Semua Status Halal</option>
                    <option value="Halal" <?= (string) $status === 'Halal' ? 'selected' : '' ?>>Halal</option>
                    <option value="Kedaluwarsa" <?= (string) $status === 'Kedaluwarsa' ? 'selected' : '' ?>>Kedaluwarsa</option>
                    <option value="Belum Ada Sertifikat" <?= (string) $status === 'Belum Ada Sertifikat' ? 'selected' : '' ?>>Belum Ada Sertifikat</option>
                </select>
            </div>

            <div style="display: flex; gap: 0.5rem; align-items: center;">
                <button type="submit" class="btn btn-primary">Filter</button>
                <?php if ($search !== '' || $category !== '' || $status !== ''): ?>
                    <a href="<?= e(url('/materials')) ?>" class="btn-outline">Reset</a>
                <?php endif; ?>
            </div>
        </form>

        <div style="overflow-x: auto; margin-top: 1.25rem;">
            <table class="table">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Nama Bahan</th>
                        <th>Kategori</th>
                        <th>Asal Produsen</th>
                        <th>Pemasok</th>
                        <th>Sertifikat</th>
                        <th>Status Halal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($materials)): ?>
                        <tr>
                            <td colspan="8">Belum ada data bahan baku.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($materials as $i => $row): ?>
                            <?php
                            if (!is_array($row)) {
                                continue;
                            }
                            $id = (int) ($row['id_bahan'] ?? 0);
                            $statusHalal = (string) ($row['status_halal'] ?? 'Belum Ada Sertifikat');
                            ?>
                            <tr>
                                <td><?= e((string) ($i + 1)) ?></td>
                                <td>
                                    <a href="<?= e(url("/materials/{$id}")) ?>">
                                        <strong><?= e((string) ($row['nama_bahan'] ?? '-')) ?></strong>
                                    </a>
                                </td>
                                <td><?= e((string) ($row['kategori'] ?? '-')) ?></td>
                                <td><?= e((string) (!empty($row['asal_negara_produsen']) ? $row['asal_negara_produsen'] : '-')) ?></td>
                                <td><?= e((string) ($row['nama_pemasok'] ?? '-')) ?></td>
                                <td>
                                    <div><?= e((string) (!empty($row['no_sertifikat_halal']) ? $row['no_sertifikat_halal'] : '-')) ?></div>
                                    <div class="subtitle">
                                        <?= !empty($row['masa_berlaku']) ? 'Berlaku s.d. ' . e((string) $row['masa_berlaku']) : 'Tanpa tanggal berlaku' ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="<?= e(status_class($statusHalal)) ?>">
                                        <?= e($statusHalal) ?>
                                    </span>
                                </td>
                                <td style="white-space: nowrap;">
                                    <a href="<?= e(url("/materials/{$id}")) ?>" class="btn-outline">Detail</a>
                                    <a href="<?= e(url("/materials/{$id}/edit")) ?>" class="btn-outline" style="margin-left: 0.35rem;">Edit</a>
                                    <form
                                        method="post"
                                        action="<?= e(url("/materials/{$id}/delete")) ?>"
                                        style="display: inline; margin-left: 0.35rem;"
                                        onsubmit="return confirm('Hapus bahan baku ini?');"
                                    >
                                        <?= Csrf::field() ?>
                                        <button type="submit" class="btn-outline btn-outline-danger">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div style="margin-top: 0.85rem; display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <span class="subtitle">Menampilkan <?= e((string) $totalCount) ?> bahan baku</span>
        </div>
    </div>
</div>

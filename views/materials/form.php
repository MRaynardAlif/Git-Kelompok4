<?php
// D:\Apps\XAMPP\xampp\htdocs\Git-Kelompok4\views\materials\form.php
declare(strict_types=1);

$material   = $material ?? null;
$suppliers  = $suppliers ?? [];
$categories = $categories ?? [];
$isEdit     = ($mode ?? 'create') === 'edit' && is_array($material);
$title      = $title ?? ($isEdit ? 'Edit Bahan Baku' : 'Tambah Bahan Baku');
$mat        = is_array($material) ? $material : [];

$actionUrl = $isEdit
    ? url('/materials/' . (int) ($mat['id_bahan'] ?? 0))
    : url('/materials');

$selectedSupplier = (string) ($_POST['id_pemasok'] ?? ($mat['id_pemasok'] ?? ''));
$selectedCategory = (string) ($_POST['kategori'] ?? ($mat['kategori'] ?? ''));

$selectedSupplierName = 'Pemasok';
if ($selectedSupplier !== '' && is_array($suppliers)) {
    foreach ($suppliers as $sup) {
        if (is_array($sup) && (string) ($sup['id_pemasok'] ?? '') === $selectedSupplier) {
            $supLabel = (string) ($sup['nama_pemasok'] ?? 'Pemasok');
            $selectedSupplierName = $supLabel !== '' ? $supLabel : 'Pemasok';
            break;
        }
    }
}

$previewOrigin   = (string) old('asal_negara_produsen', (string) ($mat['asal_negara_produsen'] ?? ''));
$previewMaterial = (string) old('nama_bahan', (string) ($mat['nama_bahan'] ?? ''));
?>
<div class="material-form-page">
    <?php if (empty($suppliers)): ?>
        <div class="alert alert-warning" role="status">
            Anda belum memiliki data pemasok.
            <a href="<?= e(url('/suppliers') . '#detail-pemasok') ?>">Tambah pemasok terlebih dahulu</a> sebelum menambah bahan baku.
        </div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: minmax(0, 2.15fr) minmax(260px, 1fr); gap: 1.25rem; align-items: start;">
        <div class="card">
            <h3>Data Bahan Baku</h3>
            <p class="subtitle">
                <?= e($isEdit ? 'Perbarui data bahan baku, sertifikasi halal, dan berkas pendukung.' : 'Lengkapi informasi bahan baku, sertifikasi halal, dan pemasok.') ?>
            </p>

            <form method="post" action="<?= e($actionUrl) ?>" enctype="multipart/form-data" style="margin-top: 1rem;">
                <?= Csrf::field() ?>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.85rem;">
                    <div>
                        <label for="nama_bahan">Nama Bahan *</label>
                        <input
                            id="nama_bahan"
                            name="nama_bahan"
                            type="text"
                            maxlength="150"
                            placeholder="mis. nama bahan"
                            value="<?= old('nama_bahan', (string) ($mat['nama_bahan'] ?? '')) ?>"
                            required
                        >
                    </div>

                    <div>
                        <label for="kategori">Kategori *</label>
                        <select id="kategori" name="kategori" required>
                            <option value="">Pilih...</option>
                            <?php if (is_array($categories)): ?>
                                <?php foreach ($categories as $cat): ?>
                                    <?php $catStr = (string) $cat; ?>
                                    <option value="<?= e($catStr) ?>" <?= $selectedCategory === $catStr ? 'selected' : '' ?>>
                                        <?= e($catStr) ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div>
                        <label for="asal_negara_produsen">Asal / Negara Produsen</label>
                        <input
                            id="asal_negara_produsen"
                            name="asal_negara_produsen"
                            type="text"
                            maxlength="100"
                            placeholder="Asal bahan"
                            value="<?= old('asal_negara_produsen', (string) ($mat['asal_negara_produsen'] ?? '')) ?>"
                        >
                    </div>

                    <div>
                        <label for="id_pemasok">Pemasok (terhubung ke data Pemasok) *</label>
                        <select id="id_pemasok" name="id_pemasok" required>
                            <option value="">Pilih...</option>
                            <?php if (is_array($suppliers)): ?>
                                <?php foreach ($suppliers as $sup): ?>
                                    <?php
                                    if (!is_array($sup)) {
                                        continue;
                                    }
                                    $supId   = (string) ($sup['id_pemasok'] ?? '');
                                    $supName = (string) ($sup['nama_pemasok'] ?? '');
                                    $supCity = (string) ($sup['kota'] ?? '');
                                    ?>
                                    <option value="<?= e($supId) ?>" <?= $selectedSupplier === $supId ? 'selected' : '' ?>>
                                        <?= e($supName) ?>
                                        <?= $supCity !== '' ? ' (' . e($supCity) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div>
                        <label for="no_sertifikat_halal">No. Sertifikat Halal</label>
                        <input
                            id="no_sertifikat_halal"
                            name="no_sertifikat_halal"
                            type="text"
                            maxlength="80"
                            placeholder="Nomor sertifikat"
                            value="<?= old('no_sertifikat_halal', (string) ($mat['no_sertifikat_halal'] ?? '')) ?>"
                        >
                    </div>

                    <div>
                        <label for="lembaga_penerbit">Lembaga Penerbit</label>
                        <input
                            id="lembaga_penerbit"
                            name="lembaga_penerbit"
                            type="text"
                            maxlength="100"
                            placeholder="BPJPH / lembaga lain"
                            value="<?= old('lembaga_penerbit', (string) ($mat['lembaga_penerbit'] ?? '')) ?>"
                        >
                    </div>
                </div>

                <div style="margin-top: 0.85rem;">
                    <label for="masa_berlaku">Masa Berlaku (Wajib jika No. Sertifikat diisi)</label>
                    <input
                        id="masa_berlaku"
                        name="masa_berlaku"
                        type="date"
                        value="<?= old('masa_berlaku', (string) ($mat['masa_berlaku'] ?? '')) ?>"
                    >
                </div>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.85rem; margin-top: 0.85rem;">
                    <div class="upload-box">
                        <label for="foto_bahan">Foto Bahan</label>
                        <p class="subtitle" style="margin-bottom: 0.4rem;">Unggah foto (JPG, PNG, WEBP)</p>
                        <input id="foto_bahan" name="foto_bahan" type="file" accept="image/jpeg,image/png,image/webp">
                        <?php if ($isEdit && !empty($mat['foto_bahan'])): ?>
                            <div class="subtitle" style="margin-top: 0.35rem;">
                                Saat ini: <a href="<?= e(upload_url('materials', (string) $mat['foto_bahan'])) ?>" target="_blank" rel="noopener">Lihat Foto</a>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="upload-box">
                        <label for="dokumen_sertifikat">Dokumen Sertifikat Halal</label>
                        <p class="subtitle" style="margin-bottom: 0.4rem;">Unggah berkas (PDF, JPG, PNG, WEBP)</p>
                        <input id="dokumen_sertifikat" name="dokumen_sertifikat" type="file" accept="application/pdf,image/jpeg,image/png,image/webp">
                        <?php if ($isEdit && !empty($mat['dokumen_sertifikat'])): ?>
                            <div class="subtitle" style="margin-top: 0.35rem;">
                                Saat ini: <a href="<?= e(upload_url('certificates', (string) $mat['dokumen_sertifikat'])) ?>" target="_blank" rel="noopener">Lihat Dokumen</a>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <div style="margin-top: 0.85rem;">
                    <label for="catatan">Catatan</label>
                    <textarea id="catatan" name="catatan" rows="3"><?= old('catatan', (string) ($mat['catatan'] ?? '')) ?></textarea>
                </div>

                <div style="margin-top: 1.15rem; display: flex; gap: 0.75rem; align-items: center;">
                    <button type="submit" class="btn btn-primary">
                        <?= e($isEdit ? 'Simpan Perubahan' : 'Simpan') ?>
                    </button>
                    <a href="<?= e(url('/materials')) ?>" class="btn-outline">Batal</a>
                </div>
            </form>
        </div>

        <aside class="card" aria-label="Jejak Asal Bahan">
            <h3>Jejak Asal Bahan</h3>
            <p class="subtitle">Alur ketertelusuran bahan baku hingga produk jadi.</p>

            <div class="trace-flow" style="display: flex; flex-direction: column; align-items: center; gap: 0.45rem; margin-top: 1rem;">
                <div class="trace-step">
                    <strong><?= e($previewOrigin !== '' ? $previewOrigin : 'Produsen / Asal') ?></strong>
                </div>
                <span class="subtitle" aria-hidden="true">&darr;</span>
                <div class="trace-step">
                    <strong><?= e($selectedSupplierName) ?></strong>
                </div>
                <span class="subtitle" aria-hidden="true">&darr;</span>
                <div class="trace-step">
                    <strong><?= e($previewMaterial !== '' ? $previewMaterial : 'Bahan Baku di Usaha Anda') ?></strong>
                </div>
                <span class="subtitle" aria-hidden="true">&darr;</span>
                <div class="trace-step">
                    <strong>Produk Jadi</strong>
                </div>
            </div>
        </aside>
    </div>
</div>

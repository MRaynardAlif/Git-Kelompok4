<?php
// views/admin/questions/form.php
declare(strict_types=1);

$pertanyaan    = $pertanyaan ?? null;
$kriteriaList  = $kriteriaList ?? [];
$isEdit        = ($mode ?? 'create') === 'edit' && is_array($pertanyaan);
$p             = is_array($pertanyaan) ? $pertanyaan : [];

$actionUrl = $isEdit
    ? url('/admin/questions/' . (int) ($p['id_pertanyaan'] ?? 0))
    : url('/admin/questions');

$selectedKriteria = (string) ($_POST['id_kriteria'] ?? ($p['id_kriteria'] ?? ''));
?>
<div class="card" style="max-width: 760px;">
    <h3><?= e($isEdit ? 'Edit Pertanyaan SJH' : 'Tambah Pertanyaan SJH') ?></h3>
    <p class="subtitle">
        <?= e($isEdit
            ? 'Perbarui kriteria, nomor urut, atau teks pertanyaan.'
            : 'Pertanyaan akan dijawab oleh pemilik usaha pada halaman Checklist SJH.') ?>
    </p>

    <form method="post" action="<?= e($actionUrl) ?>" style="margin-top: 1rem;">
        <?= Csrf::field() ?>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 0.85rem;">
            <div>
                <label for="id_kriteria">Kriteria *</label>
                <select id="id_kriteria" name="id_kriteria" required>
                    <option value="">Pilih...</option>
                    <?php foreach ($kriteriaList as $k): ?>
                        <?php $kid = (string) ($k['id_kriteria'] ?? ''); ?>
                        <option value="<?= e($kid) ?>" <?= $selectedKriteria === $kid ? 'selected' : '' ?>>
                            <?= e((string) ($k['nama_kriteria'] ?? '')) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div>
                <label for="nomor_urut">Nomor Urut *</label>
                <input
                    id="nomor_urut"
                    name="nomor_urut"
                    type="number"
                    min="1"
                    max="65535"
                    placeholder="mis. 1"
                    value="<?= old('nomor_urut', (string) ($p['nomor_urut'] ?? '')) ?>"
                    required
                >
            </div>
        </div>

        <div style="margin-top: 0.85rem;">
            <label for="teks_pertanyaan">Teks Pertanyaan *</label>
            <textarea
                id="teks_pertanyaan"
                name="teks_pertanyaan"
                rows="4"
                maxlength="2000"
                placeholder="Tulis pertanyaan sesuai regulasi sertifikasi halal"
                required
            ><?= old('teks_pertanyaan', (string) ($p['teks_pertanyaan'] ?? '')) ?></textarea>
        </div>

        <div style="margin-top: 1.15rem; display: flex; gap: 0.75rem; align-items: center;">
            <button type="submit" class="btn btn-primary">
                <?= e($isEdit ? 'Simpan Perubahan' : 'Simpan') ?>
            </button>
            <a href="<?= e(url('/admin/questions')) ?>" class="btn-outline">Batal</a>
        </div>
    </form>
</div>

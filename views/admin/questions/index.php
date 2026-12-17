<?php
// views/admin/questions/index.php
declare(strict_types=1);

$kriteriaList     = $kriteriaList ?? [];
$selectedKriteria = $selectedKriteria ?? null;
$questions        = $questions ?? [];
?>
<div class="card">
    <h3>Pertanyaan SJH</h3>
    <p class="subtitle">
        Kelola pertanyaan pada tiap kriteria standar SJH. Pertanyaan yang sudah dijawab usaha
        tidak dapat dihapus.
    </p>

    <form method="get" action="<?= e(url('/admin/questions')) ?>"
          style="margin-top: 0.85rem; display: flex; gap: 0.75rem; align-items: end; flex-wrap: wrap;">
        <div>
            <label for="kriteria">Filter Kriteria</label>
            <select id="kriteria" name="kriteria">
                <option value="">Semua kriteria</option>
                <?php foreach ($kriteriaList as $k): ?>
                    <?php $kid = (string) ($k['id_kriteria'] ?? ''); ?>
                    <option value="<?= e($kid) ?>"
                        <?= $selectedKriteria !== null && (string) $selectedKriteria === $kid ? 'selected' : '' ?>>
                        <?= e((string) ($k['nama_kriteria'] ?? '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <button type="submit" class="btn btn-outline">Terapkan</button>
    </form>

    <div style="margin-top: 1rem; overflow-x: auto;">
        <table class="table">
            <thead>
                <tr>
                    <th>Kriteria</th>
                    <th>No.</th>
                    <th>Teks Pertanyaan</th>
                    <th>Jawaban</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($questions)): ?>
                    <tr>
                        <td colspan="5" class="subtitle">Belum ada pertanyaan pada kriteria ini.</td>
                    </tr>
                <?php endif; ?>
                <?php foreach ($questions as $q): ?>
                    <?php
                    $id           = (int) ($q['id_pertanyaan'] ?? 0);
                    $jumlahJawab  = (int) ($q['jumlah_jawaban'] ?? 0);
                    $canDelete    = $jumlahJawab === 0;
                    ?>
                    <tr>
                        <td><?= e((string) ($q['nama_kriteria'] ?? '')) ?></td>
                        <td><?= e((string) ($q['nomor_urut'] ?? '')) ?></td>
                        <td><?= e((string) ($q['teks_pertanyaan'] ?? '')) ?></td>
                        <td><?= $jumlahJawab ?> usaha</td>
                        <td style="display: flex; gap: 0.5rem; align-items: center;">
                            <a class="btn btn-outline" href="<?= e(url('/admin/questions/' . $id . '/edit')) ?>">Edit</a>
                            <form method="post" action="<?= e(url('/admin/questions/' . $id . '/delete')) ?>"
                                  <?= $canDelete ? '' : 'title="Pertanyaan sudah dijawab usaha"' ?>>
                                <?= Csrf::field() ?>
                                <button type="submit" class="btn btn-outline" <?= $canDelete ? '' : 'disabled' ?>>
                                    Hapus
                                </button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<?php
// D:\Apps\XAMPP\xampp\htdocs\Git-Kelompok4\views\checklist\index.php
//
declare(strict_types=1);

$title           = $title ?? 'Checklist SJH';
$active          = $active ?? 'checklist';
$criteria        = $criteria ?? [];
$criterionScores = $criterionScores ?? [];
$readiness       = $readiness ?? [];

$criteria        = is_array($criteria) ? $criteria : [];
$criterionScores = is_array($criterionScores) ? $criterionScores : [];
$readiness       = is_array($readiness) ? $readiness : [];
$percentage      = isset($percentage) && is_numeric($percentage) ? (float) $percentage : 0.0;
$clampedPercent  = max(0.0, min(100.0, $percentage));

$scoreByCriterion = [];
foreach ($criterionScores as $cs) {
    if (is_array($cs) && isset($cs['id_kriteria'])) {
        $scoreByCriterion[(int) $cs['id_kriteria']] = $cs;
    }
}

$activeCriterionId = isset($_GET['kriteria']) && is_numeric($_GET['kriteria'])
    ? (int) $_GET['kriteria']
    : 0;

if ($activeCriterionId <= 0 && !empty($criteria) && is_array($criteria[0])) {
    $activeCriterionId = (int) ($criteria[0]['id_kriteria'] ?? 0);
}

$activeCriterion = null;
foreach ($criteria as $crit) {
    if (is_array($crit) && (int) ($crit['id_kriteria'] ?? 0) === $activeCriterionId) {
        $activeCriterion = $crit;
        break;
    }
}
if ($activeCriterion === null && !empty($criteria) && is_array($criteria[0])) {
    $activeCriterion   = $criteria[0];
    $activeCriterionId = (int) ($activeCriterion['id_kriteria'] ?? 0);
}
?>
<div class="checklist-page">
    <!-- Banner Tingkat Kesiapan Sertifikasi -->
    <div class="card">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem;">
            <div>
                <h2>Tingkat Kesiapan Sertifikasi</h2>
                <p class="subtitle">Dihitung dari jawaban Ya / Sebagian / Tidak pada seluruh kriteria</p>
            </div>
            <div style="font-size: 1.75rem; font-weight: 700; color: #111827; white-space: nowrap;">
                <?= e(str_pad(number_format($clampedPercent, 0), 2, '0', STR_PAD_LEFT)) ?>%
            </div>
        </div>

        <div class="readiness-track" role="progressbar" aria-valuenow="<?= e((string) round($clampedPercent)) ?>" aria-valuemin="0" aria-valuemax="100">
            <div class="readiness-fill" style="width: <?= e((string) $clampedPercent) ?>%;"></div>
        </div>
    </div>

    <?php if (empty($criteria)): ?>
        <div class="card" style="margin-top: 1.25rem;">
            <p class="subtitle">
                Belum ada pertanyaan checklist SJH. Jalankan seed data <code>kriteria_sjh</code> dan <code>pertanyaan_sjh</code> terlebih dahulu.
            </p>
        </div>
    <?php else: ?>
        <div style="display: grid; grid-template-columns: minmax(240px, 290px) minmax(0, 1fr); gap: 1.25rem; align-items: start; margin-top: 1.25rem;">
            <!-- Panel Kiri: Daftar Kriteria & Skor -->
            <aside class="card" aria-label="Kriteria">
                <h3>Kriteria</h3>
                <div style="display: flex; flex-direction: column; gap: 0.35rem; margin-top: 0.85rem;">
                    <?php foreach ($criteria as $crit): ?>
                        <?php
                        if (!is_array($crit)) {
                            continue;
                        }
                        $kid        = (int) ($crit['id_kriteria'] ?? 0);
                        $namaKrit   = (string) ($crit['nama_kriteria'] ?? '');
                        $cs         = $scoreByCriterion[$kid] ?? [];
                        $skorPersen = isset($cs['skor_persen']) && is_numeric($cs['skor_persen'])
                            ? (float) $cs['skor_persen']
                            : 0.0;
                        $isSelected = $kid === $activeCriterionId;
                        $itemUrl    = url('/checklist?kriteria=' . $kid);
                        ?>
                        <a
                            href="<?= e($itemUrl) ?>"
                            class="criteria-nav-item <?= $isSelected ? 'is-active' : '' ?>"
                        >
                            <span class="criteria-nav-label"><?= e($namaKrit) ?></span>
                            <span class="criteria-nav-score"><?= e(str_pad(number_format($skorPersen, 0), 2, '0', STR_PAD_LEFT)) ?>%</span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </aside>

            <!-- Panel Kanan: Form Pertanyaan Kriteria Terpilih -->
            <div>
                <form method="post" action="<?= e(url('/checklist')) ?>">
                    <?= Csrf::field() ?>
                    <input type="hidden" name="active_kriteria" value="<?= e((string) $activeCriterionId) ?>">

                    <?php foreach ($criteria as $crit): ?>
                        <?php
                        if (!is_array($crit)) {
                            continue;
                        }
                        $kid          = (int) ($crit['id_kriteria'] ?? 0);
                        $namaKrit     = (string) ($crit['nama_kriteria'] ?? '');
                        $isCurrentTab = $kid === $activeCriterionId;
                        $questions    = is_array($crit['questions'] ?? null) ? $crit['questions'] : [];
                        ?>
                        <div style="<?= $isCurrentTab ? '' : 'display: none;' ?>">
                            <h3 style="margin-bottom: 0.85rem;">Kriteria: <?= e($namaKrit) ?></h3>

                            <?php if (empty($questions)): ?>
                                <div class="card">
                                    <p class="subtitle">Belum ada pertanyaan untuk kriteria ini.</p>
                                </div>
                            <?php else: ?>
                                <div style="display: flex; flex-direction: column; gap: 0.85rem;">
                                    <?php foreach ($questions as $q): ?>
                                        <?php
                                        if (!is_array($q)) {
                                            continue;
                                        }
                                        $qid     = (int) ($q['id_pertanyaan'] ?? 0);
                                        $noUrut  = (int) ($q['nomor_urut'] ?? 0);
                                        $teksQ   = (string) ($q['teks_pertanyaan'] ?? '');
                                        $curAns  = (string) ($q['jawaban'] ?? '');
                                        $curNote = (string) ($q['catatan_bukti'] ?? '');
                                        ?>
                                        <div class="card">
                                            <div>
                                                <strong><?= e($noUrut . '. ' . $teksQ) ?></strong>
                                            </div>

                                            <div style="margin-top: 0.55rem; display: flex; gap: 1.25rem; flex-wrap: wrap; align-items: center;">
                                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 400; cursor: pointer;">
                                                    <input type="radio" name="jawaban[<?= $qid ?>]" value="Ya" <?= $curAns === 'Ya' ? 'checked' : '' ?>>
                                                    Ya
                                                </label>
                                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 400; cursor: pointer;">
                                                    <input type="radio" name="jawaban[<?= $qid ?>]" value="Sebagian" <?= $curAns === 'Sebagian' ? 'checked' : '' ?>>
                                                    Sebagian
                                                </label>
                                                <label style="display: inline-flex; align-items: center; gap: 0.35rem; font-weight: 400; cursor: pointer;">
                                                    <input type="radio" name="jawaban[<?= $qid ?>]" value="Tidak" <?= $curAns === 'Tidak' ? 'checked' : '' ?>>
                                                    Tidak
                                                </label>
                                            </div>

                                            <div style="margin-top: 0.65rem;">
                                                <label for="catatan_<?= $qid ?>" class="subtitle" style="display: block; margin-bottom: 0.25rem;">
                                                    Catatan / bukti (opsional)
                                                </label>
                                                <input
                                                    id="catatan_<?= $qid ?>"
                                                    type="text"
                                                    name="catatan_bukti[<?= $qid ?>]"
                                                    value="<?= e($curNote) ?>"
                                                    placeholder=""
                                                >
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>

                    <div style="margin-top: 1.1rem; display: flex; gap: 0.65rem; align-items: center; flex-wrap: wrap;">
                        <button type="submit" name="mode_simpan" value="draf" class="btn-outline">Simpan Draf</button>
                        <button type="submit" name="mode_simpan" value="hitung" class="btn btn-primary">Hitung Kesiapan</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

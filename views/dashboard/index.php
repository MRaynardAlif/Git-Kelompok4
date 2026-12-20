<?php
// D:\Apps\XAMPP\xampp\htdocs\Git-Kelompok4\views\dashboard\index.php
//
declare(strict_types=1);

$title             = $title ?? 'Dashboard';
$active            = $active ?? 'dashboard';
$businessName      = $businessName ?? '[Nama Usaha]';
$materialSummary   = $materialSummary ?? ['total' => 0, 'halal' => 0, 'kedaluwarsa' => 0, 'belum' => 0];
$supplierSummary   = $supplierSummary ?? ['total_suppliers' => 0, 'total_linked_materials' => 0];
$percentage        = (float) ($percentage ?? 0.0);
$coverage          = $coverage ?? ['total' => 0, 'terjawab' => 0, 'terakhir_isi' => null];
$expiringCount     = (int) ($expiringCount ?? 0);
$expiringDays      = (int) ($expiringDays ?? 90);
$attentionItems    = $attentionItems ?? [];
$problemByCategory = $problemByCategory ?? [];
$chartPayload      = $chartPayload ?? [];

$needsReviewCount = (int) $materialSummary['kedaluwarsa'] + (int) $materialSummary['belum'];

$lastFilled = $coverage['terakhir_isi'] ?? null;
$lastFilledText = $lastFilled !== null
    ? 'Terakhir diisi ' . date('d M Y', strtotime((string) $lastFilled))
    : 'Belum pernah diisi';

function dashboard_tanggal(?string $raw): string
{
    if ($raw === null || $raw === '' || str_starts_with($raw, '0000')) {
        return '-';
    }
    return date('d M Y', strtotime($raw));
}

$jsonPayload = json_encode($chartPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
if ($jsonPayload === false) {
    $jsonPayload = '{}';
}
?>
<main class="main-content">
    <div class="dashboard-topbar" style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap; margin-bottom: 1.25rem;">
        <p class="subtitle">Ringkasan bahan baku yang perlu ditindaklanjuti dan kesiapan SJH.</p>
        <span class="badge-business" style="white-space: nowrap;"><?= e((string) $businessName) ?></span>
    </div>

    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(170px, 1fr)); gap: 1rem;">
        <div class="card">
            <p class="subtitle">Total Bahan Baku</p>
            <h2><?= e((string) $materialSummary['total']) ?></h2>
            <p class="subtitle"><a href="<?= e(url('/materials/create')) ?>">+ Tambah Bahan</a></p>
        </div>

        <div class="card">
            <p class="subtitle">Bersertifikat Halal</p>
            <h2><?= e((string) $materialSummary['halal']) ?></h2>
            <p class="subtitle">Sertifikat berlaku aktif</p>
        </div>

        <div class="card">
            <p class="subtitle">Perlu Ditinjau / Kedaluwarsa</p>
            <h2><?= e((string) $needsReviewCount) ?></h2>
            <div class="subtitle">
                <p>&bull; Kedaluwarsa: <strong><?= e((string) $materialSummary['kedaluwarsa']) ?></strong></p>
                <p>&bull; Belum Ada: <strong><?= e((string) $materialSummary['belum']) ?></strong></p>
            </div>
        </div>

        <div class="card">
            <p class="subtitle">Segera Kedaluwarsa</p>
            <h2><?= e((string) $expiringCount) ?></h2>
            <p class="subtitle">Berakhir dalam &le; <?= e((string) $expiringDays) ?> hari</p>
        </div>

        <div class="card">
            <p class="subtitle">Pemasok</p>
            <h2><?= e((string) $supplierSummary['total_suppliers']) ?></h2>
            <p class="subtitle">
                Memuat <strong><?= e((string) $supplierSummary['total_linked_materials']) ?></strong> bahan tercatat
            </p>
        </div>
    </div>

    <div class="card" aria-label="Kesiapan SJH" style="margin-top: 1.25rem;">
        <h3>Kesiapan SJH</h3>
        <h2><?= e((string) round($percentage)) ?>%</h2>
        <div
            role="progressbar"
            aria-valuenow="<?= e((string) $percentage) ?>"
            aria-valuemin="0"
            aria-valuemax="100"
            style="width: 100%; height: 8px; background: #e5e7eb; border-radius: 999px; overflow: hidden; margin-top: 0.5rem;"
        >
            <div id="sjh-readiness-bar" style="height: 100%; width: <?= e((string) max(0, min(100, $percentage))) ?>%; background: #166534;"></div>
        </div>
        <p class="subtitle" style="margin-top: 0.5rem;">
            <?= e((string) $coverage['terjawab']) ?>/<?= e((string) $coverage['total']) ?> pertanyaan terjawab<br>
            <?= e($lastFilledText) ?>
        </p>
    </div>

    <section class="card" aria-label="Bahan Baku yang Perlu Perhatian" style="margin-top: 1.25rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
            <h3>Bahan Baku yang Perlu Perhatian</h3>
            <div style="display: flex; gap: 0.75rem; align-items: center;">
                <a href="<?= e(url('/checklist')) ?>">Isi Checklist SJH</a>
                <a href="<?= e(url('/materials')) ?>">Lihat Semua Bahan</a>
            </div>
        </div>

        <?php if (!empty($problemByCategory)): ?>
            <p class="subtitle" style="margin-top: 0.5rem;">
                Bermasalah per kategori:
                <?php $i = 0; ?>
                <?php foreach ($problemByCategory as $kategori => $jumlah): ?>
                    <?= $i++ > 0 ? ' &bull; ' : '' ?>
                    <a href="<?= e(url('/materials?kategori=' . rawurlencode((string) $kategori))) ?>">
                        <?= e((string) $kategori) ?> (<?= e((string) $jumlah) ?>)
                    </a>
                <?php endforeach; ?>
            </p>
        <?php endif; ?>

        <div style="overflow-x: auto; margin-top: 0.75rem;">
            <table class="table" style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr>
                        <th style="text-align: left; padding: 0.65rem;">Bahan</th>
                        <th style="text-align: left; padding: 0.65rem;">Kategori</th>
                        <th style="text-align: left; padding: 0.65rem;">Pemasok</th>
                        <th style="text-align: left; padding: 0.65rem;">Masa Berlaku</th>
                        <th style="text-align: left; padding: 0.65rem;">Masalah</th>
                        <th style="text-align: right; padding: 0.65rem;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($attentionItems)): ?>
                        <tr>
                            <td colspan="6" style="padding: 0.75rem;">Tidak ada bahan baku yang memerlukan perhatian saat ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($attentionItems as $item): ?>
                            <?php
                            if (!is_array($item)) {
                                continue;
                            }
                            $idBahan     = (int) ($item['id_bahan'] ?? 0);
                            $statusHalal = (string) ($item['status_halal'] ?? 'Perlu ditinjau');
                            $masalah     = !empty($item['masalah']) ? (string) $item['masalah'] : $statusHalal;
                            ?>
                            <tr>
                                <td style="padding: 0.65rem;">
                                    <strong><?= e((string) ($item['nama_bahan'] ?? '-')) ?></strong>
                                </td>
                                <td style="padding: 0.65rem;">
                                    <?= e((string) ($item['kategori'] ?? '-')) ?>
                                </td>
                                <td style="padding: 0.65rem;">
                                    <?= e((string) ($item['nama_pemasok'] ?? '-')) ?>
                                </td>
                                <td style="padding: 0.65rem;">
                                    <?= e(dashboard_tanggal(isset($item['masa_berlaku']) ? (string) $item['masa_berlaku'] : null)) ?>
                                </td>
                                <td style="padding: 0.65rem;">
                                    <span class="<?= e(status_class($statusHalal)) ?>">
                                        <?= e($masalah) ?>
                                    </span>
                                </td>
                                <td style="padding: 0.65rem; text-align: right;">
                                    <a href="<?= e(url("/materials/{$idBahan}")) ?>" class="btn-outline">Tinjau</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php if (!empty($chartPayload['criteria'])): ?>
        <section class="card" aria-label="Skor per Kriteria SJH" style="margin-top: 1.25rem;">
            <div style="display: flex; justify-content: space-between; align-items: center; gap: 0.75rem; flex-wrap: wrap;">
                <h3>Skor per Kriteria SJH (%)</h3>
                <a href="<?= e(url('/reports')) ?>">Buka Laporan SJH</a>
            </div>
            <div id="criterion-score-bars" style="margin-top: 0.75rem;"></div>
        </section>
    <?php endif; ?>

    <script type="application/json" id="dashboard-data"><?= $jsonPayload ?></script>
</main>

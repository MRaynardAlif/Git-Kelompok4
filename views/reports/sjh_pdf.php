<?php
// D:\Apps\XAMPP\xampp\htdocs\Git-Kelompok4\views\reports\sjh\pdf.php
declare(strict_types=1);

$business         = $business ?? [];
$percentage       = $percentage ?? 0.0;
$criterionScores  = $criterionScores ?? [];
$recommendations  = $recommendations ?? [];
$includeMaterials = $includeMaterials ?? false;
$materials        = $materials ?? [];
$generatedAt      = $generatedAt ?? date('Y-m-d H:i:s');
$reportNumber     = $reportNumber ?? ($reportId ?? 'DRAFT');
$notes            = $notes ?? ($catatan ?? '');

$business         = is_array($business) ? $business : [];
$percentage       = is_numeric($percentage) ? max(0.0, min(100.0, (float) $percentage)) : 0.0;
$criterionScores  = is_array($criterionScores) ? $criterionScores : [];
$recommendations  = is_array($recommendations) ? $recommendations : [];
$includeMaterials = (bool) $includeMaterials;
$materials        = is_array($materials) ? $materials : [];
$generatedAt      = (string) $generatedAt;
$reportNumber     = (string) $reportNumber;
$notesText        = (string) $notes;

$namaUsaha   = (string) ($business['nama_usaha'] ?? ('Usaha #' . ($business['id_usaha'] ?? '')));
$namaPemilik = (string) ($business['nama_pemilik'] ?? $business['pemilik'] ?? '-');
$alamat      = (string) ($business['alamat'] ?? $business['alamat_usaha'] ?? '');
$kota        = (string) ($business['kota'] ?? '');
$telepon     = (string) ($business['telepon'] ?? $business['no_telepon'] ?? '');
$email       = (string) ($business['email'] ?? '-');

$statusRingkasan = $percentage >= 80.0
    ? 'Siap'
    : ($percentage > 0.0 ? 'Perlu Perbaikan' : 'Belum Siap');

$hasPageTwoContent = !empty($recommendations) || $includeMaterials || trim($notesText) !== '';

$pdfCssPath = __DIR__ . '/sjh_pdf.css';
$pdfCss     = is_file($pdfCssPath) ? (string) file_get_contents($pdfCssPath) : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Kesiapan SJH - <?= e($namaUsaha) ?></title>
    <style>
<?= $pdfCss ?>
    </style>
</head>
<body>
    <div class="pdf-footer">
        <table class="layout-table">
            <tr>
                <td>HalalChain &middot; Laporan SJH &middot; Hasil penilaian mandiri, bukan sertifikat halal</td>
                <td style="text-align: right;">Halaman <span class="page-num"></span> dari <span class="page-total"></span></td>
            </tr>
        </table>
    </div>

    <!-- Header Dokumen -->
    <table class="layout-table">
        <tr>
            <td style="width: 65%; vertical-align: middle;">
                <table>
                    <tr>
                        <td class="logo-box">Logo</td>
                        <td class="brand-name">HalalChain</td>
                    </tr>
                </table>
            </td>
            <td class="doc-meta">
                <div>No. Laporan: <?= e($reportNumber) ?></div>
                <div>Tanggal: <?= e($generatedAt) ?></div>
            </td>
        </tr>
    </table>

    <div class="doc-title">Laporan Kesiapan Sertifikasi Halal (SJH)</div>

    <!-- A. Identitas Usaha -->
    <div class="section-title">A. Identitas Usaha <span class="section-note">(opsional)</span></div>
    <table class="info-table">
        <thead>
            <tr>
                <th>Data</th>
                <th>Isi</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>Nama Usaha</td>
                <td><?= e($namaUsaha) ?></td>
            </tr>
            <tr>
                <td>Nama Pemilik</td>
                <td><?= e($namaPemilik) ?></td>
            </tr>
            <tr>
                <td>Email</td>
                <td><?= e($email) ?></td>
            </tr>
            <?php if ($alamat !== ''): ?>
                <tr>
                    <td>Alamat</td>
                    <td><?= e($alamat) ?></td>
                </tr>
            <?php endif; ?>
            <?php if ($kota !== ''): ?>
                <tr>
                    <td>Kota</td>
                    <td><?= e($kota) ?></td>
                </tr>
            <?php endif; ?>
            <?php if ($telepon !== ''): ?>
                <tr>
                    <td>Telepon</td>
                    <td><?= e($telepon) ?></td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- B. Ringkasan Kesiapan -->
    <div class="section-title">B. Ringkasan Kesiapan</div>
    <table class="layout-table">
        <tr>
            <td class="summary-pct"><?= e(str_pad(number_format($percentage, 0), 2, '0', STR_PAD_LEFT)) ?>%</td>
            <td style="vertical-align: middle;">
                <div class="bar-track">
                    <div class="bar-fill" style="width: <?= e((string) $percentage) ?>%;"></div>
                </div>
                <div class="summary-caption">
                    Status: <?= e($statusRingkasan) ?> &middot; berdasarkan 11 kriteria SJH
                </div>
            </td>
        </tr>
    </table>

    <!-- C. Skor per Kriteria -->
    <div class="section-title">C. Skor per Kriteria</div>
    <?php if (empty($criterionScores)): ?>
        <div class="muted">Belum ada data skor kriteria SJH.</div>
    <?php else: ?>
        <table class="crit-table">
            <tbody>
                <?php foreach ($criterionScores as $cs): ?>
                    <?php
                    if (!is_array($cs)) {
                        continue;
                    }
                    $kid        = (int) ($cs['id_kriteria'] ?? 0);
                    $namaKrit   = (string) ($cs['nama_kriteria'] ?? ('Kriteria ' . $kid));
                    $skorPersen = isset($cs['skor_persen']) && is_numeric($cs['skor_persen'])
                        ? max(0.0, min(100.0, (float) $cs['skor_persen']))
                        : 0.0;
                    $labelKrit  = ($kid > 0 ? $kid . '. ' : '') . $namaKrit;
                    ?>
                    <tr>
                        <td style="width: 34%;"><?= e($labelKrit) ?></td>
                        <td style="width: 56%;">
                            <div class="bar-track">
                                <div class="bar-fill" style="width: <?= e((string) $skorPersen) ?>%;"></div>
                            </div>
                        </td>
                        <td style="width: 10%; text-align: right;">
                            <?= e(str_pad(number_format($skorPersen, 0), 2, '0', STR_PAD_LEFT)) ?>%
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <!-- Halaman 2: Rekomendasi, Daftar Bahan Baku & Catatan -->
    <?php if ($hasPageTwoContent): ?>
        <div class="page-break"></div>

        <div class="section-title" style="margin-top: 0;">D. Rekomendasi Perbaikan <span class="section-note">(opsional)</span></div>
        <?php if (empty($recommendations)): ?>
            <div class="rec-card">Belum ada rekomendasi perbaikan.</div>
        <?php else: ?>
            <?php foreach ($recommendations as $rec): ?>
                <div class="rec-card"><?= e((string) $rec) ?></div>
            <?php endforeach; ?>
        <?php endif; ?>

        <?php if ($includeMaterials): ?>
            <div class="section-title">E. Daftar Bahan Baku <span class="section-note">(opsional)</span></div>
            <table class="mat-table">
                <thead>
                    <tr>
                        <th>Bahan</th>
                        <th>Kategori</th>
                        <th>Pemasok</th>
                        <th>No. Sertifikat</th>
                        <th>Berlaku s/d</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($materials)): ?>
                        <tr>
                            <td colspan="6">Belum ada data bahan baku terdaftar.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($materials as $mat): ?>
                            <?php
                            if (!is_array($mat)) {
                                continue;
                            }
                            ?>
                            <tr>
                                <td>
                                    <strong><?= e((string) ($mat['nama_bahan'] ?? '-')) ?></strong>
                                    <?php if (!empty($mat['asal_negara_produsen'])): ?>
                                        <div class="muted">Asal: <?= e((string) $mat['asal_negara_produsen']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= e((string) ($mat['kategori'] ?? '-')) ?></td>
                                <td><?= e((string) ($mat['nama_pemasok'] ?? '-')) ?></td>
                                <td><?= e((string) ($mat['no_sertifikat_halal'] ?: '-')) ?></td>
                                <td><?= e((string) ($mat['masa_berlaku'] ?: '-')) ?></td>
                                <td><?= e((string) ($mat['status_halal'] ?? 'Belum Ada Sertifikat')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        <?php endif; ?>

        <div class="section-title">Catatan</div>
        <div class="rec-card">
            <?= trim($notesText) !== ''
                ? nl2br(e($notesText))
                : 'Catatan tambahan / keterangan pembuat laporan' ?>
        </div>
    <?php endif; ?>
</body>
</html>

<?php
// D:\Apps\XAMPP\xampp\htdocs\Git-Kelompok4\views\reports\sjh\index.php
declare(strict_types=1);

$title           = $title ?? 'Laporan SJH';
$active          = $active ?? 'reports';
$business        = $business ?? [];
$readiness       = $readiness ?? [];
$criterionScores = $criterionScores ?? [];
$percentage      = $percentage ?? 0.0;
$materials       = $materials ?? [];
$recommendations = $recommendations ?? [];
$history         = $history ?? [];

$business        = is_array($business) ? $business : [];
$readiness       = is_array($readiness) ? $readiness : [];
$criterionScores = is_array($criterionScores) ? $criterionScores : [];
$materials       = is_array($materials) ? $materials : [];
$recommendations = is_array($recommendations) ? $recommendations : [];
$history         = is_array($history) ? $history : [];
$pctValue        = is_numeric($percentage) ? max(0.0, min(100.0, (float) $percentage)) : 0.0;

$businessName    = (string) ($business['nama_usaha'] ?? 'Nama Usaha');
$businessName    = $businessName !== '' ? $businessName : 'Nama Usaha';
$reportDateLabel = date('d M Y');
?>
<div class="reports-page">
    <div style="display: grid; grid-template-columns: minmax(270px, 340px) minmax(0, 1fr); gap: 1.25rem; align-items: start;">
        <!-- Kolom Kiri: Opsi Laporan -->
        <aside class="card" aria-label="Opsi Laporan">
            <h3>Opsi Laporan</h3>
            <p class="subtitle">Pilih bagian yang ingin disertakan pada dokumen PDF.</p>

            <form method="get" action="<?= e(url('/reports/sjh/pdf')) ?>" target="_blank" style="margin-top: 1rem;">
                <div>
                    <label for="hasil_checklist">Hasil Checklist</label>
                    <select id="hasil_checklist" name="hasil_checklist">
                        <option value="terbaru">Pilih... (Evaluasi Terbaru)</option>
                        <option value="semua">Semua Kriteria SJH</option>
                    </select>
                </div>

                <div style="margin-top: 0.9rem; display: flex; flex-direction: column; gap: 0.55rem;">
                    <label style="display: flex; align-items: center; gap: 0.45rem; font-weight: 400; cursor: pointer;">
                        <input type="checkbox" name="sertakan_identitas" value="1" checked>
                        <span>Identitas usaha</span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.45rem; font-weight: 400; cursor: pointer;">
                        <input type="checkbox" name="sertakan_skor" value="1" checked>
                        <span>Skor per kriteria</span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.45rem; font-weight: 400; cursor: pointer;">
                        <input type="checkbox" name="sertakan_rekomendasi" value="1" checked>
                        <span>Rekomendasi perbaikan</span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.45rem; font-weight: 400; cursor: pointer;">
                        <input type="checkbox" name="sertakan_daftar_bahan" value="1">
                        <span>Daftar bahan baku</span>
                    </label>

                    <label style="display: flex; align-items: center; gap: 0.45rem; font-weight: 400; cursor: pointer; margin-top: 0.25rem;">
                        <input type="checkbox" name="download" value="1">
                        <span>Langsung unduh file PDF</span>
                    </label>
                </div>

                <div style="margin-top: 1.15rem;">
                    <button type="submit" class="btn btn-primary" style="width: 100%;">Unduh PDF</button>
                </div>
            </form>
        </aside>

        <!-- Kolom Kanan: Pratinjau (A4) -->
        <section class="report-preview-shell" aria-label="Pratinjau Laporan">
            <div class="subtitle" style="text-align: center; margin-bottom: 0.65rem;">Pratinjau (A4)</div>

            <div class="a4-sheet">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 1rem;">
                    <div>
                        <h2 style="margin-bottom: 0.25rem;">Laporan Kesiapan SJH</h2>
                        <div class="subtitle">
                            <?= e($businessName) ?> &middot; <?= e($reportDateLabel) ?>
                        </div>
                        <div class="subtitle" style="margin-top: 0.2rem;">
                            Total Bahan Baku Terdaftar: <?= e((string) count($materials)) ?>
                        </div>
                    </div>

                    <div class="a4-logo-box">Logo</div>
                </div>

                <div class="a4-score-banner">
                    Skor total kesiapan: <?= e(str_pad(number_format($pctValue, 0), 2, '0', STR_PAD_LEFT)) ?>%
                </div>

                <div style="overflow-x: auto; margin-top: 1.15rem;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Kriteria</th>
                                <th>Skor</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($criterionScores)): ?>
                                <tr>
                                    <td>Nama kriteria</td>
                                    <td>00%</td>
                                    <td>&mdash;</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($criterionScores as $cs): ?>
                                    <?php
                                    if (!is_array($cs)) {
                                        continue;
                                    }
                                    $namaKrit = (string) ($cs['nama_kriteria'] ?? 'Nama kriteria');
                                    $skorKrit = isset($cs['skor_persen']) && is_numeric($cs['skor_persen'])
                                        ? (float) $cs['skor_persen']
                                        : 0.0;
                                    $statusKrit = $skorKrit >= 80.0
                                        ? 'Siap'
                                        : ($skorKrit > 0.0 ? 'Perlu Perbaikan' : '—');
                                    ?>
                                    <tr>
                                        <td><?= e($namaKrit) ?></td>
                                        <td><?= e(str_pad(number_format($skorKrit, 0), 2, '0', STR_PAD_LEFT)) ?>%</td>
                                        <td><?= e($statusKrit) ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="a4-rec-box">
                    <div style="font-weight: 600; margin-bottom: 0.45rem; color: #374151;">Rekomendasi perbaikan</div>
                    <?php if (empty($recommendations)): ?>
                        <div class="subtitle">Belum ada rekomendasi perbaikan.</div>
                    <?php else: ?>
                        <ul style="margin: 0; padding-left: 1.15rem; font-size: 0.85rem; color: #374151;">
                            <?php foreach (array_slice($recommendations, 0, 5) as $rec): ?>
                                <li style="margin-bottom: 0.25rem;"><?= e((string) $rec) ?></li>
                            <?php endforeach; ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        </section>
    </div>

    <!-- Riwayat Cetak Laporan -->
    <div class="card" style="margin-top: 1.25rem;">
        <h3>Riwayat Cetak Laporan (<code>laporan_sjh</code>)</h3>
        <div style="overflow-x: auto; margin-top: 0.75rem;">
            <table class="table">
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tanggal</th>
                        <th>Bagian Disertakan</th>
                        <th>File PDF</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($history)): ?>
                        <tr>
                            <td colspan="4">Belum ada riwayat laporan yang dicetak.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($history as $row): ?>
                            <?php
                            if (!is_array($row)) {
                                continue;
                            }
                            $parts = [];
                            if (!empty($row['sertakan_identitas'])) {
                                $parts[] = 'Identitas';
                            }
                            if (!empty($row['sertakan_skor'])) {
                                $parts[] = 'Skor';
                            }
                            if (!empty($row['sertakan_rekomendasi'])) {
                                $parts[] = 'Rekomendasi';
                            }
                            if (!empty($row['sertakan_daftar_bahan'])) {
                                $parts[] = 'Daftar Bahan';
                            }
                            ?>
                            <tr>
                                <td><?= e((string) ($row['id_laporan'] ?? '')) ?></td>
                                <td><?= e((string) ($row['tanggal_laporan'] ?? '-')) ?></td>
                                <td><?= e(!empty($parts) ? implode(', ', $parts) : '-') ?></td>
                                <td><?= e((string) ($row['file_pdf'] ?? '-')) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

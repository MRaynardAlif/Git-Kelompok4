<?php
// D:\Apps\XAMPP\xampp\htdocs\Git-Kelompok4\views\materials\show.php
declare(strict_types=1);

$title    = $title ?? 'Detail Bahan Baku';
$active   = $active ?? 'materials';
$material = $material ?? null;
$material = is_array($material) ? $material : [];
$lots      = $lots ?? [];
$suppliers = $suppliers ?? [];

$idBahan       = (int) ($material['id_bahan'] ?? 0);
$idPemasok     = (int) ($material['id_pemasok'] ?? 0);
$namaBahan     = (string) ($material['nama_bahan'] ?? 'Bahan Baku');
$kategori      = (string) ($material['kategori'] ?? '-');
$asalProdusen  = (string) ($material['asal_negara_produsen'] ?? '');
$catatan       = (string) ($material['catatan'] ?? '');
$statusHalal   = (string) ($material['status_halal'] ?? 'Belum Ada Sertifikat');
$noSertifikat = (string) ($material['no_sertifikat_halal'] ?? '');
$lembaga       = (string) ($material['lembaga_penerbit'] ?? '');
$masaBerlaku   = (string) ($material['masa_berlaku'] ?? '');
$namaPemasok   = (string) ($material['nama_pemasok'] ?? '-');
$kotaPemasok   = (string) ($material['kota_pemasok'] ?? '-');
$alamatPemasok = (string) ($material['alamat_pemasok'] ?? '-');
$telepon       = (string) ($material['telepon_pemasok'] ?? '-');
$email         = (string) ($material['email_pemasok'] ?? '-');
$statusSup     = (string) ($material['status_pemasok'] ?? 'aktif');
$catatanSup    = (string) ($material['catatan_sertifikasi_halal'] ?? '');

$fotoFile = (string) ($material['foto_bahan'] ?? '');
$certFile = (string) ($material['dokumen_sertifikat'] ?? '');
$fotoPath = $fotoFile !== '' ? upload_url('materials', $fotoFile) : '';
$certPath = $certFile !== '' ? upload_url('certificates', $certFile) : '';
?>
<div class="material-detail-page">
    <div>
        <div style="display: flex; justify-content: space-between; align-items: center; gap: 1rem; flex-wrap: wrap;">
            <div>
                <h2><?= e($namaBahan) ?></h2>
                <p class="subtitle">
                    Kategori: <strong><?= e($kategori !== '' ? $kategori : '-') ?></strong>
                    &bull; Status Halal:
                    <span class="<?= e(status_class($statusHalal)) ?>">
                        <strong><?= e($statusHalal) ?></strong>
                    </span>
                </p>
            </div>

            <div style="display: flex; gap: 0.5rem; align-items: center; flex-wrap: wrap;">
                <a href="<?= e(url("/materials/{$idBahan}/edit")) ?>" class="btn btn-primary">Edit</a>
                <a href="<?= e(url('/materials')) ?>" class="btn-outline">Kembali ke Daftar</a>
            </div>
        </div>

        <hr style="margin: 1.25rem 0; border: 0; border-top: 1px solid var(--border-color);">

        <!-- Traceability Panel -->
        <section aria-label="Panel Ketertelusuran Halal">
            <h3>Ketertelusuran Bahan &amp; Pemasok (Traceability)</h3>
            <p class="subtitle">Jejak asal bahan, pemasok terhubung, dan validitas sertifikasi halal.</p>

            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1rem; margin-top: 1rem;">
                <div class="card">
                    <h3>1. Identitas &amp; Asal Bahan</h3>
                    <p style="margin-top: 0.5rem;"><strong>Nama Bahan:</strong> <?= e($namaBahan) ?></p>
                    <p><strong>Kategori:</strong> <?= e($kategori !== '' ? $kategori : '-') ?></p>
                    <p><strong>Asal Negara / Produsen:</strong> <?= e($asalProdusen !== '' ? $asalProdusen : '-') ?></p>
                    <p><strong>Catatan:</strong> <?= e($catatan !== '' ? $catatan : '-') ?></p>
                    <?php if ($fotoPath !== ''): ?>
                        <div style="margin-top: 0.75rem;">
                            <img
                                src="<?= e($fotoPath) ?>"
                                alt="Foto <?= e($namaBahan) ?>"
                                style="max-width: 220px; height: auto; border-radius: var(--radius-sm); border: 1px solid var(--border-color);"
                            >
                        </div>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h3>2. Sertifikasi Halal</h3>
                    <p style="margin-top: 0.5rem;">
                        <strong>Status Validitas:</strong>
                        <span class="<?= e(status_class($statusHalal)) ?>"><?= e($statusHalal) ?></span>
                    </p>
                    <p><strong>No. Sertifikat Halal:</strong> <?= e($noSertifikat !== '' ? $noSertifikat : 'Belum ada') ?></p>
                    <p><strong>Lembaga Penerbit:</strong> <?= e($lembaga !== '' ? $lembaga : '-') ?></p>
                    <p><strong>Masa Berlaku:</strong> <?= e($masaBerlaku !== '' ? $masaBerlaku : '-') ?></p>
                    <?php if ($certPath !== ''): ?>
                        <p style="margin-top: 0.65rem;">
                            <a href="<?= e($certPath) ?>" target="_blank" rel="noopener" class="btn-outline">Lihat Dokumen Sertifikat</a>
                        </p>
                    <?php endif; ?>
                </div>

                <div class="card">
                    <h3>3. Pemasok Terhubung</h3>
                    <p style="margin-top: 0.5rem;">
                        <strong>Nama Pemasok:</strong>
                        <?php if ($idPemasok > 0): ?>
                            <a href="<?= e(url('/suppliers?selected=' . $idPemasok)) ?>"><?= e($namaPemasok !== '' ? $namaPemasok : '-') ?></a>
                        <?php else: ?>
                            <?= e($namaPemasok !== '' ? $namaPemasok : '-') ?>
                        <?php endif; ?>
                    </p>
                    <p><strong>Kota:</strong> <?= e($kotaPemasok !== '' ? $kotaPemasok : '-') ?></p>
                    <p><strong>Alamat:</strong> <?= e($alamatPemasok !== '' ? $alamatPemasok : '-') ?></p>
                    <p><strong>Telepon:</strong> <?= e($telepon !== '' ? $telepon : '-') ?></p>
                    <p><strong>Email:</strong> <?= e($email !== '' ? $email : '-') ?></p>
                    <p><strong>Status Pemasok:</strong> <?= e(ucfirst($statusSup !== '' ? $statusSup : 'aktif')) ?></p>
                    <p><strong>Catatan Halal Pemasok:</strong> <?= e($catatanSup !== '' ? $catatanSup : '-') ?></p>
                </div>
            </div>
        </section>

        <div style="display: grid; grid-template-columns: minmax(0, 2fr) minmax(270px, 1fr); gap: 1rem; align-items: start; margin-top: 1rem;">
            <div class="card">
                <h3>4. Riwayat Penerimaan per Lot</h3>
                <p class="subtitle">Setiap kiriman dari pemasok dicatat sebagai satu lot (tanggal, jumlah, nomor lot).</p>

                <div style="overflow-x: auto; margin-top: 1.25rem;">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>No. Lot</th>
                                <th>Pemasok</th>
                                <th>Tanggal</th>
                                <th>Jumlah</th>
                                <th>No. Surat Jalan</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($lots === []): ?>
                                <tr><td colspan="6">Belum ada lot penerimaan yang dicatat.</td></tr>
                            <?php else: ?>
                                <?php foreach ($lots as $lot): ?>
                                    <tr>
                                        <td><?= e((string) $lot['no_lot']) ?></td>
                                        <td>
                                            <a href="<?= e(url('/suppliers?selected=' . (int) $lot['id_pemasok'])) ?>">
                                                <?= e((string) $lot['nama_pemasok']) ?>
                                            </a>
                                        </td>
                                        <td><?= e((string) $lot['tanggal_penerimaan']) ?></td>
                                        <td><?= e(number_format((float) $lot['jumlah'], 2, ',', '.')) . ' ' . e((string) $lot['satuan']) ?></td>
                                        <td><?= e((string) ($lot['no_surat_jalan'] ?? '-')) ?></td>
                                        <td>
                                            <form method="post" action="<?= e(url('/lots/' . (int) $lot['id_lot'] . '/delete')) ?>"
                                                  onsubmit="return confirm('Hapus lot ini?');">
                                                <?= Csrf::field() ?>
                                                <button type="submit" class="btn-outline">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <aside class="card" aria-label="Catat Penerimaan Lot">
                <h3>Catat Penerimaan Baru</h3>
                <p class="subtitle">Isi data kiriman, lalu klik Simpan Lot.</p>

                <form method="post" action="<?= e(url("/materials/{$idBahan}/lots")) ?>" style="margin-top: 1rem;">
                    <?= Csrf::field() ?>

                    <div>
                        <label for="lot_pemasok">Pemasok *</label>
                        <select id="lot_pemasok" name="id_pemasok" required>
                            <?php foreach ($suppliers as $supplier): ?>
                                <option value="<?= (int) $supplier['id_pemasok'] ?>">
                                    <?= e((string) $supplier['nama_pemasok']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div style="margin-top: 0.75rem;">
                        <label for="no_lot">No. Lot *</label>
                        <input id="no_lot" type="text" name="no_lot" maxlength="60" required value="<?= old('no_lot') ?>">
                    </div>

                    <div style="margin-top: 0.75rem;">
                        <label for="tanggal_penerimaan">Tanggal Penerimaan *</label>
                        <input id="tanggal_penerimaan" type="date" name="tanggal_penerimaan" required value="<?= e(date('Y-m-d')) ?>">
                    </div>

                    <div style="margin-top: 0.75rem;">
                        <label for="jumlah">Jumlah *</label>
                        <input id="jumlah" type="number" name="jumlah" step="0.01" min="0.01" required value="<?= old('jumlah') ?>">
                    </div>

                    <div style="margin-top: 0.75rem;">
                        <label for="satuan">Satuan *</label>
                        <input id="satuan" type="text" name="satuan" maxlength="20" placeholder="kg, liter, sak" required value="<?= old('satuan') ?>">
                    </div>

                    <div style="margin-top: 0.75rem;">
                        <label for="no_surat_jalan">No. Surat Jalan (opsional)</label>
                        <input id="no_surat_jalan" type="text" name="no_surat_jalan" maxlength="80" value="<?= old('no_surat_jalan') ?>">
                    </div>

                    <div style="margin-top: 0.75rem;">
                        <label for="lot_catatan">Catatan (opsional)</label>
                        <textarea id="lot_catatan" name="catatan" rows="2"><?= old('catatan') ?></textarea>
                    </div>

                    <button type="submit" class="btn btn-primary" style="margin-top: 0.9rem;">Simpan Lot</button>
                </form>
            </aside>
        </div>
    </div>
</div>

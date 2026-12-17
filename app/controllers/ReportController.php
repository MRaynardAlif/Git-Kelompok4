<?php

declare(strict_types=1);

use Dompdf\Dompdf;
use Dompdf\Options;

class ReportController
{
    public function index(): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();

        $business        = $this->businessProfile($idUsaha);
        $readiness       = Checklist::readinessByBusiness($idUsaha);
        $criterionScores = Checklist::criterionScoresByBusiness($idUsaha);
        $percentage      = Checklist::extractPercentage($readiness, $criterionScores);
        $materials       = $this->materialsForBusiness($idUsaha);
        $answers         = $this->answersByBusiness($idUsaha);
        $recommendations = $this->buildRecommendations($criterionScores, $materials, $answers);
        $history         = Report::allByBusiness($idUsaha, 10);

        view('reports/index', [
            'title'           => 'Laporan SJH',
            'active'          => 'reports',
            'business'        => $business,
            'readiness'       => $readiness,
            'criterionScores' => $criterionScores,
            'percentage'      => $percentage,
            'materials'       => $materials,
            'recommendations' => $recommendations,
            'history'         => $history,
        ]);
    }

    public function sjhPdf(): void
    {
        Auth::requireLogin();
        $idUsaha = (int) Auth::id();

        $hasExplicitFlags = isset($_GET['sertakan_identitas'])
            || isset($_GET['sertakan_skor'])
            || isset($_GET['sertakan_rekomendasi'])
            || isset($_GET['sertakan_daftar_bahan'])
            || isset($_GET['include_materials']);

        if ($hasExplicitFlags) {
            $includeIdentity    = $this->flagFromGet('sertakan_identitas', false);
            $includeScores      = $this->flagFromGet('sertakan_skor', false);
            $includeRecs        = $this->flagFromGet('sertakan_rekomendasi', false);
            $includeMaterials   = $this->flagFromGet('sertakan_daftar_bahan', false)
                               || $this->flagFromGet('include_materials', false);
        } else {
            $includeIdentity    = true;
            $includeScores      = true;
            $includeRecs        = true;
            $includeMaterials   = false;
        }

        $download = $this->flagFromGet('download', false);

        $business        = $this->businessProfile($idUsaha);
        $readiness       = Checklist::readinessByBusiness($idUsaha);
        $criterionScores = Checklist::criterionScoresByBusiness($idUsaha);
        $percentage      = Checklist::extractPercentage($readiness, $criterionScores);
        $allMaterials    = $this->materialsForBusiness($idUsaha);
        $materials       = $includeMaterials ? $allMaterials : [];
        $answers         = $this->answersByBusiness($idUsaha);
        $recommendations = $this->buildRecommendations($criterionScores, $allMaterials, $answers);
        $generatedAt     = date('Y-m-d H:i:s');

        $viewFile = rtrim(
                    (string) (defined('VIEWS_PATH')
                        ? VIEWS_PATH
                        : (defined('BASE_PATH') ? BASE_PATH . '/views' : __DIR__ . '/../../views')),
                    '/\\'
                ) . '/reports/sjh_pdf.php';

                if (!is_file($viewFile)) {
                    throw new RuntimeException('View tidak ditemukan: reports/sjh_pdf');
                }

                ob_start();
                require $viewFile;
                $html = (string) ob_get_clean();

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'laporan-sjh-usaha-' . $idUsaha . '-' . date('Ymd_His') . '.pdf';
        $savedFileName = $this->savePdfCopy($filename, $dompdf->output());

        Report::create($idUsaha, [
            'tanggal_laporan'       => date('Y-m-d'),
            'sertakan_identitas'    => $includeIdentity,
            'sertakan_skor'         => $includeScores,
            'sertakan_rekomendasi'  => $includeRecs,
            'sertakan_daftar_bahan' => $includeMaterials,
            'rekomendasi_perbaikan' => implode("\n", $recommendations),
            'file_pdf'              => $savedFileName,
        ]);

        $dompdf->stream($filename, ['Attachment' => $download]);
        exit;
    }

    private function flagFromGet(string $key, bool $default): bool
    {
        if (!isset($_GET[$key])) {
            return $default;
        }

        return in_array(strtolower(trim((string) $_GET[$key])), ['1', 'true', 'yes', 'on'], true);
    }

    private function savePdfCopy(string $filename, string $pdfBinary): ?string
    {
        $baseDir = defined('STORAGE_PATH')
            ? rtrim((string) STORAGE_PATH, '/\\') . DIRECTORY_SEPARATOR . 'reports'
            : (defined('UPLOAD_PATH') ? rtrim((string) UPLOAD_PATH, '/\\') . DIRECTORY_SEPARATOR . 'reports' : null);

        if ($baseDir === null || $pdfBinary === '') {
            return null;
        }

        if (!is_dir($baseDir) && !mkdir($baseDir, 0775, true) && !is_dir($baseDir)) {
            return null;
        }

        $safeName = basename($filename);
        $fullPath = $baseDir . DIRECTORY_SEPARATOR . $safeName;

        if (file_put_contents($fullPath, $pdfBinary) === false) {
            return null;
        }

        return $safeName;
    }

    /**
     * @return array<string, mixed>
     */
    private function businessProfile(int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT *
             FROM usaha
             WHERE id_usaha = :id_usaha
             LIMIT 1'
        );
        $stmt->execute(['id_usaha' => $idUsaha]);
        $row = $stmt->fetch();

        if (is_array($row) && !empty($row)) {
            return $row;
        }

        $sessionUser = Auth::user() ?? [];

        return [
            'id_usaha'   => $idUsaha,
            'nama_usaha' => $sessionUser['nama_usaha'] ?? ('Usaha #' . $idUsaha),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function materialsForBusiness(int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT b.id_bahan, b.id_usaha, b.id_pemasok, b.nama_bahan, b.kategori,
                    b.asal_negara_produsen, b.no_sertifikat_halal, b.lembaga_penerbit,
                    b.masa_berlaku, b.foto_bahan, b.dokumen_sertifikat, b.catatan,
                    p.nama_pemasok, p.kota AS kota_pemasok,
                    COALESCE(v.status_halal,
                        CASE
                            WHEN b.no_sertifikat_halal IS NULL THEN \'Belum Ada Sertifikat\'
                            WHEN b.masa_berlaku < CURRENT_DATE THEN \'Kedaluwarsa\'
                            ELSE \'Halal\'
                        END
                    ) AS status_halal
             FROM bahan_baku b
             INNER JOIN pemasok p
                     ON p.id_pemasok = b.id_pemasok AND p.id_usaha = b.id_usaha
             LEFT JOIN v_status_bahan v
                    ON v.id_bahan = b.id_bahan
             WHERE b.id_usaha = :id_usaha
             ORDER BY b.nama_bahan ASC'
        );
        $stmt->execute(['id_usaha' => $idUsaha]);

        return $stmt->fetchAll();
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function answersByBusiness(int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT j.id_pertanyaan, j.jawaban, j.catatan_bukti, j.tanggal_isi,
                    p.id_kriteria, p.nomor_urut, p.teks_pertanyaan,
                    k.nama_kriteria
             FROM jawaban_sjh j
             INNER JOIN pertanyaan_sjh p
                     ON p.id_pertanyaan = j.id_pertanyaan
             INNER JOIN kriteria_sjh k
                     ON k.id_kriteria = p.id_kriteria
             WHERE j.id_usaha = :id_usaha
             ORDER BY k.id_kriteria ASC, p.nomor_urut ASC'
        );
        $stmt->execute(['id_usaha' => $idUsaha]);

        return $stmt->fetchAll();
    }

    /**
     * @param array<int, array<string, mixed>> $criterionScores
     * @param array<int, array<string, mixed>> $materials
     * @param array<int, array<string, mixed>> $answers
     * @return array<int, string>
     */
    private function buildRecommendations(array $criterionScores, array $materials, array $answers): array
    {
        $recs = [];

        foreach ($criterionScores as $cs) {
            $kid        = (int) ($cs['id_kriteria'] ?? 0);
            $namaKrit   = (string) ($cs['nama_kriteria'] ?? ('Kriteria ' . $kid));
            $skorPersen = isset($cs['skor_persen']) && is_numeric($cs['skor_persen'])
                ? (float) $cs['skor_persen']
                : 0.0;

            if ($skorPersen < 80.0) {
                $recs[] = sprintf(
                    'Tingkatkan pemenuhan pada %d. %s (skor saat ini %s%%) dengan melengkapi bukti dokumen/SOP terkait.',
                    $kid,
                    $namaKrit,
                    number_format($skorPersen, 0)
                );
            }
        }

        foreach ($answers as $ans) {
            $val = (string) ($ans['jawaban'] ?? '');
            if ($val === 'Tidak') {
                $kid    = (int) ($ans['id_kriteria'] ?? 0);
                $urut   = (int) ($ans['nomor_urut'] ?? 0);
                $cat    = trim((string) ($ans['catatan_bukti'] ?? ''));
                $suffix = $cat !== '' ? " (Catatan: {$cat})" : '';
                $recs[] = "Tindak lanjuti jawaban 'Tidak' pada pertanyaan {$kid}.{$urut}{$suffix}.";
            }
        }

        foreach ($materials as $mat) {
            $namaBahan   = (string) ($mat['nama_bahan'] ?? 'Bahan');
            $statusHalal = (string) ($mat['status_halal'] ?? 'Belum Ada Sertifikat');

            if ($statusHalal === 'Kedaluwarsa') {
                $recs[] = "Perbarui sertifikat halal bahan baku '{$namaBahan}' karena masa berlakunya telah kedaluwarsa.";
            } elseif ($statusHalal === 'Belum Ada Sertifikat') {
                $recs[] = "Lengkapi nomor dan dokumen sertifikat halal yang berlaku untuk bahan baku '{$namaBahan}'.";
            }
        }

        if (empty($recs)) {
            $recs[] = 'Seluruh kriteria utama dan status sertifikasi bahan baku telah memenuhi ketentuan; pertahankan audit internal dan pencatatan berkala.';
        }

        return array_values(array_unique($recs));
    }
}

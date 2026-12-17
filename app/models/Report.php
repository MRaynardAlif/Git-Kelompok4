<?php

declare(strict_types=1);

class Report
{
    /**
     * Simpan log/riwayat cetak laporan ke tabel laporan_sjh.
     *
     * @param array<string, mixed> $data
     */
    public static function create(int $idUsaha, array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO laporan_sjh (
                 id_usaha,
                 tanggal_laporan,
                 sertakan_identitas,
                 sertakan_skor,
                 sertakan_rekomendasi,
                 sertakan_daftar_bahan,
                 rekomendasi_perbaikan,
                 file_pdf
             ) VALUES (
                 :id_usaha,
                 :tanggal_laporan,
                 :sertakan_identitas,
                 :sertakan_skor,
                 :sertakan_rekomendasi,
                 :sertakan_daftar_bahan,
                 :rekomendasi_perbaikan,
                 :file_pdf
             )'
        );

        $stmt->execute([
            'id_usaha'              => $idUsaha,
            'tanggal_laporan'       => $data['tanggal_laporan'] ?? date('Y-m-d'),
            'sertakan_identitas'    => !empty($data['sertakan_identitas']) ? 1 : 0,
            'sertakan_skor'         => !empty($data['sertakan_skor']) ? 1 : 0,
            'sertakan_rekomendasi'  => !empty($data['sertakan_rekomendasi']) ? 1 : 0,
            'sertakan_daftar_bahan' => !empty($data['sertakan_daftar_bahan']) ? 1 : 0,
            'rekomendasi_perbaikan' => $data['rekomendasi_perbaikan'] ?? null,
            'file_pdf'              => $data['file_pdf'] ?? null,
        ]);

        return (int) db()->lastInsertId();
    }

    /**
     * Ambil riwayat laporan SJH milik usaha tertentu.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allByBusiness(int $idUsaha, int $limit = 10): array
    {
        $stmt = db()->prepare(
            'SELECT id_laporan,
                    id_usaha,
                    tanggal_laporan,
                    sertakan_identitas,
                    sertakan_skor,
                    sertakan_rekomendasi,
                    sertakan_daftar_bahan,
                    rekomendasi_perbaikan,
                    file_pdf
             FROM laporan_sjh
             WHERE id_usaha = :id_usaha
             ORDER BY id_laporan DESC
             LIMIT :limit'
        );
        $stmt->bindValue('id_usaha', $idUsaha, PDO::PARAM_INT);
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }
}

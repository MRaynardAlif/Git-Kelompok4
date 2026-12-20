<?php

declare(strict_types=1);

class Dashboard
{
    /**
     * Summarize raw material counts & halal status from v_status_bahan.
     *
     * @return array{total: int, halal: int, kedaluwarsa: int, belum_sertifikat: int}
     */

    public static function categoryStatusSummary(int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT t.kategori,
                    COUNT(*) AS total,
                    SUM(t.is_halal) AS halal,
                    SUM(t.is_kedaluwarsa) AS kedaluwarsa,
                    SUM(t.is_belum) AS belum_sertifikat
             FROM (
                 SELECT b.kategori,
                        (b.no_sertifikat_halal IS NOT NULL
                            AND TRIM(b.no_sertifikat_halal) <> ""
                            AND b.masa_berlaku >= CURRENT_DATE) AS is_halal,
                        (b.no_sertifikat_halal IS NOT NULL
                            AND TRIM(b.no_sertifikat_halal) <> ""
                            AND b.masa_berlaku < CURRENT_DATE) AS is_kedaluwarsa,
                        (b.no_sertifikat_halal IS NULL
                            OR TRIM(b.no_sertifikat_halal) = "") AS is_belum
                 FROM bahan_baku b
                 WHERE b.id_usaha = :id_usaha
             ) t
             GROUP BY t.kategori
             ORDER BY total DESC, t.kategori ASC'
        );
        $stmt->execute(['id_usaha' => $idUsaha]);

        return $stmt->fetchAll();
    }



    /**
     * Summarize suppliers and total linked materials using v_jumlah_bahan_pemasok.
     *
     * @return array{total_suppliers: int, total_linked_materials: int}
     */
    public static function supplierSummary(int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*) AS total_suppliers,
                    COALESCE(SUM(jml_bahan), 0) AS total_linked_materials
             FROM v_jumlah_bahan_pemasok
             WHERE id_usaha = :id_usaha'
        );
        $stmt->execute(['id_usaha' => $idUsaha]);
        $row = $stmt->fetch();

        return [
            'total_suppliers'        => (int) ($row['total_suppliers'] ?? 0),
            'total_linked_materials' => (int) ($row['total_linked_materials'] ?? 0),
        ];
    }

    /**
     * Fetch recent materials joined with supplier and v_status_bahan.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function recentMaterials(int $idUsaha, int $limit = 5): array
    {
        $stmt = db()->prepare(
            'SELECT b.id_bahan, b.nama_bahan, b.kategori, b.asal_negara_produsen,
                    b.no_sertifikat_halal, b.masa_berlaku,
                    p.nama_pemasok,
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
             ORDER BY b.id_bahan DESC
             LIMIT :limit'
        );
        $stmt->bindValue('id_usaha', $idUsaha, PDO::PARAM_INT);
        $stmt->bindValue('limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Fetch materials with halal certificates expiring within the next $days days.
     *
     * @return array<int, array<string, mixed>>
     */
    /**
     * Bahan bersertifikat yang masa berlakunya menyisakan <= $days hari.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function expiringSoon(int $idUsaha, int $days = 90): array
    {
        $stmt = db()->prepare(
            'SELECT b.id_bahan, b.nama_bahan, b.kategori,
                    b.no_sertifikat_halal, b.masa_berlaku,
                    p.nama_pemasok
             FROM bahan_baku b
             JOIN pemasok p
                   ON p.id_pemasok = b.id_pemasok AND p.id_usaha = b.id_usaha
             WHERE b.id_usaha = :id_usaha
               AND b.no_sertifikat_halal IS NOT NULL
               AND TRIM(b.no_sertifikat_halal) <> \'\'
               AND b.masa_berlaku >= CURRENT_DATE
               AND b.masa_berlaku <= DATE_ADD(CURRENT_DATE, INTERVAL :days DAY)
             ORDER BY b.masa_berlaku ASC'
        );
        $stmt->execute([
            'id_usaha' => $idUsaha,
            'days'     => $days,
        ]);

        return $stmt->fetchAll();
    }

    /**
     * Cakupan checklist: total pertanyaan, terjawab, dan tanggal isi terakhir.
     *
     * @return array{total: int, terjawab: int, terakhir_isi: ?string}
     */
    public static function checklistCoverage(int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT
                 (SELECT COUNT(*) FROM pertanyaan_sjh) AS total_pertanyaan,
                 (SELECT COUNT(*) FROM jawaban_sjh
                   WHERE id_usaha = :id_usaha1) AS terjawab,
                 (SELECT MAX(tanggal_isi) FROM jawaban_sjh
                   WHERE id_usaha = :id_usaha2) AS terakhir_isi'
        );
        $stmt->execute([
            'id_usaha1' => $idUsaha,
            'id_usaha2' => $idUsaha,
        ]);
        $row = $stmt->fetch() ?: [];

        return [
            'total'        => (int) ($row['total_pertanyaan'] ?? 0),
            'terjawab'     => (int) ($row['terjawab'] ?? 0),
            'terakhir_isi' => $row['terakhir_isi'] ?? null,
        ];
    }

}

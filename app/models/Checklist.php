<?php

declare(strict_types=1);

class Checklist
{
    /**
     * Load all criteria, their questions ordered by nomor_urut, and saved answers for id_usaha.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function formDataByBusiness(int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT k.id_kriteria,
                    k.nama_kriteria,
                    p.id_pertanyaan,
                    p.nomor_urut,
                    p.teks_pertanyaan,
                    j.id_jawaban,
                    j.jawaban,
                    j.catatan_bukti,
                    j.tanggal_isi
             FROM kriteria_sjh k
             LEFT JOIN pertanyaan_sjh p
                    ON p.id_kriteria = k.id_kriteria
             LEFT JOIN jawaban_sjh j
                    ON j.id_pertanyaan = p.id_pertanyaan AND j.id_usaha = :id_usaha
             ORDER BY k.id_kriteria ASC,
                      p.nomor_urut ASC,
                      p.id_pertanyaan ASC'
        );
        $stmt->execute(['id_usaha' => $idUsaha]);
        $rows = $stmt->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $kid = (int) $row['id_kriteria'];
            if (!isset($grouped[$kid])) {
                $grouped[$kid] = [
                    'id_kriteria'   => $kid,
                    'nama_kriteria' => $row['nama_kriteria'] ?? ('Kriteria ' . $kid),
                    'questions'     => [],
                ];
            }

            if (!empty($row['id_pertanyaan'])) {
                $grouped[$kid]['questions'][] = [
                    'id_pertanyaan'   => (int) $row['id_pertanyaan'],
                    'nomor_urut'      => (int) ($row['nomor_urut'] ?? 0),
                    'teks_pertanyaan' => $row['teks_pertanyaan'] ?? '',
                    'jawaban'         => $row['jawaban'] ?? '',
                    'catatan_bukti'   => $row['catatan_bukti'] ?? '',
                    'tanggal_isi'     => $row['tanggal_isi'] ?? '',
                ];
            }
        }

        return array_values($grouped);
    }

    /**
     * Save or update answers in jawaban_sjh for the given business.
     *
     * @param array<int, array{jawaban: string, catatan_bukti: ?string}> $answersByQuestion
     */
    public static function saveAnswers(int $idUsaha, array $answersByQuestion): void
    {
        $pdo = db();
        $pdo->beginTransaction();

        try {
            $stmt = $pdo->prepare(
                'INSERT INTO jawaban_sjh (id_usaha, id_pertanyaan, jawaban, catatan_bukti, tanggal_isi)
                 VALUES (:id_usaha, :id_pertanyaan, :jawaban, :catatan_bukti, CURRENT_DATE)
                 ON DUPLICATE KEY UPDATE
                     jawaban       = VALUES(jawaban),
                     catatan_bukti = VALUES(catatan_bukti),
                     tanggal_isi   = CURRENT_DATE'
            );

            foreach ($answersByQuestion as $idPertanyaan => $item) {
                $stmt->execute([
                    'id_usaha'      => $idUsaha,
                    'id_pertanyaan' => (int) $idPertanyaan,
                    'jawaban'       => $item['jawaban'],
                    'catatan_bukti' => $item['catatan_bukti'],
                ]);
            }

            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Fetch per-criterion scores from v_skor_kriteria.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function criterionScoresByBusiness(int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT v.id_usaha,
                    v.id_kriteria,
                    COALESCE(k.nama_kriteria, v.nama_kriteria) AS nama_kriteria,
                    v.skor_persen
             FROM v_skor_kriteria v
             LEFT JOIN kriteria_sjh k
                    ON k.id_kriteria = v.id_kriteria
             WHERE v.id_usaha = :id_usaha
             ORDER BY v.id_kriteria ASC'
        );
        $stmt->execute(['id_usaha' => $idUsaha]);

        return $stmt->fetchAll();
    }

    /**
     * Fetch overall SJH readiness summary from v_kesiapan_sjh.
     *
     * @return array<string, mixed>
     */
    public static function readinessByBusiness(int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT *
             FROM v_kesiapan_sjh
             WHERE id_usaha = :id_usaha
             LIMIT 1'
        );
        $stmt->execute(['id_usaha' => $idUsaha]);
        $row = $stmt->fetch();

        return is_array($row) ? $row : [];
    }

    /**
     * Normalize overall readiness percentage from v_kesiapan_sjh / v_skor_kriteria.
     */
    public static function extractPercentage(array $readiness, array $criterionScores = []): float
    {
        foreach ([
            'kesiapan_persen',
            'persentase_kesiapan',
            'persen_kesiapan',
            'persentase',
            'skor_kesiapan',
        ] as $key) {
            if (isset($readiness[$key]) && is_numeric($readiness[$key])) {
                return round((float) $readiness[$key], 2);
            }
        }

        if (!empty($criterionScores)) {
            $sum = 0.0;
            $cnt = 0;
            foreach ($criterionScores as $row) {
                if (isset($row['skor_persen']) && is_numeric($row['skor_persen'])) {
                    $sum += (float) $row['skor_persen'];
                    $cnt++;
                }
            }
            if ($cnt > 0) {
                return round($sum / $cnt, 2);
            }
        }

        return 0.0;
    }

    /**
     * Jumlah pertanyaan dan jawaban per kriteria untuk id_usaha.
     *
     * @return array<int, array{total: int, terjawab: int}> keyed by id_kriteria
     */
    public static function answeredCountByCriterion(int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT q.id_kriteria,
                    COUNT(*) AS total_pertanyaan,
                    COUNT(j.id_jawaban) AS terjawab
             FROM pertanyaan_sjh q
             LEFT JOIN jawaban_sjh j
                    ON j.id_pertanyaan = q.id_pertanyaan AND j.id_usaha = :id_usaha
             GROUP BY q.id_kriteria'
        );
        $stmt->execute(['id_usaha' => $idUsaha]);

        $map = [];
        foreach ($stmt->fetchAll() as $row) {
            $map[(int) $row['id_kriteria']] = [
                'total'    => (int) $row['total_pertanyaan'],
                'terjawab' => (int) $row['terjawab'],
            ];
        }

        return $map;
    }

}

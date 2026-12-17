<?php

declare(strict_types=1);

class Pertanyaan
{
    /**
     * Daftar kriteria untuk dropdown filter dan form.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function kriteria(): array
    {
        $stmt = db()->prepare(
            'SELECT id_kriteria, nama_kriteria
             FROM kriteria_sjh
             ORDER BY id_kriteria ASC'
        );
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Semua pertanyaan (opsional difilter per kriteria) + jumlah jawaban usaha.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function allByKriteria(?int $idKriteria = null): array
    {
        $sql = 'SELECT p.id_pertanyaan,
                       p.id_kriteria,
                       k.nama_kriteria,
                       p.nomor_urut,
                       p.teks_pertanyaan,
                       (SELECT COUNT(*)
                          FROM jawaban_sjh j
                         WHERE j.id_pertanyaan = p.id_pertanyaan) AS jumlah_jawaban
                FROM pertanyaan_sjh p
                JOIN kriteria_sjh k ON k.id_kriteria = p.id_kriteria';

        $params = [];
        if ($idKriteria !== null) {
            $sql .= ' WHERE p.id_kriteria = :id_kriteria';
            $params['id_kriteria'] = $idKriteria;
        }

        $sql .= ' ORDER BY p.id_kriteria ASC, p.nomor_urut ASC, p.id_pertanyaan ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function find(int $idPertanyaan): ?array
    {
        $stmt = db()->prepare(
            'SELECT id_pertanyaan, id_kriteria, nomor_urut, teks_pertanyaan
             FROM pertanyaan_sjh
             WHERE id_pertanyaan = :id_pertanyaan
             LIMIT 1'
        );
        $stmt->execute(['id_pertanyaan' => $idPertanyaan]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function create(int $idKriteria, int $nomorUrut, string $teks): int
    {
        $stmt = db()->prepare(
            'INSERT INTO pertanyaan_sjh (id_kriteria, nomor_urut, teks_pertanyaan)
             VALUES (:id_kriteria, :nomor_urut, :teks_pertanyaan)'
        );
        $stmt->execute([
            'id_kriteria'     => $idKriteria,
            'nomor_urut'      => $nomorUrut,
            'teks_pertanyaan' => $teks,
        ]);

        return (int) db()->lastInsertId();
    }

    public static function update(int $idPertanyaan, int $idKriteria, int $nomorUrut, string $teks): bool
    {
        $stmt = db()->prepare(
            'UPDATE pertanyaan_sjh
             SET id_kriteria     = :id_kriteria,
                 nomor_urut      = :nomor_urut,
                 teks_pertanyaan = :teks_pertanyaan
             WHERE id_pertanyaan = :id_pertanyaan'
        );
        $stmt->execute([
            'id_pertanyaan'   => $idPertanyaan,
            'id_kriteria'     => $idKriteria,
            'nomor_urut'      => $nomorUrut,
            'teks_pertanyaan' => $teks,
        ]);

        return $stmt->rowCount() > 0;
    }

    public static function jawabanCount(int $idPertanyaan): int
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*)
             FROM jawaban_sjh
             WHERE id_pertanyaan = :id_pertanyaan'
        );
        $stmt->execute(['id_pertanyaan' => $idPertanyaan]);

        return (int) $stmt->fetchColumn();
    }

    public static function delete(int $idPertanyaan): bool
    {
        $stmt = db()->prepare(
            'DELETE FROM pertanyaan_sjh
             WHERE id_pertanyaan = :id_pertanyaan'
        );
        $stmt->execute(['id_pertanyaan' => $idPertanyaan]);

        return $stmt->rowCount() > 0;
    }
}

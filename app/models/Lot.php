<?php

declare(strict_types=1);

class Lot
{
    /** Semua lot penerimaan untuk satu bahan baku, terbaru dulu. */
    public static function allForMaterial(int $idBahan, int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT l.id_lot, l.id_bahan, l.id_pemasok, l.no_lot,
                    l.tanggal_penerimaan, l.jumlah, l.satuan,
                    l.no_surat_jalan, l.catatan, l.dibuat_pada,
                    p.nama_pemasok
             FROM lot_penerimaan l
             INNER JOIN pemasok p
                     ON p.id_pemasok = l.id_pemasok AND p.id_usaha = l.id_usaha
             WHERE l.id_bahan = :id_bahan AND l.id_usaha = :id_usaha
             ORDER BY l.tanggal_penerimaan DESC, l.id_lot DESC'
        );
        $stmt->execute([
            'id_bahan' => $idBahan,
            'id_usaha' => $idUsaha,
        ]);

        return $stmt->fetchAll();
    }

    public static function findForBusiness(int $idLot, int $idUsaha): ?array
    {
        $stmt = db()->prepare(
            'SELECT l.*, p.nama_pemasok
             FROM lot_penerimaan l
             INNER JOIN pemasok p
                     ON p.id_pemasok = l.id_pemasok AND p.id_usaha = l.id_usaha
             WHERE l.id_lot = :id_lot AND l.id_usaha = :id_usaha
             LIMIT 1'
        );
        $stmt->execute([
            'id_lot'   => $idLot,
            'id_usaha' => $idUsaha,
        ]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function create(int $idUsaha, array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO lot_penerimaan (
                 id_usaha, id_bahan, id_pemasok, no_lot,
                 tanggal_penerimaan, jumlah, satuan, no_surat_jalan, catatan
             ) VALUES (
                 :id_usaha, :id_bahan, :id_pemasok, :no_lot,
                 :tanggal_penerimaan, :jumlah, :satuan, :no_surat_jalan, :catatan
             )'
        );
        $stmt->execute([
            'id_usaha'            => $idUsaha,
            'id_bahan'            => $data['id_bahan'],
            'id_pemasok'          => $data['id_pemasok'],
            'no_lot'              => $data['no_lot'],
            'tanggal_penerimaan'  => $data['tanggal_penerimaan'],
            'jumlah'              => $data['jumlah'],
            'satuan'              => $data['satuan'],
            'no_surat_jalan'      => $data['no_surat_jalan'],
            'catatan'             => $data['catatan'],
        ]);

        return (int) db()->lastInsertId();
    }

    public static function delete(int $idLot, int $idUsaha): bool
    {
        $stmt = db()->prepare(
            'DELETE FROM lot_penerimaan
             WHERE id_lot = :id_lot AND id_usaha = :id_usaha'
        );
        $stmt->execute([
            'id_lot'   => $idLot,
            'id_usaha' => $idUsaha,
        ]);

        return $stmt->rowCount() > 0;
    }

    /** Dipakai SupplierController untuk memblokir hapus pemasok. */
    public static function countForSupplier(int $idPemasok, int $idUsaha): int
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*)
             FROM lot_penerimaan
             WHERE id_pemasok = :id_pemasok AND id_usaha = :id_usaha'
        );
        $stmt->execute([
            'id_pemasok' => $idPemasok,
            'id_usaha'   => $idUsaha,
        ]);

        return (int) $stmt->fetchColumn();
    }
}

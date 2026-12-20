<?php

declare(strict_types=1);

class Supplier
{
    public static function allByBusiness(int $idUsaha, string $search = '', string $status = ''): array
    {
        $sql = 'SELECT p.id_pemasok, p.id_usaha, p.nama_pemasok, p.alamat, p.kota,
                       p.telepon, p.email, p.catatan_sertifikasi_halal, p.status,
                       COUNT(b.id_bahan) AS jumlah_bahan
                FROM pemasok p
                LEFT JOIN bahan_baku b
                       ON b.id_pemasok = p.id_pemasok AND b.id_usaha = p.id_usaha
                WHERE p.id_usaha = :id_usaha';

        $params = ['id_usaha' => $idUsaha];

        if ($search !== '') {
            $sql .= ' AND (p.nama_pemasok LIKE :q1 OR p.kota LIKE :q2 OR p.telepon LIKE :q3
                           OR p.email LIKE :q4 OR p.alamat LIKE :q5)';
            $like = '%' . $search . '%';
            $params['q1'] = $like;
            $params['q2'] = $like;
            $params['q3'] = $like;
            $params['q4'] = $like;
            $params['q5'] = $like;
        }

        if (in_array($status, ['aktif', 'nonaktif'], true)) {
            $sql .= ' AND p.status = :status';
            $params['status'] = $status;
        }

        $sql .= ' GROUP BY p.id_pemasok, p.id_usaha, p.nama_pemasok, p.alamat, p.kota,
                           p.telepon, p.email, p.catatan_sertifikasi_halal, p.status
                  ORDER BY p.nama_pemasok ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function findForBusiness(int $idPemasok, int $idUsaha): ?array
    {
        $stmt = db()->prepare(
            'SELECT id_pemasok, id_usaha, nama_pemasok, alamat, kota,
                    telepon, email, catatan_sertifikasi_halal, status
             FROM pemasok
             WHERE id_pemasok = :id_pemasok AND id_usaha = :id_usaha
             LIMIT 1'
        );
        $stmt->execute([
            'id_pemasok' => $idPemasok,
            'id_usaha'   => $idUsaha,
        ]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function create(int $idUsaha, array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO pemasok (
                 id_usaha, nama_pemasok, alamat, kota, telepon, email,
                 catatan_sertifikasi_halal, status
             ) VALUES (
                 :id_usaha, :nama_pemasok, :alamat, :kota, :telepon, :email,
                 :catatan_sertifikasi_halal, :status
             )'
        );
        $stmt->execute([
            'id_usaha'                  => $idUsaha,
            'nama_pemasok'              => $data['nama_pemasok'],
            'alamat'                    => $data['alamat'] !== '' ? $data['alamat'] : null,
            'kota'                      => $data['kota'] !== '' ? $data['kota'] : null,
            'telepon'                   => $data['telepon'] !== '' ? $data['telepon'] : null,
            'email'                     => $data['email'] !== '' ? $data['email'] : null,
            'catatan_sertifikasi_halal' => $data['catatan_sertifikasi_halal'] !== '' ? $data['catatan_sertifikasi_halal'] : null,
            'status'                    => $data['status'],
        ]);

        return (int) db()->lastInsertId();
    }

    public static function update(int $idPemasok, int $idUsaha, array $data): bool
    {
        $stmt = db()->prepare(
            'UPDATE pemasok
             SET nama_pemasok = :nama_pemasok,
                 alamat = :alamat,
                 kota = :kota,
                 telepon = :telepon,
                 email = :email,
                 catatan_sertifikasi_halal = :catatan_sertifikasi_halal,
                 status = :status
             WHERE id_pemasok = :id_pemasok AND id_usaha = :id_usaha'
        );

        $stmt->execute([
            'id_pemasok'                => $idPemasok,
            'id_usaha'                  => $idUsaha,
            'nama_pemasok'              => $data['nama_pemasok'],
            'alamat'                    => $data['alamat'] !== '' ? $data['alamat'] : null,
            'kota'                      => $data['kota'] !== '' ? $data['kota'] : null,
            'telepon'                   => $data['telepon'] !== '' ? $data['telepon'] : null,
            'email'                     => $data['email'] !== '' ? $data['email'] : null,
            'catatan_sertifikasi_halal' => $data['catatan_sertifikasi_halal'] !== '' ? $data['catatan_sertifikasi_halal'] : null,
            'status'                    => $data['status'],
        ]);

        return $stmt->rowCount() > 0;
    }

    public static function materialCount(int $idPemasok, int $idUsaha): int
    {
        $stmt = db()->prepare(
            'SELECT COUNT(*)
             FROM bahan_baku
             WHERE id_pemasok = :id_pemasok AND id_usaha = :id_usaha'
        );
        $stmt->execute([
            'id_pemasok' => $idPemasok,
            'id_usaha'   => $idUsaha,
        ]);

        return (int) $stmt->fetchColumn();
    }

    public static function linkedMaterials(int $idPemasok, int $idUsaha): array
    {
        $stmt = db()->prepare(
            'SELECT b.id_bahan,
                    b.nama_bahan,
                    COALESCE(
                        v.status_halal,
                        CASE
                            WHEN b.no_sertifikat_halal IS NULL OR TRIM(b.no_sertifikat_halal) = \'\' THEN \'Belum Ada Sertifikat\'
                            WHEN b.masa_berlaku IS NOT NULL AND b.masa_berlaku < CURRENT_DATE THEN \'Kedaluwarsa\'
                            ELSE \'Halal\'
                        END
                    ) AS status_halal
             FROM bahan_baku b
             LEFT JOIN v_status_bahan v
                    ON v.id_bahan = b.id_bahan
                   AND v.id_usaha = b.id_usaha
             WHERE b.id_pemasok = :id_pemasok
               AND b.id_usaha = :id_usaha
             ORDER BY b.nama_bahan ASC'
        );
        $stmt->execute([
            'id_pemasok' => $idPemasok,
            'id_usaha'   => $idUsaha,
        ]);

        return $stmt->fetchAll();
    }

    public static function delete(int $idPemasok, int $idUsaha): bool
    {
        $stmt = db()->prepare(
            'DELETE FROM pemasok
             WHERE id_pemasok = :id_pemasok AND id_usaha = :id_usaha'
        );

        $stmt->execute([
            'id_pemasok' => $idPemasok,
            'id_usaha'   => $idUsaha,
        ]);

        return $stmt->rowCount() > 0;
    }
}

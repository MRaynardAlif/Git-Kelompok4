<?php

declare(strict_types=1);

class Material
{
    public static function allByBusiness(
        int $idUsaha,
        string $search = '',
        string $category = '',
        string $status = ''
    ): array {
        $sql = 'SELECT b.id_bahan, b.id_usaha, b.id_pemasok, b.nama_bahan, b.kategori,
                       b.asal_negara_produsen, b.no_sertifikat_halal, b.lembaga_penerbit,
                       b.masa_berlaku, b.foto_bahan, b.dokumen_sertifikat, b.catatan,
                       p.nama_pemasok, p.kota AS kota_pemasok,
                       COALESCE(v.status_halal,
                           CASE
                               WHEN b.no_sertifikat_halal IS NULL OR TRIM(b.no_sertifikat_halal) = \'\' THEN \'Belum Ada Sertifikat\'
                               WHEN b.masa_berlaku IS NOT NULL AND b.masa_berlaku < CURRENT_DATE THEN \'Kedaluwarsa\'
                               ELSE \'Halal\'
                           END
                       ) AS status_halal
                FROM bahan_baku b
                INNER JOIN pemasok p
                        ON p.id_pemasok = b.id_pemasok AND p.id_usaha = b.id_usaha
                LEFT JOIN v_status_bahan v
                       ON v.id_bahan = b.id_bahan
                WHERE b.id_usaha = :id_usaha';

        $params = ['id_usaha' => $idUsaha];

        if ($search !== '') {
            $sql .= ' AND (b.nama_bahan LIKE :q OR b.no_sertifikat_halal LIKE :q OR b.lembaga_penerbit LIKE :q OR b.asal_negara_produsen LIKE :q OR p.nama_pemasok LIKE :q)';
            $params['q'] = '%' . $search . '%';
        }

        if ($category !== '') {
            $sql .= ' AND b.kategori = :kategori';
            $params['kategori'] = $category;
        }

        if (in_array($status, ['Halal', 'Kedaluwarsa', 'Belum Ada Sertifikat'], true)) {
            $sql .= ' AND COALESCE(v.status_halal,
                           CASE
                               WHEN b.no_sertifikat_halal IS NULL OR TRIM(b.no_sertifikat_halal) = \'\' THEN \'Belum Ada Sertifikat\'
                               WHEN b.masa_berlaku IS NOT NULL AND b.masa_berlaku < CURRENT_DATE THEN \'Kedaluwarsa\'
                               ELSE \'Halal\'
                           END
                       ) = :status_halal';
            $params['status_halal'] = $status;
        }

        $sql .= ' ORDER BY b.nama_bahan ASC';

        $stmt = db()->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll();
    }

    public static function findForBusiness(int $idBahan, int $idUsaha): ?array
    {
        $stmt = db()->prepare(
            'SELECT b.*,
                    p.nama_pemasok, p.kota AS kota_pemasok, p.alamat AS alamat_pemasok,
                    p.telepon AS telepon_pemasok, p.email AS email_pemasok,
                    p.catatan_sertifikasi_halal, p.status AS status_pemasok,
                    COALESCE(v.status_halal,
                        CASE
                            WHEN b.no_sertifikat_halal IS NULL OR TRIM(b.no_sertifikat_halal) = \'\' THEN \'Belum Ada Sertifikat\'
                            WHEN b.masa_berlaku IS NOT NULL AND b.masa_berlaku < CURRENT_DATE THEN \'Kedaluwarsa\'
                            ELSE \'Halal\'
                        END
                    ) AS status_halal
             FROM bahan_baku b
             INNER JOIN pemasok p
                     ON p.id_pemasok = b.id_pemasok AND p.id_usaha = b.id_usaha
             LEFT JOIN v_status_bahan v
                    ON v.id_bahan = b.id_bahan
             WHERE b.id_bahan = :id_bahan AND b.id_usaha = :id_usaha
             LIMIT 1'
        );
        $stmt->execute([
            'id_bahan' => $idBahan,
            'id_usaha' => $idUsaha,
        ]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function create(int $idUsaha, array $data): int
    {
        $stmt = db()->prepare(
            'INSERT INTO bahan_baku (
                 id_usaha, id_pemasok, nama_bahan, kategori, asal_negara_produsen,
                 no_sertifikat_halal, lembaga_penerbit, masa_berlaku,
                 foto_bahan, dokumen_sertifikat, catatan
             ) VALUES (
                 :id_usaha, :id_pemasok, :nama_bahan, :kategori, :asal_negara_produsen,
                 :no_sertifikat_halal, :lembaga_penerbit, :masa_berlaku,
                 :foto_bahan, :dokumen_sertifikat, :catatan
             )'
        );
        $stmt->execute([
            'id_usaha'             => $idUsaha,
            'id_pemasok'           => $data['id_pemasok'],
            'nama_bahan'           => $data['nama_bahan'],
            'kategori'             => $data['kategori'],
            'asal_negara_produsen' => $data['asal_negara_produsen'],
            'no_sertifikat_halal'  => $data['no_sertifikat_halal'],
            'lembaga_penerbit'     => $data['lembaga_penerbit'],
            'masa_berlaku'         => $data['masa_berlaku'],
            'foto_bahan'           => $data['foto_bahan'],
            'dokumen_sertifikat'   => $data['dokumen_sertifikat'],
            'catatan'              => $data['catatan'],
        ]);

        return (int) db()->lastInsertId();
    }

    public static function update(int $idBahan, int $idUsaha, array $data): bool
    {
        $stmt = db()->prepare(
            'UPDATE bahan_baku
             SET id_pemasok = :id_pemasok,
                 nama_bahan = :nama_bahan,
                 kategori = :kategori,
                 asal_negara_produsen = :asal_negara_produsen,
                 no_sertifikat_halal = :no_sertifikat_halal,
                 lembaga_penerbit = :lembaga_penerbit,
                 masa_berlaku = :masa_berlaku,
                 foto_bahan = :foto_bahan,
                 dokumen_sertifikat = :dokumen_sertifikat,
                 catatan = :catatan
             WHERE id_bahan = :id_bahan AND id_usaha = :id_usaha'
        );

        return $stmt->execute([
            'id_bahan'             => $idBahan,
            'id_usaha'             => $idUsaha,
            'id_pemasok'           => $data['id_pemasok'],
            'nama_bahan'           => $data['nama_bahan'],
            'kategori'             => $data['kategori'],
            'asal_negara_produsen' => $data['asal_negara_produsen'],
            'no_sertifikat_halal'  => $data['no_sertifikat_halal'],
            'lembaga_penerbit'     => $data['lembaga_penerbit'],
            'masa_berlaku'         => $data['masa_berlaku'],
            'foto_bahan'           => $data['foto_bahan'],
            'dokumen_sertifikat'   => $data['dokumen_sertifikat'],
            'catatan'              => $data['catatan'],
        ]);
    }

    public static function delete(int $idBahan, int $idUsaha): bool
    {
        $stmt = db()->prepare(
            'DELETE FROM bahan_baku
             WHERE id_bahan = :id_bahan AND id_usaha = :id_usaha'
        );

        return $stmt->execute([
            'id_bahan' => $idBahan,
            'id_usaha' => $idUsaha,
        ]);
    }
}

<?php

declare(strict_types=1);

class User
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = db()->prepare(
            'SELECT id_usaha, nama_usaha, nama_pemilik, email, kata_sandi
             FROM usaha
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => strtolower(trim($email))]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function findById(int $idUsaha): ?array
    {
        $stmt = db()->prepare(
            'SELECT id_usaha, nama_usaha, nama_pemilik, email
             FROM usaha
             WHERE id_usaha = :id_usaha
             LIMIT 1'
        );
        $stmt->execute(['id_usaha' => $idUsaha]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function create(string $namaUsaha, string $namaPemilik, string $email, string $plainPassword): array
    {
        $normalizedEmail = strtolower(trim($email));
        $hash = password_hash($plainPassword, PASSWORD_DEFAULT);

        $stmt = db()->prepare(
            'INSERT INTO usaha (nama_usaha, nama_pemilik, email, kata_sandi)
             VALUES (:nama_usaha, :nama_pemilik, :email, :kata_sandi)'
        );
        $stmt->execute([
            'nama_usaha'   => trim($namaUsaha),
            'nama_pemilik' => trim($namaPemilik),
            'email'        => $normalizedEmail,
            'kata_sandi'   => $hash,
        ]);

        return [
            'id_usaha'     => (int) db()->lastInsertId(),
            'nama_usaha'   => trim($namaUsaha),
            'nama_pemilik' => trim($namaPemilik),
            'email'        => $normalizedEmail,
        ];
    }
}

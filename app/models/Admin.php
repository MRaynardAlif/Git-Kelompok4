<?php

declare(strict_types=1);

class Admin
{
    public static function findByEmail(string $email): ?array
    {
        $stmt = db()->prepare(
            'SELECT id_admin, nama_admin, email, kata_sandi
             FROM admin
             WHERE email = :email
             LIMIT 1'
        );
        $stmt->execute(['email' => strtolower(trim($email))]);
        $row = $stmt->fetch();

        return $row ?: null;
    }

    public static function findById(int $idAdmin): ?array
    {
        $stmt = db()->prepare(
            'SELECT id_admin, nama_admin, email
             FROM admin
             WHERE id_admin = :id_admin
             LIMIT 1'
        );
        $stmt->execute(['id_admin' => $idAdmin]);
        $row = $stmt->fetch();

        return $row ?: null;
    }
}

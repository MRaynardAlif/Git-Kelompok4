<?php
function db(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $c = require __DIR__ . '/config.local.php';

        // PHP 8.4+ memakai Pdo\Mysql::ATTR_*, versi lama memakai PDO::MYSQL_ATTR_*
        $foundRows = defined('Pdo\Mysql::ATTR_FOUND_ROWS')
            ? constant('Pdo\Mysql::ATTR_FOUND_ROWS')
            : PDO::MYSQL_ATTR_FOUND_ROWS;

        try {
            $pdo = new PDO(
                "mysql:host={$c['db_host']};dbname={$c['db_name']};charset=utf8mb4",
                $c['db_user'],
                $c['db_pass'],
                [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES   => false,
                    $foundRows                   => true,
                ]
            );
        } catch (PDOException $e) {
            error_log('Koneksi database gagal: ' . $e->getMessage());
            http_response_code(500);
            exit('Terjadi kesalahan pada server.');
        }
    }
    return $pdo;
}

<?php
// app/config/config.php  (committed; no secrets here)

define('ROOT_PATH', dirname(__DIR__, 2));
define('APP_NAME', 'HalalChain');
define(
    'APP_DEBUG',
    (getenv('APP_DEBUG') ?: 'false') === 'true'
);
define('BASE_URL', '');
define('UPLOAD_PATH', ROOT_PATH . '/public/uploads');

date_default_timezone_set('Asia/Jakarta');

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
}

// 'Lainnya' = catch-all.
define('CATEGORIES', [
    'Daging & Unggas',
    'Ikan & Hasil Laut',
    'Susu & Olahan Susu',
    'Telur',
    'Tepung & Pati',
    'Gula & Pemanis',
    'Minyak & Lemak',
    'Bumbu & Rempah',
    'Sayur & Buah',
    'Bahan Tambahan Pangan',
    'Lainnya',
]);

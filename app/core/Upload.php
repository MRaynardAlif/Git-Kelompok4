<?php

declare(strict_types=1);

class Upload
{
    private const IMAGE_MIMES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
    ];

    private const CERT_MIMES = [
        'application/pdf' => 'pdf',
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
    ];

    /**
     * Upload a material photo into UPLOAD_PATH/materials.
     * Returns [filename, errorMessage].
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function image(string $fieldName, int $maxBytes = 3_145_728): array
    {
        return self::storeFile($fieldName, 'materials', self::IMAGE_MIMES, $maxBytes);
    }

    /**
     * Upload a halal certificate file (PDF/image) into UPLOAD_PATH/certificates.
     * Returns [filename, errorMessage].
     *
     * @return array{0: ?string, 1: ?string}
     */
    public static function certificate(string $fieldName, int $maxBytes = 5_242_880): array
    {
        return self::storeFile($fieldName, 'certificates', self::CERT_MIMES, $maxBytes);
    }

    public static function delete(string $subfolder, ?string $filename): void
    {
        if ($filename === null || $filename === '') {
            return;
        }

        $safeName = basename($filename);
        $target = rtrim(UPLOAD_PATH, '/\\') . DIRECTORY_SEPARATOR . trim($subfolder, '/\\') . DIRECTORY_SEPARATOR . $safeName;

        if (is_file($target)) {
            @unlink($target);
        }
    }

    /**
     * @param array<string, string> $allowedMimes
     * @return array{0: ?string, 1: ?string}
     */
    private static function storeFile(string $fieldName, string $subfolder, array $allowedMimes, int $maxBytes): array
    {
        if (!isset($_FILES[$fieldName]) || !is_array($_FILES[$fieldName])) {
            return [null, null];
        }

        $file = $_FILES[$fieldName];
        $err  = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);

        if ($err === UPLOAD_ERR_NO_FILE) {
            return [null, null];
        }

        if ($err !== UPLOAD_ERR_OK) {
            return [null, 'Gagal mengunggah berkas (kode error: ' . $err . ').'];
        }

        $size = (int) ($file['size'] ?? 0);
        if ($size <= 0 || $size > $maxBytes) {
            $mb = round($maxBytes / 1_048_576, 1);
            return [null, "Ukuran berkas melebihi batas maksimal {$mb} MB."];
        }

        $tmpPath = (string) ($file['tmp_name'] ?? '');
        if ($tmpPath === '' || !is_uploaded_file($tmpPath)) {
            return [null, 'Berkas unggahan tidak valid.'];
        }

        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = (string) $finfo->file($tmpPath);

        if (!isset($allowedMimes[$mime])) {
            return [null, 'Tipe berkas tidak diizinkan (' . $mime . ').'];
        }

        $ext = $allowedMimes[$mime];
        $dir = rtrim(UPLOAD_PATH, '/\\') . DIRECTORY_SEPARATOR . trim($subfolder, '/\\');

        if (!is_dir($dir) && !mkdir($dir, 0775, true) && !is_dir($dir)) {
            return [null, 'Gagal membuat direktori penyimpanan unggahan.'];
        }

        try {
            $randomHex = bin2hex(random_bytes(12));
        } catch (Throwable) {
            $randomHex = uniqid('', true);
        }

        $filename = $randomHex . '.' . $ext;
        $destPath = $dir . DIRECTORY_SEPARATOR . $filename;

        if (!move_uploaded_file($tmpPath, $destPath)) {
            return [null, 'Gagal memindahkan berkas ke folder tujuan.'];
        }

        return [$filename, null];
    }
}

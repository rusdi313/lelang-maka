<?php
declare(strict_types=1);

namespace App\Core;

class Uploader
{
    public static function saveImage(array $file, string $subDir = 'assets'): ?string
    {
        if (($file['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            return null;
        }

        $config = require __DIR__ . '/../../config/app.php';
        $maxSize = (int) $config['upload']['max_size'];
        $allowedMime = $config['upload']['allowed_mime'];

        if (($file['size'] ?? 0) <= 0 || ($file['size'] ?? 0) > $maxSize) {
            return null;
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!isset($allowedMime[$mime])) {
            return null;
        }

        $ext = $allowedMime[$mime];
        $safeSub = preg_replace('/[^a-z0-9_-]/i', '', $subDir) ?: 'assets';
        $targetDir = __DIR__ . '/../../uploads/' . $safeSub;
        if (!is_dir($targetDir)) {
            mkdir($targetDir, 0755, true);
        }

        $filename = date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
        $dest = $targetDir . '/' . $filename;
        if (!move_uploaded_file($file['tmp_name'], $dest)) {
            return null;
        }

        return 'uploads/' . $safeSub . '/' . $filename;
    }

    public static function saveMultipleImages(array $filesField, string $subDir = 'assets', int $maxCount = 10, array &$rejected = []): array
    {
        $saved = [];
        $rejected = [];
        if (!isset($filesField['name']) || !is_array($filesField['name'])) {
            return $saved;
        }

        $config = require __DIR__ . '/../../config/app.php';
        $maxSize = (int) $config['upload']['max_size'];
        $allowedMime = $config['upload']['allowed_mime'];

        $count = count($filesField['name']);
        for ($i = 0; $i < $count && count($saved) < $maxCount; $i++) {
            $name = (string) ($filesField['name'][$i] ?? '');
            $err = (int) ($filesField['error'][$i] ?? UPLOAD_ERR_NO_FILE);
            $size = (int) ($filesField['size'][$i] ?? 0);
            if ($err === UPLOAD_ERR_NO_FILE && $name === '') {
                continue;
            }
            if ($err === UPLOAD_ERR_INI_SIZE || $err === UPLOAD_ERR_FORM_SIZE || $size > $maxSize) {
                $rejected[] = ($name !== '' ? $name : 'Foto #' . ($i + 1)) . ' melebihi batas maksimal 3MB';
                continue;
            }
            $single = [
                'name' => $name,
                'type' => $filesField['type'][$i] ?? '',
                'tmp_name' => $filesField['tmp_name'][$i] ?? '',
                'error' => $err,
                'size' => $size,
            ];
            $path = self::saveImage($single, $subDir);
            if ($path !== null) {
                $saved[] = $path;
            } else {
                $finfo = is_file($single['tmp_name']) ? new \finfo(FILEINFO_MIME_TYPE) : null;
                $mime = $finfo ? $finfo->file($single['tmp_name']) : '';
                if (!isset($allowedMime[$mime])) {
                    $rejected[] = ($name !== '' ? $name : 'Foto #' . ($i + 1)) . ' format tidak valid (gunakan JPG/PNG/WebP)';
                } else {
                    $rejected[] = ($name !== '' ? $name : 'Foto #' . ($i + 1)) . ' gagal diunggah';
                }
            }
        }
        return $saved;
    }
}

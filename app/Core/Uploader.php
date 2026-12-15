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

    public static function saveMultipleImages(array $filesField, string $subDir = 'assets', int $maxCount = 5): array
    {
        $saved = [];
        if (!isset($filesField['name']) || !is_array($filesField['name'])) {
            return $saved;
        }

        $count = count($filesField['name']);
        for ($i = 0; $i < $count && count($saved) < $maxCount; $i++) {
            $single = [
                'name' => $filesField['name'][$i] ?? '',
                'type' => $filesField['type'][$i] ?? '',
                'tmp_name' => $filesField['tmp_name'][$i] ?? '',
                'error' => $filesField['error'][$i] ?? UPLOAD_ERR_NO_FILE,
                'size' => $filesField['size'][$i] ?? 0,
            ];
            $path = self::saveImage($single, $subDir);
            if ($path !== null) {
                $saved[] = $path;
            }
        }
        return $saved;
    }
}

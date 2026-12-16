<?php
declare(strict_types=1);

// Load variables from root .env file into a local map (works even when putenv() is disabled on cPanel)
$dotenv = [];
$envFile = dirname(__DIR__) . '/.env';
if (is_file($envFile) && is_readable($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) ?: [];
    foreach ($lines as $idx => $line) {
        if ($idx === 0 && str_starts_with($line, "\xEF\xBB\xBF")) {
            $line = substr($line, 3);
        }
        $trimmed = trim($line);
        if ($trimmed === '' || str_starts_with($trimmed, '#') || !str_contains($trimmed, '=')) {
            continue;
        }
        if (str_starts_with($trimmed, 'export ')) {
            $trimmed = trim(substr($trimmed, 7));
        }
        [$key, $val] = explode('=', $trimmed, 2);
        $key = trim($key);
        $val = trim($val);
        if ((str_starts_with($val, '"') && str_ends_with($val, '"')) || (str_starts_with($val, "'") && str_ends_with($val, "'"))) {
            $val = substr($val, 1, -1);
        }
        if ($key !== '') {
            $dotenv[$key] = $val;
            $_ENV[$key] = $val;
            if (function_exists('putenv')) {
                @putenv($key . '=' . $val);
            }
        }
    }
}

$env = static function (string $key, ?string $default = null) use ($dotenv): ?string {
    if (array_key_exists($key, $dotenv)) {
        return $dotenv[$key];
    }
    if (array_key_exists($key, $_ENV)) {
        return (string) $_ENV[$key];
    }
    $val = getenv($key);
    return $val !== false ? (string) $val : $default;
};

return [
    'app_name' => 'lelang.maka.id',
    'timezone' => 'Asia/Jakarta',
    'db' => [
        'host' => $env('DB_HOST', '127.0.0.1') ?: '127.0.0.1',
        'port' => $env('DB_PORT', '3306') ?: '3306',
        'name' => $env('DB_NAME', 'lelang_maka') ?: 'lelang_maka',
        'user' => $env('DB_USER', 'root') ?: 'root',
        'pass' => $env('DB_PASS', '') ?? '',
        'charset' => 'utf8mb4',
    ],
    'upload' => [
        'max_size' => 5 * 1024 * 1024, // 5 MB per image
        'max_asset_images' => 5,
        'allowed_mime' => [
            'image/jpeg' => 'jpg',
            'image/png'  => 'png',
            'image/webp' => 'webp',
        ],
    ],
    'admin_rate_limit' => [
        'max_attempts' => 5,
        'window_seconds' => 900, // 15 minutes
    ],
];

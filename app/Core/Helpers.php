<?php
declare(strict_types=1);

namespace App\Core;

class Helpers
{
    public static function e(?string $value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function baseUrl(string $path = ''): string
    {
        $baseDir = '';
        if (PHP_SAPI !== 'cli-server') {
            $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
            $baseDir = rtrim(dirname($scriptName), '/');
            if ($baseDir === '.' || $baseDir === '/') {
                $baseDir = '';
            }
        }
        $cleanPath = '/' . ltrim($path, '/');
        return $baseDir . ($path === '' ? '/' : $cleanPath);
    }

    public static function redirect(string $path): never
    {
        $target = str_starts_with($path, 'http') ? $path : self::baseUrl($path);
        header('Location: ' . $target);
        exit;
    }

    public static function jsonResponse(array $data, int $status = 200): never
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function csrfToken(): string
    {
        if (empty($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf_token'];
    }

    public static function verifyCsrf(?string $token): bool
    {
        $sessionToken = $_SESSION['_csrf_token'] ?? '';
        return $sessionToken !== '' && is_string($token) && hash_equals($sessionToken, $token);
    }

    public static function formatRupiah(float|int|string $amount): string
    {
        return 'Rp ' . number_format((float) $amount, 0, ',', '.');
    }

    public static function formatRupiahShort(float|int|string $amount): string
    {
        $val = (float) $amount;
        if ($val >= 1000000 && fmod($val, 1000000) === 0.0) {
            return 'Rp ' . (int) ($val / 1000000) . 'jt';
        }
        if ($val >= 1000 && fmod($val, 1000) === 0.0) {
            return 'Rp ' . (int) ($val / 1000) . 'rb';
        }
        return self::formatRupiah($val);
    }

    public static function formatDateWib(string $datetime): string
    {
        $months = [
            1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
            5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
            9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
        ];
        $ts = strtotime($datetime);
        if ($ts === false) {
            return $datetime;
        }
        $m = (int) date('n', $ts);
        return date('d', $ts) . ' ' . ($months[$m] ?? date('M', $ts)) . ' ' . date('Y, H:i', $ts) . ' WIB';
    }

    public static function initials(string $fullName): string
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];
        $initials = '';
        foreach (array_slice($parts, 0, 2) as $part) {
            $initials .= mb_strtoupper(mb_substr($part, 0, 1));
        }
        return $initials !== '' ? $initials : 'MK';
    }

    public static function flash(string $key, ?string $message = null): ?string
    {
        if ($message !== null) {
            $_SESSION['_flash'][$key] = $message;
            return null;
        }
        $val = $_SESSION['_flash'][$key] ?? null;
        unset($_SESSION['_flash'][$key]);
        return $val;
    }

    public static function resolveImageUrl(string $path): string
    {
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'data:')) {
            return $path;
        }
        return self::baseUrl($path);
    }

    public static function svgPlaceholder(string $label = 'MAKA Asset'): string
    {
        $safe = rawurlencode($label);
        return "data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='600' height='600' viewBox='0 0 600 600'%3E%3Crect width='600' height='600' fill='%23F6F1E0'/%3E%3Ccircle cx='300' cy='250' r='52' fill='%239E5B2B' opacity='0.18'/%3E%3Ctext x='300' y='350' text-anchor='middle' font-family='sans-serif' font-size='20' fill='%236E685F'%3E{$safe}%3C/text%3E%3C/svg%3E";
    }
}

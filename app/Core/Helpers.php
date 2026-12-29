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
        if (PHP_SAPI !== 'cli-server' && PHP_SAPI !== 'cli') {
            $scriptName = str_replace('\\', '/', $_SERVER['SCRIPT_NAME'] ?? '');
            $baseDir = rtrim(dirname($scriptName), '/');
            if ($baseDir === '.' || $baseDir === '/') {
                $baseDir = '';
            }
        }
        $cleanPath = '/' . ltrim($path, '/');
        return $baseDir . ($path === '' ? '/' : $cleanPath);
    }

    public static function absoluteUrl(string $path = ''): string
    {
        $cleanPath = '/' . ltrim($path, '/');
        $suffix = ($path === '' ? '/' : $cleanPath);

        $config = require __DIR__ . '/../../config/app.php';
        $appUrl = rtrim((string) ($config['app_url'] ?? ''), '/');
        if ($appUrl !== '') {
            return $appUrl . $suffix;
        }

        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        $hostOnly = strtolower((string) preg_replace('/:\d+$/', '', $host));
        $isLocal = ($hostOnly === '' || $hostOnly === 'localhost' || $hostOnly === '127.0.0.1' || $hostOnly === '[::1]');
        if (!$isLocal) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            $scheme = $isHttps ? 'https' : 'http';
            return $scheme . '://' . $host . self::baseUrl($path);
        }

        return 'https://lelang.maka.id' . $suffix;
    }

    public static function roleLabel(string $role): string
    {
        return match ($role) {
            'super_admin', 'admin' => 'Super Admin',
            'admin_aset' => 'Admin Aset Lelang',
            'admin_finance' => 'Admin Finance',
            default => 'User Lelang (Karyawan)',
        };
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

    public static function sanitizeRichHtml(?string $raw): string
    {
        $text = trim((string) $raw);
        if ($text === '') {
            return '';
        }

        // Convert plain text (legacy assets) cleanly into paragraphs/line-breaks
        if (!preg_match('/<\s*(p|br|b|strong|i|em|u|ul|ol|li|div)\b/i', $text)) {
            return nl2br(self::e($text));
        }

        $allowed = '<p><br><b><strong><i><em><u><ul><ol><li><div><span>';
        $clean = strip_tags($text, $allowed);

        // Strip all attributes except safe class="rich-checklist" on <ul>
        $clean = preg_replace_callback(
            '/<(\/?)([a-z0-9]+)(\s[^>]*)?>/i',
            static function (array $m): string {
                $closing = $m[1];
                $tag = strtolower($m[2]);
                $attrs = $m[3] ?? '';
                if ($closing === '/') {
                    return "</{$tag}>";
                }
                if ($tag === 'ul' && preg_match('/\bclass\s*=\s*(["\'])([^"\']*)\1/i', $attrs, $cm)) {
                    if (str_contains($cm[2], 'rich-checklist')) {
                        return '<ul class="rich-checklist">';
                    }
                }
                return $tag === 'br' ? '<br>' : "<{$tag}>";
            },
            $clean
        ) ?? $clean;

        return trim($clean);
    }

    public static function plainTextExcerpt(?string $raw): string
    {
        $str = (string) $raw;
        $str = preg_replace('/<\s*(br|\/p|\/div|\/li)\s*\/?>/i', ' ', $str) ?? $str;
        $str = strip_tags($str);
        $str = html_entity_decode($str, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $str = preg_replace('/\s+/', ' ', $str) ?? $str;
        return trim($str);
    }

    /**
     * Indonesian national holidays (YYYY-MM-DD) excluded from working-day calculations.
     */
    public static function indonesianHolidays(int $year): array
    {
        $fixed = [
            "{$year}-01-01", // Tahun Baru Masehi
            "{$year}-05-01", // Hari Buruh Internasional
            "{$year}-06-01", // Hari Lahir Pancasila
            "{$year}-08-17", // Hari Kemerdekaan RI
            "{$year}-12-25", // Hari Raya Natal
        ];

        $byYear = [
            2026 => [
                '2026-01-16', // Isra Mikraj
                '2026-02-17', // Tahun Baru Imlek 2577
                '2026-03-19', // Hari Suci Nyepi
                '2026-03-21', // Hari Raya Idul Fitri 1447 H (Hari 1)
                '2026-03-22', // Hari Raya Idul Fitri 1447 H (Hari 2)
                '2026-04-03', // Wafat Yesus Kristus
                '2026-04-05', // Kebangkitan Yesus Kristus (Paskah)
                '2026-05-14', // Kenaikan Yesus Kristus
                '2026-05-27', // Hari Raya Idul Adha 1447 H
                '2026-05-31', // Hari Raya Waisak 2570 BE
                '2026-06-16', // Tahun Baru Islam 1448 H
                '2026-08-25', // Maulid Nabi Muhammad SAW
            ],
            2027 => [
                '2027-01-05', // Isra Mikraj
                '2027-02-06', // Tahun Baru Imlek 2578
                '2027-03-09', // Hari Suci Nyepi
                '2027-03-10', // Hari Raya Idul Fitri 1448 H (Hari 1)
                '2027-03-11', // Hari Raya Idul Fitri 1448 H (Hari 2)
                '2027-03-26', // Wafat Yesus Kristus
                '2027-03-28', // Kebangkitan Yesus Kristus
                '2027-05-06', // Kenaikan Yesus Kristus
                '2027-05-17', // Hari Raya Idul Adha 1448 H
                '2027-05-20', // Hari Raya Waisak 2571 BE
                '2027-06-06', // Tahun Baru Islam 1449 H
                '2027-08-15', // Maulid Nabi Muhammad SAW
            ],
        ];

        return array_values(array_unique(array_merge($fixed, $byYear[$year] ?? [])));
    }

    public static function isWorkingDay(\DateTimeInterface $dt): bool
    {
        $dow = (int) $dt->format('N'); // 1 (Mon) .. 7 (Sun)
        if ($dow >= 6) {
            return false;
        }
        $year = (int) $dt->format('Y');
        $dateStr = $dt->format('Y-m-d');
        return !in_array($dateStr, self::indonesianHolidays($year), true);
    }

    public static function addWorkingDays(string $fromDatetime, int $workingDays): string
    {
        $dt = new \DateTimeImmutable($fromDatetime, new \DateTimeZone('Asia/Jakarta'));
        $remaining = max(0, $workingDays);
        while ($remaining > 0) {
            $dt = $dt->modify('+1 day');
            if (self::isWorkingDay($dt)) {
                $remaining--;
            }
        }
        return $dt->format('Y-m-d H:i:s');
    }

    public static function subWorkingDays(string $fromDatetime, int $workingDays): string
    {
        $dt = new \DateTimeImmutable($fromDatetime, new \DateTimeZone('Asia/Jakarta'));
        $remaining = max(0, $workingDays);
        while ($remaining > 0) {
            $dt = $dt->modify('-1 day');
            if (self::isWorkingDay($dt)) {
                $remaining--;
            }
        }
        return $dt->format('Y-m-d H:i:s');
    }
}

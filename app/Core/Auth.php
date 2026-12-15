<?php
declare(strict_types=1);

namespace App\Core;

class Auth
{
    public static function startSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
                || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function isAdmin(): bool
    {
        return ($_SESSION['user']['role'] ?? '') === 'admin';
    }

    public static function loginUser(array $userRow): void
    {
        session_regenerate_id(true);
        $_SESSION['user'] = [
            'id' => (int) $userRow['id'],
            'nip' => (string) $userRow['nip'],
            'full_name' => (string) $userRow['full_name'],
            'department' => (string) $userRow['department'],
            'email' => (string) ($userRow['email'] ?? ''),
            'phone' => (string) ($userRow['phone'] ?? ''),
            'role' => (string) $userRow['role'],
        ];
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(),
                '',
                time() - 42000,
                $params['path'],
                $params['domain'],
                $params['secure'],
                $params['httponly']
            );
        }
        session_destroy();
    }

    public static function requireAuth(bool $json = false): array
    {
        if (!self::check()) {
            if ($json) {
                Helpers::jsonResponse(['success' => false, 'message' => 'Sesi Anda telah berakhir. Silakan masuk kembali dengan NIP.'], 401);
            }
            Helpers::redirect('/login');
        }
        return $_SESSION['user'];
    }

    public static function requireAdmin(bool $json = false): array
    {
        if (!self::check() || !self::isAdmin()) {
            if ($json) {
                Helpers::jsonResponse(['success' => false, 'message' => 'Akses ditolak. Diperlukan hak akses Admin.'], 403);
            }
            Helpers::redirect('/admin/login');
        }
        return $_SESSION['user'];
    }

    public static function checkAdminRateLimit(string $ip): array
    {
        $config = require __DIR__ . '/../../config/app.php';
        $maxAttempts = (int) $config['admin_rate_limit']['max_attempts'];
        $window = (int) $config['admin_rate_limit']['window_seconds'];

        $file = self::rateLimitFile($ip);
        if (!file_exists($file)) {
            return ['blocked' => false, 'remaining' => $maxAttempts, 'retry_after' => 0];
        }

        $data = json_decode((string) file_get_contents($file), true) ?: [];
        $now = time();
        $attempts = array_values(array_filter($data['attempts'] ?? [], fn($ts) => ($now - (int) $ts) < $window));

        if (count($attempts) >= $maxAttempts) {
            $oldest = min($attempts);
            $retryAfter = max(1, $window - ($now - (int) $oldest));
            return ['blocked' => true, 'remaining' => 0, 'retry_after' => $retryAfter];
        }

        return ['blocked' => false, 'remaining' => $maxAttempts - count($attempts), 'retry_after' => 0];
    }

    public static function recordAdminFailedAttempt(string $ip): void
    {
        $config = require __DIR__ . '/../../config/app.php';
        $window = (int) $config['admin_rate_limit']['window_seconds'];

        $dir = __DIR__ . '/../../storage/rate_limits';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $file = self::rateLimitFile($ip);
        $now = time();
        $data = file_exists($file) ? (json_decode((string) file_get_contents($file), true) ?: []) : [];
        $attempts = array_values(array_filter($data['attempts'] ?? [], fn($ts) => ($now - (int) $ts) < $window));
        $attempts[] = $now;

        file_put_contents($file, json_encode(['attempts' => $attempts]), LOCK_EX);
    }

    public static function clearAdminRateLimit(string $ip): void
    {
        $file = self::rateLimitFile($ip);
        if (file_exists($file)) {
            @unlink($file);
        }
    }

    private static function rateLimitFile(string $ip): string
    {
        return __DIR__ . '/../../storage/rate_limits/' . hash('sha256', $ip) . '.json';
    }
}

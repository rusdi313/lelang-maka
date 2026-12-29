<?php
declare(strict_types=1);

namespace App\Core;

use App\Models\UserModel;

class Auth
{
    private static ?int $verifiedUserId = null;
    private static bool $verifiedThisRequest = false;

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
        if (!isset($_SESSION['user']['id'])) {
            return null;
        }
        $uid = (int) $_SESSION['user']['id'];
        if (!self::$verifiedThisRequest || self::$verifiedUserId !== $uid) {
            self::$verifiedThisRequest = true;
            self::$verifiedUserId = $uid;
            $fresh = UserModel::findById($uid);
            if (!$fresh) {
                unset($_SESSION['user']);
                self::$verifiedUserId = null;
                return null;
            }
            $_SESSION['user'] = [
                'id' => (int) $fresh['id'],
                'nip' => (string) $fresh['nip'],
                'full_name' => (string) $fresh['full_name'],
                'department' => (string) $fresh['department'],
                'email' => (string) ($fresh['email'] ?? ''),
                'phone' => (string) ($fresh['phone'] ?? ''),
                'role' => self::normalizedRole((string) $fresh['role']),
            ];
        }
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return self::user() !== null;
    }

    public static function normalizedRole(?string $role = null): string
    {
        $raw = $role ?? (string) (self::user()['role'] ?? 'user');
        return match ($raw) {
            'admin', 'super_admin' => 'super_admin',
            'admin_aset' => 'admin_aset',
            'admin_finance' => 'admin_finance',
            default => 'user',
        };
    }

    public static function isAdmin(): bool
    {
        return in_array(self::normalizedRole(), ['super_admin', 'admin_aset', 'admin_finance'], true);
    }

    public static function isSuperAdmin(): bool
    {
        return self::normalizedRole() === 'super_admin';
    }

    public static function isAssetAdmin(): bool
    {
        return in_array(self::normalizedRole(), ['super_admin', 'admin_aset'], true);
    }

    public static function isFinanceAdmin(): bool
    {
        return in_array(self::normalizedRole(), ['super_admin', 'admin_finance'], true);
    }

    public static function allowedAdminTabs(?string $role = null): array
    {
        return match (self::normalizedRole($role)) {
            'super_admin' => ['ringkasan', 'aset', 'monitoring', 'finance', 'finance_live', 'cms', 'karyawan', 'email_logs'],
            'admin_aset' => ['ringkasan', 'aset', 'monitoring', 'cms', 'karyawan', 'email_logs'],
            'admin_finance' => ['finance', 'finance_live', 'email_logs'],
            default => [],
        };
    }

    public static function defaultAdminTab(?string $role = null): string
    {
        return match (self::normalizedRole($role)) {
            'admin_finance' => 'finance',
            'admin_aset' => 'aset',
            'super_admin' => 'ringkasan',
            default => 'ringkasan',
        };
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
            'role' => self::normalizedRole((string) $userRow['role']),
        ];
        self::$verifiedThisRequest = true;
        self::$verifiedUserId = (int) $userRow['id'];
    }

    public static function logout(): void
    {
        self::$verifiedThisRequest = false;
        self::$verifiedUserId = null;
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

    public static function requireRole(array $roles, bool $json = false): array
    {
        $user = self::requireAdmin($json);
        $currentRole = self::normalizedRole((string) ($user['role'] ?? 'user'));
        if (!in_array($currentRole, $roles, true)) {
            if ($json) {
                Helpers::jsonResponse(['success' => false, 'message' => 'Akses ditolak untuk role Anda.'], 403);
            }
            Helpers::flash('admin_error', 'Anda tidak memiliki hak akses ke modul tersebut.');
            Helpers::redirect('/admin?tab=' . self::defaultAdminTab($currentRole));
        }
        return $user;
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

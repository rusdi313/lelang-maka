<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\SettingModel;
use App\Models\UserModel;

class AuthController
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            Helpers::redirect('/');
        }
        $settings = SettingModel::all();
        View::render('auth/login', [
            'settings' => $settings,
            'error' => Helpers::flash('error'),
            'oldNip' => Helpers::flash('old_nip') ?? '',
        ]);
    }

    public function handleLogin(): void
    {
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('error', 'Sesi formulir kedaluwarsa. Silakan coba lagi.');
            Helpers::redirect('/login');
        }

        $nip = trim((string) ($_POST['nip'] ?? ''));
        if ($nip === '') {
            Helpers::flash('error', 'Nomor Induk Pegawai (NIP) wajib diisi.');
            Helpers::redirect('/login');
        }

        $user = UserModel::findByNip($nip);
        if (!$user) {
            Helpers::flash('old_nip', $nip);
            Helpers::flash('error', 'NIP tidak ditemukan dalam database karyawan MAKA.');
            Helpers::redirect('/login');
        }

        Auth::loginUser($user);
        $_SESSION['show_rules_popup'] = true;
        Helpers::redirect('/');
    }

    public function logout(): void
    {
        $wasAdmin = Auth::isAdmin();
        Auth::logout();
        Helpers::redirect($wasAdmin ? '/admin/login' : '/login');
    }

    public function showAdminLogin(): void
    {
        if (Auth::check() && Auth::isAdmin()) {
            Helpers::redirect('/admin');
        }

        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $rate = Auth::checkAdminRateLimit($ip);
        $settings = SettingModel::all();

        View::render('auth/admin_login', [
            'settings' => $settings,
            'error' => Helpers::flash('admin_error'),
            'oldIdentifier' => Helpers::flash('old_admin_id') ?? '',
            'rateBlocked' => $rate['blocked'],
            'retryAfter' => $rate['retry_after'],
        ]);
    }

    public function handleAdminLogin(): void
    {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $rate = Auth::checkAdminRateLimit($ip);
        if ($rate['blocked']) {
            $mins = (int) ceil($rate['retry_after'] / 60);
            Helpers::flash('admin_error', "Terlalu banyak percobaan login gagal. Coba lagi dalam {$mins} menit.");
            Helpers::redirect('/admin/login');
        }

        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid. Silakan muat ulang halaman.');
            Helpers::redirect('/admin/login');
        }

        $identifier = trim((string) ($_POST['identifier'] ?? ''));
        $password = (string) ($_POST['password'] ?? '');

        if ($identifier === '' || $password === '') {
            Helpers::flash('old_admin_id', $identifier);
            Helpers::flash('admin_error', 'Username/Email dan Password wajib diisi.');
            Helpers::redirect('/admin/login');
        }

        $admin = UserModel::findAdminByIdentifier($identifier);
        $hash = $admin['pin_hash'] ?? '';

        if (!$admin || $hash === '' || !password_verify($password, $hash)) {
            Auth::recordAdminFailedAttempt($ip);
            $updatedRate = Auth::checkAdminRateLimit($ip);
            Helpers::flash('old_admin_id', $identifier);
            if ($updatedRate['blocked']) {
                Helpers::flash('admin_error', 'Batas 5 kali percobaan gagal tercapai. Akun dikunci sementara selama 15 menit.');
            } else {
                Helpers::flash('admin_error', "Kredensial Admin salah. Sisa percobaan: {$updatedRate['remaining']} kali.");
            }
            Helpers::redirect('/admin/login');
        }

        Auth::clearAdminRateLimit($ip);
        Auth::loginUser($admin);
        Helpers::redirect('/admin?tab=' . Auth::defaultAdminTab((string) $admin['role']));
    }
}

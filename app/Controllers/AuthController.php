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

        $settings = SettingModel::all();

        View::render('auth/admin_login', [
            'settings' => $settings,
            'error' => Helpers::flash('admin_error'),
            'oldIdentifier' => Helpers::flash('old_admin_id') ?? '',
            'rateBlocked' => false,
            'retryAfter' => 0,
        ]);
    }

    public function handleAdminLogin(): void
    {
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

        if ($admin && $hash === '') {
            Helpers::flash('old_admin_id', $identifier);
            Helpers::flash('admin_error', 'Akun Admin ini belum memiliki password. Minta Super Admin mengisi Password Admin lewat menu Edit Karyawan.');
            Helpers::redirect('/admin/login');
        }

        if (!$admin || !password_verify($password, $hash)) {
            Helpers::flash('old_admin_id', $identifier);
            Helpers::flash('admin_error', 'Kredensial Admin salah. Periksa kembali NIP/Email dan Password Anda.');
            Helpers::redirect('/admin/login');
        }

        Auth::loginUser($admin);
        Helpers::redirect('/admin?tab=' . Auth::defaultAdminTab((string) $admin['role']));
    }
}

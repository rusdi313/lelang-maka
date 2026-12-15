<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Exporter;
use App\Core\Helpers;
use App\Core\Uploader;
use App\Core\View;
use App\Models\AssetModel;
use App\Models\BiddingModel;
use App\Models\SettingModel;
use App\Models\UserModel;

class AdminController
{
    public function index(): void
    {
        $admin = Auth::requireAdmin();
        $tab = (string) ($_GET['tab'] ?? 'cms');
        if (!in_array($tab, ['ringkasan', 'aset', 'monitoring', 'cms', 'karyawan'], true)) {
            $tab = 'cms';
        }

        $filterAssetId = isset($_GET['asset_id']) ? (int) $_GET['asset_id'] : null;
        $userSearch = isset($_GET['user_q']) ? (string) $_GET['user_q'] : null;

        View::render('admin/index', [
            'admin' => $admin,
            'tab' => $tab,
            'settings' => SettingModel::all(),
            'metrics' => BiddingModel::summaryMetrics(),
            'assets' => AssetModel::allForAdmin(),
            'recentBids' => BiddingModel::recentAll($filterAssetId, 120),
            'filterAssetId' => $filterAssetId,
            'users' => UserModel::all($userSearch),
            'userSearch' => $userSearch ?? '',
            'success' => Helpers::flash('admin_success'),
            'error' => Helpers::flash('admin_error'),
        ]);
    }

    public function saveCms(): void
    {
        Auth::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=cms');
        }

        $settings = SettingModel::all();
        $heroImage = $settings['hero_image'];

        if (!empty($_FILES['hero_image']['name'])) {
            $uploaded = Uploader::saveImage($_FILES['hero_image'], 'cms');
            if ($uploaded !== null) {
                $heroImage = $uploaded;
            } else {
                Helpers::flash('admin_error', 'Format gambar Hero tidak valid (gunakan JPG/PNG/WebP maksimal 5MB).');
                Helpers::redirect('/admin?tab=cms');
            }
        } elseif (!empty($_POST['hero_image_url'])) {
            $heroImage = trim((string) $_POST['hero_image_url']);
        }

        $defaultIncrement = (int) preg_replace('/\D+/', '', (string) ($_POST['default_increment'] ?? '100000'));
        if ($defaultIncrement < 1000) {
            $defaultIncrement = 100000;
        }

        SettingModel::setMany([
            'hero_image' => $heroImage,
            'hero_title' => trim((string) ($_POST['hero_title'] ?? $settings['hero_title'])),
            'hero_eyebrow' => trim((string) ($_POST['hero_eyebrow'] ?? $settings['hero_eyebrow'])),
            'hero_announcement' => trim((string) ($_POST['hero_announcement'] ?? $settings['hero_announcement'])),
            'show_top_lelang' => !empty($_POST['show_top_lelang']) ? '1' : '0',
            'default_increment' => (string) $defaultIncrement,
        ]);

        Helpers::flash('admin_success', 'Pengaturan Visual CMS dan Aturan Global berhasil disimpan.');
        Helpers::redirect('/admin?tab=cms');
    }

    public function saveAsset(): void
    {
        Auth::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=aset');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $assetCode = trim((string) ($_POST['asset_code'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Elektronik'));
        $description = trim((string) ($_POST['description'] ?? ''));
        $openBid = (float) preg_replace('/\D+/', '', (string) ($_POST['open_bid'] ?? '0'));
        $bidIncrement = (float) preg_replace('/\D+/', '', (string) ($_POST['bid_increment'] ?? '100000'));
        $startTimeRaw = str_replace('T', ' ', trim((string) ($_POST['start_time'] ?? '')));
        $endTimeRaw = str_replace('T', ' ', trim((string) ($_POST['end_time'] ?? '')));
        $status = (string) ($_POST['status'] ?? 'active');

        if ($assetCode === '' || $title === '' || $description === '' || $openBid <= 0 || $bidIncrement <= 0 || $startTimeRaw === '' || $endTimeRaw === '') {
            Helpers::flash('admin_error', 'Lengkapi seluruh kolom aset lelang dengan benar.');
            Helpers::redirect('/admin?tab=aset');
        }

        $startTime = date('Y-m-d H:i:s', strtotime($startTimeRaw));
        $endTime = date('Y-m-d H:i:s', strtotime($endTimeRaw));
        if (strtotime($endTime) <= strtotime($startTime)) {
            Helpers::flash('admin_error', 'Waktu tutup lelang harus lebih lambat dari waktu buka.');
            Helpers::redirect('/admin?tab=aset');
        }

        // Preserve retained existing images (max 5 total)
        $existingImages = $_POST['existing_images'] ?? [];
        if (!is_array($existingImages)) {
            $existingImages = [];
        }
        $images = array_values(array_filter(array_map('strval', $existingImages), fn($p) => trim($p) !== ''));

        if (!empty($_FILES['photos']['name'][0])) {
            $remainingSlots = max(0, 5 - count($images));
            if ($remainingSlots > 0) {
                $uploaded = Uploader::saveMultipleImages($_FILES['photos'], 'assets', $remainingSlots);
                $images = array_merge($images, $uploaded);
            }
        }

        $images = array_slice($images, 0, 5);
        if (empty($images)) {
            $images = [Helpers::svgPlaceholder($title)];
        }

        $payload = [
            'asset_code' => $assetCode,
            'title' => $title,
            'category' => $category,
            'description' => $description,
            'images' => $images,
            'open_bid' => $openBid,
            'bid_increment' => $bidIncrement,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'status' => $status,
        ];

        try {
            if ($id > 0) {
                AssetModel::update($id, $payload);
                Helpers::flash('admin_success', "Aset \"{$title}\" berhasil diperbarui.");
            } else {
                AssetModel::create($payload);
                Helpers::flash('admin_success', "Aset baru \"{$title}\" berhasil ditambahkan.");
            }
        } catch (\PDOException $e) {
            Helpers::flash('admin_error', 'Kode aset sudah digunakan atau data tidak valid.');
        }

        Helpers::redirect('/admin?tab=aset');
    }

    public function deleteAsset(): void
    {
        Auth::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=aset');
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            AssetModel::delete($id);
            Helpers::flash('admin_success', 'Aset lelang berhasil dihapus.');
        }
        Helpers::redirect('/admin?tab=aset');
    }

    public function closeAsset(): void
    {
        Auth::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=aset');
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            AssetModel::closeAuction($id);
            Helpers::flash('admin_success', 'Lelang aset berhasil ditutup secara manual.');
        }
        $returnTab = in_array($_POST['return_tab'] ?? '', ['aset', 'monitoring', 'ringkasan', 'cms'], true)
            ? $_POST['return_tab']
            : 'aset';
        Helpers::redirect('/admin?tab=' . $returnTab);
    }

    public function voidBid(): void
    {
        Auth::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=monitoring');
        }
        $bidId = (int) ($_POST['bid_id'] ?? 0);
        if ($bidId > 0) {
            $res = BiddingModel::voidBid($bidId);
            Helpers::flash($res['success'] ? 'admin_success' : 'admin_error', $res['message']);
        }
        Helpers::redirect('/admin?tab=monitoring');
    }

    public function saveUser(): void
    {
        Auth::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $nip = trim((string) ($_POST['nip'] ?? ''));
        $fullName = trim((string) ($_POST['full_name'] ?? ''));
        $department = trim((string) ($_POST['department'] ?? ''));
        $email = trim((string) ($_POST['email'] ?? ''));
        $phone = trim((string) ($_POST['phone'] ?? ''));
        $role = ((string) ($_POST['role'] ?? 'user')) === 'admin' ? 'admin' : 'user';
        $password = (string) ($_POST['password'] ?? '');

        if ($nip === '' || $fullName === '' || $department === '') {
            Helpers::flash('admin_error', 'NIP, Nama Lengkap, dan Divisi wajib diisi.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        if ($id === 0 && $role === 'admin' && $password === '') {
            Helpers::flash('admin_error', 'Password wajib diisi untuk akun Admin baru.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        try {
            $data = [
                'nip' => $nip,
                'full_name' => $fullName,
                'department' => $department,
                'email' => $email,
                'phone' => $phone,
                'role' => $role,
                'password' => $password,
            ];
            if ($id > 0) {
                UserModel::update($id, $data);
                Helpers::flash('admin_success', "Data karyawan \"{$fullName}\" berhasil diperbarui.");
            } else {
                UserModel::create($data);
                Helpers::flash('admin_success', "Karyawan \"{$fullName}\" berhasil ditambahkan.");
            }
        } catch (\PDOException $e) {
            Helpers::flash('admin_error', 'NIP sudah terdaftar pada karyawan lain.');
        }

        Helpers::redirect('/admin?tab=karyawan');
    }

    public function deleteUser(): void
    {
        $admin = Auth::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        $id = (int) ($_POST['id'] ?? 0);
        if ($id === (int) $admin['id']) {
            Helpers::flash('admin_error', 'Anda tidak dapat menghapus akun admin yang sedang digunakan.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        if ($id > 0) {
            UserModel::delete($id);
            Helpers::flash('admin_success', 'Data karyawan berhasil dihapus.');
        }
        Helpers::redirect('/admin?tab=karyawan');
    }

    public function importUsersCsv(): void
    {
        Auth::requireAdmin();
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        if (empty($_FILES['csv_file']['tmp_name']) || ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Helpers::flash('admin_error', 'Pilih file CSV karyawan terlebih dahulu.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        $handle = fopen($_FILES['csv_file']['tmp_name'], 'rb');
        if (!$handle) {
            Helpers::flash('admin_error', 'Gagal membaca file CSV.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        $rows = [];
        $header = null;
        while (($cols = fgetcsv($handle)) !== false) {
            if ($header === null) {
                // Strip UTF-8 BOM if present
                if (isset($cols[0])) {
                    $cols[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $cols[0]);
                }
                $normalized = array_map(fn($c) => strtolower(trim((string) $c)), $cols);
                if (in_array('nip', $normalized, true)) {
                    $header = $normalized;
                    continue;
                }
                // Assume fixed order: nip, full_name, department, email, phone
                $header = ['nip', 'full_name', 'department', 'email', 'phone'];
            }
            $assoc = [];
            foreach ($header as $idx => $key) {
                $assoc[$key] = $cols[$idx] ?? '';
            }
            $rows[] = $assoc;
        }
        fclose($handle);

        $result = UserModel::upsertFromCsv($rows);
        Helpers::flash(
            'admin_success',
            "Import CSV selesai: {$result['imported']} data karyawan diproses, {$result['skipped']} baris dilewati."
        );
        Helpers::redirect('/admin?tab=karyawan');
    }

    public function exportReport(): void
    {
        Auth::requireAdmin();
        $format = strtolower((string) ($_GET['format'] ?? 'xlsx'));
        $assets = AssetModel::allForAdmin();

        $headers = [
            'Kode Aset',
            'Nama Barang',
            'Kategori',
            'Status Lelang',
            'Open Bid (Rp)',
            'Harga Tertinggi (Rp)',
            'Total Penawaran',
            'Penawar Unik',
            'NIP Pemenang / Top Bidder',
            'Nama Pemenang / Top Bidder',
            'Divisi',
            'Email',
            'WhatsApp',
            'Waktu Buka',
            'Waktu Tutup',
        ];

        $rows = [];
        foreach ($assets as $a) {
            $statusLabel = match ($a['phase']) {
                'ongoing' => 'Sedang Berlangsung',
                'upcoming' => 'Akan Datang',
                'draft' => 'Draft',
                default => 'Selesai',
            };
            $rows[] = [
                $a['asset_code'],
                $a['title'],
                $a['category'],
                $statusLabel,
                (int) round((float) $a['open_bid']),
                (int) round((float) $a['current_bid']),
                (int) $a['total_bids'],
                (int) $a['unique_bidders'],
                $a['top_bidder_nip'] ?: '-',
                $a['top_bidder_name'] ?: 'Belum ada penawar',
                $a['top_bidder_dept'] ?: '-',
                $a['top_bidder_email'] ?: '-',
                $a['top_bidder_phone'] ?: '-',
                $a['start_time'],
                $a['end_time'],
            ];
        }

        $dateSuffix = date('Ymd_His');
        if ($format === 'csv') {
            Exporter::sendCsv("laporan_lelang_maka_{$dateSuffix}.csv", $headers, $rows);
        } else {
            Exporter::sendXlsx("laporan_lelang_maka_{$dateSuffix}.xlsx", $headers, $rows, 'Laporan Pemenang Lelang');
        }
    }
}

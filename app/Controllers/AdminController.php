<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Exporter;
use App\Core\Helpers;
use App\Core\Mailer;
use App\Core\Uploader;
use App\Core\View;
use App\Models\AssetModel;
use App\Models\BiddingModel;
use App\Models\CompanyModel;
use App\Models\NotificationModel;
use App\Models\PaymentModel;
use App\Models\SettingModel;
use App\Models\UserModel;

class AdminController
{
    public function index(): void
    {
        $admin = Auth::requireAdmin();
        $role = Auth::normalizedRole((string) ($admin['role'] ?? 'user'));
        $allowedTabs = Auth::allowedAdminTabs($role);
        $requestedTab = (string) ($_GET['tab'] ?? '');
        $tab = in_array($requestedTab, $allowedTabs, true)
            ? $requestedTab
            : Auth::defaultAdminTab($role);

        $filterAssetId = isset($_GET['asset_id']) ? (int) $_GET['asset_id'] : null;
        $userSearch = isset($_GET['user_q']) ? (string) $_GET['user_q'] : null;
        $emailType = (string) ($_GET['email_type'] ?? '');
        if (!in_array($emailType, ['', 'winner_invoice', 'loser_notice', 'ga_payment_alert'], true)) {
            $emailType = '';
        }

        View::render('admin/index', [
            'admin' => $admin,
            'adminRole' => $role,
            'allowedTabs' => $allowedTabs,
            'tab' => $tab,
            'settings' => SettingModel::all(),
            'metrics' => BiddingModel::summaryMetrics(),
            'assets' => AssetModel::allForAdmin(),
            'companies' => CompanyModel::all(),
            'payments' => PaymentModel::allWithDetails(),
            'assetBidders' => BiddingModel::biddersGroupedByAsset(),
            'emailLogs' => BiddingModel::recentEmailLogs(80, $emailType),
            'emailTypeFilter' => $emailType,
            'adminNotifications' => NotificationModel::forUser((int) $admin['id'], 15),
            'adminUnreadNotifs' => NotificationModel::unreadCount((int) $admin['id']),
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
        Auth::requireRole(['super_admin', 'admin_aset']);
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
                Helpers::flash('admin_error', 'Format gambar Hero tidak valid (gunakan JPG/PNG/WebP maksimal 3MB).');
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
        Auth::requireRole(['super_admin', 'admin_aset']);
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=aset');
        }

        $id = (int) ($_POST['id'] ?? 0);
        $companyId = (int) ($_POST['company_id'] ?? 0);
        $assetCode = trim((string) ($_POST['asset_code'] ?? ''));
        $title = trim((string) ($_POST['title'] ?? ''));
        $category = trim((string) ($_POST['category'] ?? 'Elektronik'));
        $description = Helpers::sanitizeRichHtml((string) ($_POST['description'] ?? ''));
        $specifications = Helpers::sanitizeRichHtml((string) ($_POST['specifications'] ?? ''));
        $openBid = (float) preg_replace('/\D+/', '', (string) ($_POST['open_bid'] ?? '0'));
        $bidIncrement = (float) preg_replace('/\D+/', '', (string) ($_POST['bid_increment'] ?? '100000'));
        $startTimeRaw = str_replace('T', ' ', trim((string) ($_POST['start_time'] ?? '')));
        $endTimeRaw = str_replace('T', ' ', trim((string) ($_POST['end_time'] ?? '')));
        $status = (string) ($_POST['status'] ?? 'active');

        if ($companyId <= 0 || !CompanyModel::find($companyId)) {
            Helpers::flash('admin_error', 'Pilih Company pemilik aset terlebih dahulu.');
            Helpers::redirect('/admin?tab=aset');
        }

        if ($assetCode === '' || $title === '' || Helpers::plainTextExcerpt($description) === '' || $openBid <= 0 || $bidIncrement <= 0 || $startTimeRaw === '' || $endTimeRaw === '') {
            Helpers::flash('admin_error', 'Lengkapi seluruh kolom aset lelang dengan benar.');
            Helpers::redirect('/admin?tab=aset');
        }

        $startTime = date('Y-m-d H:i:s', strtotime($startTimeRaw));
        $endTime = date('Y-m-d H:i:s', strtotime($endTimeRaw));
        if (strtotime($endTime) <= strtotime($startTime)) {
            Helpers::flash('admin_error', 'Waktu tutup lelang harus lebih lambat dari waktu buka.');
            Helpers::redirect('/admin?tab=aset');
        }

        // Preserve retained existing images (max 10 total, max 3MB per photo)
        $existingImages = $_POST['existing_images'] ?? [];
        if (!is_array($existingImages)) {
            $existingImages = [];
        }
        $images = array_values(array_filter(array_map('strval', $existingImages), fn($p) => trim($p) !== ''));

        $rejectedPhotos = [];
        if (!empty($_FILES['photos']['name'][0])) {
            $remainingSlots = max(0, 10 - count($images));
            if ($remainingSlots > 0) {
                $uploaded = Uploader::saveMultipleImages($_FILES['photos'], 'assets', $remainingSlots, $rejectedPhotos);
                $images = array_merge($images, $uploaded);
            }
        }

        if (!empty($rejectedPhotos)) {
            Helpers::flash('admin_error', 'Sebagian foto ditolak: ' . implode(', ', $rejectedPhotos) . '.');
        }

        $images = array_slice($images, 0, 10);
        if (empty($images)) {
            $images = [Helpers::svgPlaceholder($title)];
        }

        $payload = [
            'company_id' => $companyId,
            'asset_code' => $assetCode,
            'title' => $title,
            'category' => $category,
            'description' => $description,
            'specifications' => $specifications,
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
        Auth::requireRole(['super_admin', 'admin_aset']);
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
        Auth::requireRole(['super_admin', 'admin_aset']);
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=aset');
        }
        $id = (int) ($_POST['id'] ?? 0);
        if ($id > 0) {
            AssetModel::closeAuction($id);
            Helpers::flash('admin_success', 'Lelang aset ditutup dan email notifikasi otomatis dikirimkan ke pemenang & peserta.');
        }
        $returnTab = in_array($_POST['return_tab'] ?? '', ['aset', 'monitoring', 'ringkasan', 'cms', 'finance'], true)
            ? $_POST['return_tab']
            : 'aset';
        Helpers::redirect('/admin?tab=' . $returnTab);
    }

    public function voidBid(): void
    {
        Auth::requireRole(['super_admin', 'admin_aset']);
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
        $actor = Auth::requireRole(['super_admin', 'admin_aset']);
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
        $rawRole = (string) ($_POST['role'] ?? 'user');
        $role = in_array($rawRole, ['user', 'super_admin', 'admin_aset', 'admin_finance'], true) ? $rawRole : 'user';
        $password = (string) ($_POST['password'] ?? '');

        if ($role === 'super_admin' && Auth::normalizedRole((string) $actor['role']) !== 'super_admin') {
            Helpers::flash('admin_error', 'Hanya Super Admin yang dapat membuat atau mengubah akun Super Admin.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        if ($nip === '' || $fullName === '' || $department === '') {
            Helpers::flash('admin_error', 'NIP, Nama Lengkap, dan Divisi wajib diisi.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        if ($role !== 'user' && $password === '') {
            if ($id === 0) {
                Helpers::flash('admin_error', 'Password wajib diisi untuk akun Admin baru.');
                Helpers::redirect('/admin?tab=karyawan');
            }
            $existingUser = UserModel::findById($id);
            if (!$existingUser || empty($existingUser['pin_hash'])) {
                Helpers::flash('admin_error', "Password Admin wajib diisi untuk akun \"{$fullName}\" karena sebelumnya belum memiliki password login Admin.");
                Helpers::redirect('/admin?tab=karyawan');
            }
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
        $admin = Auth::requireRole(['super_admin', 'admin_aset']);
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
        $actor = Auth::requireRole(['super_admin', 'admin_aset']);
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        if (empty($_FILES['csv_file']['tmp_name']) || ($_FILES['csv_file']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
            Helpers::flash('admin_error', 'Pilih file CSV karyawan terlebih dahulu.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        $rawContent = @file_get_contents($_FILES['csv_file']['tmp_name']);
        if ($rawContent === false || trim($rawContent) === '') {
            Helpers::flash('admin_error', 'File CSV kosong atau tidak dapat dibaca.');
            Helpers::redirect('/admin?tab=karyawan');
        }

        // Strip UTF-8 BOM and normalize line endings
        $rawContent = preg_replace('/^\xEF\xBB\xBF/', '', $rawContent) ?? $rawContent;
        $lines = preg_split("/\r\n|\n|\r/", $rawContent) ?: [];

        // Skip Excel "sep=;" / "sep=," directive line if present
        while (!empty($lines) && trim($lines[0]) === '') {
            array_shift($lines);
        }
        $delimiter = ',';
        if (!empty($lines) && preg_match('/^sep\s*=\s*(.)$/i', trim($lines[0]), $sepMatch)) {
            $delimiter = $sepMatch[1];
            array_shift($lines);
        } else {
            foreach ($lines as $sampleLine) {
                $sampleLine = trim($sampleLine);
                if ($sampleLine === '') {
                    continue;
                }
                $counts = [
                    ',' => substr_count($sampleLine, ','),
                    ';' => substr_count($sampleLine, ';'),
                    "\t" => substr_count($sampleLine, "\t"),
                ];
                arsort($counts);
                $topDelim = array_key_first($counts);
                if ($topDelim !== null && $counts[$topDelim] > 0) {
                    $delimiter = $topDelim;
                }
                break;
            }
        }

        $aliasMap = [
            'nip' => 'nip',
            'nik' => 'nip',
            'id_karyawan' => 'nip',
            'employee_id' => 'nip',
            'no_pegawai' => 'nip',
            'full_name' => 'full_name',
            'nama_lengkap' => 'full_name',
            'nama_karyawan' => 'full_name',
            'nama' => 'full_name',
            'name' => 'full_name',
            'department' => 'department',
            'departemen' => 'department',
            'divisi' => 'department',
            'division' => 'department',
            'dept' => 'department',
            'bagian' => 'department',
            'unit' => 'department',
            'email' => 'email',
            'e_mail' => 'email',
            'email_internal' => 'email',
            'mail' => 'email',
            'phone' => 'phone',
            'no_hp' => 'phone',
            'hp' => 'phone',
            'whatsapp' => 'phone',
            'no_wa' => 'phone',
            'telepon' => 'phone',
            'no_telp' => 'phone',
            'role' => 'role',
            'peran' => 'role',
        ];

        $rows = [];
        $header = null;
        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $cols = str_getcsv($line, $delimiter);
            if ($header === null) {
                $mapped = [];
                $hasHeaderKeyword = false;
                foreach ($cols as $idx => $col) {
                    $norm = strtolower(trim((string) $col));
                    $normKey = preg_replace('/[^a-z0-9]+/', '_', $norm) ?? $norm;
                    $normKey = trim($normKey, '_');
                    if (isset($aliasMap[$normKey])) {
                        $mapped[$idx] = $aliasMap[$normKey];
                        $hasHeaderKeyword = true;
                    } else {
                        $mapped[$idx] = $normKey !== '' ? $normKey : ('col_' . $idx);
                    }
                }
                if ($hasHeaderKeyword && in_array('nip', $mapped, true)) {
                    $header = $mapped;
                    continue;
                }
                $header = ['nip', 'full_name', 'department', 'email', 'phone', 'role'];
            }
            $assoc = [];
            foreach ($header as $idx => $key) {
                $assoc[$key] = $cols[$idx] ?? '';
            }
            $rows[] = $assoc;
        }

        $result = UserModel::syncFromCsv($rows, (int) $actor['id']);
        if ($result['added'] === 0 && $result['kept'] === 0) {
            Helpers::flash(
                'admin_error',
                "Import CSV gagal: 0 data diproses ({$result['skipped']} baris dilewati). Data lama tidak diubah. Pastikan file memiliki kolom NIP dan Nama Lengkap (pemisah koma , atau titik koma ;)."
            );
        } else {
            Helpers::flash(
                'admin_success',
                "Sinkronisasi CSV selesai: {$result['added']} karyawan baru ditambahkan, {$result['kept']} data lama dipertahankan, {$result['deleted']} data di luar CSV dihapus (Super Admin aman), {$result['skipped']} baris dilewati."
            );
        }
        Helpers::redirect('/admin?tab=karyawan');
    }

    public function saveCompanyBank(): void
    {
        Auth::requireRole(['super_admin', 'admin_finance']);
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=finance');
        }

        $id = (int) ($_POST['company_id'] ?? 0);
        $bankName = trim((string) ($_POST['bank_name'] ?? ''));
        $accountNumber = trim((string) ($_POST['account_number'] ?? ''));
        $accountHolder = trim((string) ($_POST['account_holder'] ?? ''));

        $company = CompanyModel::find($id);
        if (!$company || $bankName === '' || $accountNumber === '' || $accountHolder === '') {
            Helpers::flash('admin_error', 'Nama Bank, Nomor Rekening, dan Atas Nama wajib diisi.');
            Helpers::redirect('/admin?tab=finance');
        }

        CompanyModel::updateBank($id, $bankName, $accountNumber, $accountHolder);
        Helpers::flash('admin_success', "Rekening {$company['name']} berhasil diperbarui.");
        Helpers::redirect('/admin?tab=finance');
    }

    public function verifyPayment(): void
    {
        $admin = Auth::requireRole(['super_admin', 'admin_aset', 'admin_finance']);
        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('admin_error', 'Token keamanan tidak valid.');
            Helpers::redirect('/admin?tab=finance');
        }

        $paymentId = (int) ($_POST['payment_id'] ?? 0);
        $assetId = (int) ($_POST['asset_id'] ?? 0);
        $payerId = (int) ($_POST['user_id'] ?? 0);
        $status = (string) ($_POST['status'] ?? '');

        if ($paymentId <= 0 || !in_array($status, ['verified', 'rejected'], true)) {
            Helpers::flash('admin_error', 'Data verifikasi pembayaran tidak valid.');
            Helpers::redirect('/admin?tab=finance');
        }

        PaymentModel::verify($paymentId, (int) $admin['id'], $status);

        if ($payerId > 0 && $assetId > 0) {
            $asset = AssetModel::findByIdOrCode($assetId);
            $payer = UserModel::findById($payerId);
            $payment = PaymentModel::findByAsset($assetId);
            $titleText = $asset ? $asset['title'] : 'Aset Lelang';
            $amount = $payment ? (float) $payment['amount'] : ($asset ? (float) $asset['current_bid'] : 0.0);

            if ($status === 'verified') {
                if ($asset && $payer) {
                    Mailer::sendPaymentVerifiedNotifications($asset, $payer, $amount, $admin);
                } else {
                    NotificationModel::create(
                        $payerId,
                        $assetId,
                        'payment_verified',
                        'Pembayaran Anda Sudah Diverifikasi',
                        "Pembayaran Anda Sudah Diverifikasi untuk {$titleText}. Tim GA akan segera menghubungi Anda.",
                        '/pembayaran/' . $assetId
                    );
                }
            } else {
                NotificationModel::create(
                    $payerId,
                    $assetId,
                    'payment_rejected',
                    'Bukti Pembayaran Perlu Diperbaiki',
                    "Bukti pembayaran untuk {$titleText} ditolak. Silakan unggah ulang bukti transfer yang jelas.",
                    '/pembayaran/' . $assetId
                );
            }
        }

        $msg = $status === 'verified'
            ? 'Pembayaran berhasil diverifikasi sebagai LUNAS.'
            : 'Bukti pembayaran ditandai ditolak agar pemenang dapat mengunggah ulang.';
        Helpers::flash('admin_success', $msg);
        Helpers::redirect('/admin?tab=finance');
    }

    public function markAdminNotificationsRead(): void
    {
        $admin = Auth::requireAdmin();
        if (Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            NotificationModel::markAllRead((int) $admin['id']);
        }
        $returnTab = (string) ($_POST['return_tab'] ?? Auth::defaultAdminTab((string) $admin['role']));
        Helpers::redirect('/admin?tab=' . urlencode($returnTab));
    }

    public function exportReport(): void
    {
        Auth::requireAdmin();
        $format = strtolower((string) ($_GET['format'] ?? 'xlsx'));
        $assets = AssetModel::allForAdmin();

        $headers = [
            'Kode Aset',
            'Company',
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
            'Status Pembayaran',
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
            $payLabel = match ($a['payment_status'] ?? '') {
                'verified' => 'Lunas (Terverifikasi)',
                'pending_verification' => 'Menunggu Verifikasi',
                'rejected' => 'Ditolak',
                default => 'Belum Bayar',
            };
            $rows[] = [
                $a['asset_code'],
                $a['company_name'] ?: '-',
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
                $payLabel,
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

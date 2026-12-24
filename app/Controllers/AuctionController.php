<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\Mailer;
use App\Core\Uploader;
use App\Core\View;
use App\Models\AssetModel;
use App\Models\BiddingModel;
use App\Models\NotificationModel;
use App\Models\PaymentModel;
use App\Models\SettingModel;

class AuctionController
{
    public function index(): void
    {
        $user = Auth::requireAuth();
        $settings = SettingModel::all();
        $topAuctions = ($settings['show_top_lelang'] ?? '1') === '1'
            ? AssetModel::topAuctions(4)
            : [];
        $hotDeals = AssetModel::hotDeals(3);
        $allAssets = AssetModel::catalog([
            'sort' => 'ending-soon',
        ]);
        $myBids = BiddingModel::userBiddedAssets((int) $user['id']);
        $metrics = BiddingModel::summaryMetrics();

        View::render('auction/home', [
            'user' => $user,
            'settings' => $settings,
            'topAuctions' => $topAuctions,
            'hotDeals' => $hotDeals,
            'assets' => $allAssets,
            'myBids' => $myBids,
            'metrics' => $metrics,
        ]);
    }

    public function katalog(): void
    {
        $user = Auth::requireAuth();
        $settings = SettingModel::all();
        $initialQuery = trim((string) ($_GET['q'] ?? ''));
        $initialCategory = trim((string) ($_GET['cat'] ?? 'Semua'));
        $allAssets = AssetModel::catalog([
            'sort' => 'ending-soon',
        ]);
        $topAuctions = AssetModel::topAuctions(4);
        $categories = AssetModel::categories();
        $myBids = BiddingModel::userBiddedAssets((int) $user['id']);

        View::render('auction/katalog', [
            'user' => $user,
            'settings' => $settings,
            'assets' => $allAssets,
            'topAuctions' => $topAuctions,
            'categories' => $categories,
            'initialQuery' => $initialQuery,
            'initialCategory' => $initialCategory,
            'myBids' => $myBids,
        ]);
    }

    public function myBidsPage(): void
    {
        $user = Auth::requireAuth();
        $myBids = BiddingModel::userBiddedAssets((int) $user['id']);

        View::render('auction/my_bids', [
            'user' => $user,
            'myBids' => $myBids,
        ]);
    }

    public function myBidsApi(): void
    {
        $user = Auth::requireAuth(true);
        $items = BiddingModel::userBiddedAssets((int) $user['id']);
        $formatted = array_map(function (array $item): array {
            $item['image_url'] = $item['image'] !== ''
                ? Helpers::resolveImageUrl($item['image'])
                : Helpers::svgPlaceholder($item['title']);
            $item['fallback_url'] = Helpers::svgPlaceholder($item['title']);
            $item['my_highest_bid_formatted'] = Helpers::formatRupiah($item['my_highest_bid']);
            $item['current_bid_formatted'] = Helpers::formatRupiah($item['current_bid']);
            $item['end_time_formatted'] = Helpers::formatDateWib((string) $item['end_time']);
            $item['url'] = Helpers::baseUrl('/lelang/' . $item['id']);
            return $item;
        }, $items);

        Helpers::jsonResponse([
            'success' => true,
            'count' => count($formatted),
            'items' => $formatted,
        ]);
    }

    public function catalogApi(): void
    {
        Auth::requireAuth(true);

        $categories = isset($_GET['categories']) && is_array($_GET['categories']) ? $_GET['categories'] : [];
        $statuses = isset($_GET['statuses']) && is_array($_GET['statuses']) ? $_GET['statuses'] : [];

        $assets = AssetModel::catalog([
            'search' => $_GET['search'] ?? '',
            'categories' => $categories,
            'statuses' => $statuses,
            'min_price' => $_GET['min_price'] ?? '',
            'max_price' => $_GET['max_price'] ?? '',
            'sort' => $_GET['sort'] ?? 'ending-soon',
        ]);

        Helpers::jsonResponse([
            'success' => true,
            'server_time' => time(),
            'items' => array_map([$this, 'formatAssetForApi'], $assets),
        ]);
    }

    public function show(string $idOrCode): void
    {
        $user = Auth::requireAuth();
        $asset = AssetModel::findByIdOrCode($idOrCode);

        if (!$asset || $asset['status'] === 'draft') {
            http_response_code(404);
            View::render('errors/404', ['user' => $user]);
            return;
        }

        $history = BiddingModel::historyForAsset((int) $asset['id'], 50);
        $myBids = BiddingModel::userBiddedAssets((int) $user['id']);
        $allCatalog = AssetModel::catalog(['sort' => 'ending-soon']);
        $otherAssets = array_values(array_filter($allCatalog, function (array $row) use ($asset): bool {
            return (int) $row['id'] !== (int) $asset['id'];
        }));

        View::render('auction/dashboard', [
            'user' => $user,
            'asset' => $asset,
            'history' => $history,
            'myBids' => $myBids,
            'otherAssets' => $otherAssets,
        ]);
    }

    public function liveApi(string $idOrCode): void
    {
        $user = Auth::requireAuth(true);
        $asset = AssetModel::findByIdOrCode($idOrCode);

        if (!$asset || $asset['status'] === 'draft') {
            Helpers::jsonResponse(['success' => false, 'message' => 'Aset tidak ditemukan.'], 404);
        }

        $history = BiddingModel::historyForAsset((int) $asset['id'], 50);
        $formattedHistory = array_map(function (array $row) use ($user): array {
            $isMe = ((int) $row['user_id'] === (int) $user['id']);
            return [
                'id' => (int) $row['id'],
                'user_id' => (int) $row['user_id'],
                'full_name' => $row['full_name'] . ($isMe ? ' (Anda)' : ''),
                'department' => $row['department'],
                'bid_amount' => (float) $row['bid_amount'],
                'bid_amount_formatted' => Helpers::formatRupiah((float) $row['bid_amount']),
                'is_highest' => ((int) $row['is_highest'] === 1),
                'bid_time_formatted' => Helpers::formatDateWib((string) $row['bid_time']),
            ];
        }, $history);

        Helpers::jsonResponse([
            'success' => true,
            'server_time' => time(),
            'asset' => $this->formatAssetForApi($asset),
            'history' => $formattedHistory,
        ]);
    }

    public function placeBidApi(): void
    {
        $user = Auth::requireAuth(true);

        $rawInput = file_get_contents('php://input');
        $payload = json_decode($rawInput ?: '', true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }

        $csrf = $payload['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!Helpers::verifyCsrf(is_string($csrf) ? $csrf : null)) {
            Helpers::jsonResponse(['success' => false, 'message' => 'Token keamanan tidak valid. Muat ulang halaman.'], 403);
        }

        $assetId = (int) ($payload['asset_id'] ?? 0);
        $bidAmount = (int) ($payload['bid_amount'] ?? 0);

        if ($assetId <= 0 || $bidAmount <= 0) {
            Helpers::jsonResponse(['success' => false, 'message' => 'Data penawaran tidak lengkap.'], 422);
        }

        $result = BiddingModel::placeBid($assetId, (int) $user['id'], $bidAmount);
        if (!$result['success']) {
            Helpers::jsonResponse([
                'success' => false,
                'message' => $result['message'],
            ], (int) ($result['status'] ?? 400));
        }

        // Return fresh live state immediately
        $asset = AssetModel::findByIdOrCode($assetId);
        $history = BiddingModel::historyForAsset($assetId, 50);
        $formattedHistory = array_map(function (array $row) use ($user): array {
            $isMe = ((int) $row['user_id'] === (int) $user['id']);
            return [
                'id' => (int) $row['id'],
                'user_id' => (int) $row['user_id'],
                'full_name' => $row['full_name'] . ($isMe ? ' (Anda)' : ''),
                'department' => $row['department'],
                'bid_amount' => (float) $row['bid_amount'],
                'bid_amount_formatted' => Helpers::formatRupiah((float) $row['bid_amount']),
                'is_highest' => ((int) $row['is_highest'] === 1),
                'bid_time_formatted' => Helpers::formatDateWib((string) $row['bid_time']),
            ];
        }, $history);

        Helpers::jsonResponse([
            'success' => true,
            'message' => $result['message'],
            'server_time' => time(),
            'asset' => $asset ? $this->formatAssetForApi($asset) : null,
            'history' => $formattedHistory,
        ]);
    }

    public function acceptRulesApi(): void
    {
        Auth::requireAuth(true);
        $rawInput = file_get_contents('php://input');
        $payload = json_decode($rawInput ?: '', true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }
        $csrf = $payload['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!Helpers::verifyCsrf(is_string($csrf) ? $csrf : null)) {
            Helpers::jsonResponse(['success' => false, 'message' => 'Token keamanan tidak valid.'], 403);
        }

        $_SESSION['show_rules_popup'] = false;
        $_SESSION['rules_accepted'] = true;
        Helpers::jsonResponse(['success' => true]);
    }

    public function notificationsApi(): void
    {
        $user = Auth::requireAuth(true);
        $uid = (int) $user['id'];
        $sinceId = isset($_GET['since_id']) ? (int) $_GET['since_id'] : null;

        $items = NotificationModel::forUser($uid, 20, null);
        $newItems = ($sinceId !== null && $sinceId > 0)
            ? array_values(array_filter($items, fn($n) => (int) $n['id'] > $sinceId && (int) $n['is_read'] === 0))
            : [];

        $format = static function (array $n): array {
            return [
                'id' => (int) $n['id'],
                'asset_id' => $n['asset_id'] ? (int) $n['asset_id'] : null,
                'type' => $n['type'],
                'title' => $n['title'],
                'message' => $n['message'],
                'action_url' => $n['action_url'] ? Helpers::baseUrl($n['action_url']) : null,
                'is_read' => ((int) $n['is_read'] === 1),
                'created_at_formatted' => Helpers::formatDateWib((string) $n['created_at']),
            ];
        };

        Helpers::jsonResponse([
            'success' => true,
            'unread_count' => NotificationModel::unreadCount($uid),
            'items' => array_map($format, $items),
            'new_unread' => array_map($format, $newItems),
        ]);
    }

    public function markNotificationsReadApi(): void
    {
        $user = Auth::requireAuth(true);
        $rawInput = file_get_contents('php://input');
        $payload = json_decode($rawInput ?: '', true);
        if (!is_array($payload)) {
            $payload = $_POST;
        }
        $csrf = $payload['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null);
        if (!Helpers::verifyCsrf(is_string($csrf) ? $csrf : null)) {
            Helpers::jsonResponse(['success' => false, 'message' => 'Token keamanan tidak valid.'], 403);
        }

        $uid = (int) $user['id'];
        $id = isset($payload['id']) ? (int) $payload['id'] : 0;
        if ($id > 0) {
            NotificationModel::markRead($id, $uid);
        } else {
            NotificationModel::markAllRead($uid);
        }

        Helpers::jsonResponse([
            'success' => true,
            'unread_count' => NotificationModel::unreadCount($uid),
        ]);
    }

    public function paymentPage(string $idOrCode): void
    {
        $user = Auth::requireAuth();
        $asset = AssetModel::findByIdOrCode($idOrCode);

        if (!$asset || $asset['status'] === 'draft') {
            http_response_code(404);
            View::render('errors/404', ['user' => $user]);
            return;
        }

        $isWinner = ((int) ($asset['top_bidder_id'] ?? 0) === (int) $user['id']) && $asset['phase'] === 'closed';
        $isAdminViewer = Auth::isAdmin();
        if (!$isWinner && !$isAdminViewer) {
            Helpers::flash('payment_error', 'Halaman pembayaran hanya dapat diakses oleh pemenang setelah lelang berakhir.');
            Helpers::redirect('/lelang/' . $asset['id']);
        }

        $payment = PaymentModel::findByAsset((int) $asset['id']);
        $myBids = BiddingModel::userBiddedAssets((int) $user['id']);

        View::render('auction/payment', [
            'user' => $user,
            'asset' => $asset,
            'payment' => $payment,
            'myBids' => $myBids,
            'success' => Helpers::flash('payment_success'),
            'error' => Helpers::flash('payment_error'),
        ]);
    }

    public function uploadPaymentProof(string $idOrCode): void
    {
        $user = Auth::requireAuth();
        $asset = AssetModel::findByIdOrCode($idOrCode);
        if (!$asset) {
            Helpers::redirect('/');
        }

        if (!Helpers::verifyCsrf($_POST['_csrf'] ?? null)) {
            Helpers::flash('payment_error', 'Token keamanan tidak valid. Silakan coba lagi.');
            Helpers::redirect('/pembayaran/' . $asset['id']);
        }

        $isWinner = ((int) ($asset['top_bidder_id'] ?? 0) === (int) $user['id']) && $asset['phase'] === 'closed';
        if (!$isWinner) {
            Helpers::flash('payment_error', 'Hanya pemenang lelang yang dapat mengunggah bukti pembayaran.');
            Helpers::redirect('/lelang/' . $asset['id']);
        }

        if (empty($_FILES['proof_image']['name'])) {
            Helpers::flash('payment_error', 'Pilih file bukti pembayaran terlebih dahulu (JPG/PNG/WebP maks. 3MB).');
            Helpers::redirect('/pembayaran/' . $asset['id']);
        }

        $savedPath = Uploader::saveImage($_FILES['proof_image'], 'payments');
        if ($savedPath === null) {
            Helpers::flash('payment_error', 'Format file tidak valid atau ukuran melebihi 3MB (gunakan JPG, PNG, atau WebP).');
            Helpers::redirect('/pembayaran/' . $asset['id']);
        }

        $amount = (float) $asset['current_bid'];
        $companyId = !empty($asset['company_id']) ? (int) $asset['company_id'] : null;
        $notes = trim((string) ($_POST['notes'] ?? ''));

        PaymentModel::upsertProof((int) $asset['id'], (int) $user['id'], $companyId, $amount, $savedPath, $notes);
        Mailer::sendPaymentUploadedAlertToFinance($asset, $user, $amount);

        Helpers::flash('payment_success', 'Bukti bayar telah diterima, mohon menunggu selanjutnya akan dihubungi tim GA');
        Helpers::redirect('/pembayaran/' . $asset['id']);
    }

    private function formatAssetForApi(array $asset): array
    {
        return [
            'id' => (int) $asset['id'],
            'asset_code' => $asset['asset_code'],
            'company_id' => !empty($asset['company_id']) ? (int) $asset['company_id'] : null,
            'company_name' => $asset['company_name'] ?? 'PT Makna Angan Karya Andanu',
            'title' => $asset['title'],
            'category' => $asset['category'],
            'description' => Helpers::plainTextExcerpt((string) $asset['description']),
            'specifications' => Helpers::sanitizeRichHtml((string) ($asset['specifications'] ?? '')),
            'images' => array_map([Helpers::class, 'resolveImageUrl'], $asset['images_list'] ?? []),
            'open_bid' => (float) $asset['open_bid'],
            'bid_increment' => (float) $asset['bid_increment'],
            'current_bid' => (float) $asset['current_bid'],
            'next_min_bid' => (float) $asset['next_min_bid'],
            'has_bids' => (bool) $asset['has_bids'],
            'top_bidder_name' => $asset['top_bidder_name'] ?: null,
            'top_bidder_dept' => $asset['top_bidder_dept'] ?: null,
            'unique_bidders' => (int) $asset['unique_bidders'],
            'total_bids' => (int) $asset['total_bids'],
            'phase' => $asset['phase'],
            'status' => $asset['status'],
            'remaining_seconds' => (int) $asset['remaining_seconds'],
            'is_urgent' => (bool) $asset['is_urgent'],
            'start_time_formatted' => Helpers::formatDateWib((string) $asset['start_time']),
            'end_time_formatted' => Helpers::formatDateWib((string) $asset['end_time']),
        ];
    }
}

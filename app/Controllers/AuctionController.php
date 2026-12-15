<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Helpers;
use App\Core\View;
use App\Models\AssetModel;
use App\Models\BiddingModel;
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
        $allAssets = AssetModel::catalog([
            'sort' => 'ending-soon',
        ]);
        $myBids = BiddingModel::userBiddedAssets((int) $user['id']);
        $metrics = BiddingModel::summaryMetrics();

        View::render('auction/home', [
            'user' => $user,
            'settings' => $settings,
            'topAuctions' => $topAuctions,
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

    private function formatAssetForApi(array $asset): array
    {
        return [
            'id' => (int) $asset['id'],
            'asset_code' => $asset['asset_code'],
            'title' => $asset['title'],
            'category' => $asset['category'],
            'description' => $asset['description'],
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

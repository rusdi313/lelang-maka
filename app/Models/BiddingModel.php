<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Helpers;
use App\Core\Mailer;
use Throwable;

class BiddingModel
{
    public static function historyForAsset(int $assetId, int $limit = 50): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT b.id, b.asset_id, b.user_id, b.bid_amount, b.is_highest, b.bid_time,
                    u.full_name, u.department, u.nip
             FROM biddings b
             JOIN users u ON u.id = b.user_id
             WHERE b.asset_id = :asset_id
             ORDER BY b.bid_amount DESC, b.id DESC
             LIMIT :lim'
        );
        $stmt->bindValue(':asset_id', $assetId, \PDO::PARAM_INT);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function recentAll(?int $assetId = null, int $limit = 100): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT b.id, b.asset_id, b.user_id, b.bid_amount, b.is_highest, b.bid_time,
                       u.full_name, u.department, u.nip,
                       a.asset_code, a.title AS asset_title, a.status AS asset_status
                FROM biddings b
                JOIN users u ON u.id = b.user_id
                JOIN assets a ON a.id = b.asset_id';
        if ($assetId !== null && $assetId > 0) {
            $sql .= ' WHERE b.asset_id = :asset_id';
        }
        $sql .= ' ORDER BY b.bid_time DESC, b.id DESC LIMIT :lim';

        $stmt = $pdo->prepare($sql);
        if ($assetId !== null && $assetId > 0) {
            $stmt->bindValue(':asset_id', $assetId, \PDO::PARAM_INT);
        }
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function summaryMetrics(): array
    {
        $pdo = Database::getConnection();
        return [
            'total_assets' => (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE status <> 'draft'")->fetchColumn(),
            'active_auctions' => (int) $pdo->query("SELECT COUNT(*) FROM assets WHERE status = 'active' AND start_time <= NOW() AND end_time > NOW()")->fetchColumn(),
            'total_bids' => (int) $pdo->query('SELECT COUNT(*) FROM biddings')->fetchColumn(),
            'unique_bidders' => (int) $pdo->query('SELECT COUNT(DISTINCT user_id) FROM biddings')->fetchColumn(),
        ];
    }

    /**
     * Returns all assets that a given user has placed at least one bid on,
     * along with their highest bid and whether they are currently leading.
     */
    public static function userBiddedAssets(int $userId): array
    {
        AssetModel::syncExpiredStatuses();
        $pdo = Database::getConnection();

        $sql = "
            SELECT
                a.id,
                a.asset_code,
                a.title,
                a.category,
                a.images,
                a.open_bid,
                a.bid_increment,
                a.start_time,
                a.end_time,
                a.status,
                UNIX_TIMESTAMP(NOW()) AS server_ts,
                UNIX_TIMESTAMP(a.start_time) AS start_ts,
                UNIX_TIMESTAMP(a.end_time) AS end_ts,
                MAX(CASE WHEN b.user_id = :uid1 THEN b.bid_amount END) AS my_highest_bid,
                COUNT(CASE WHEN b.user_id = :uid2 THEN 1 END) AS my_bids_count,
                MAX(CASE WHEN b.user_id = :uid3 THEN b.bid_time END) AS my_last_bid_time,
                COALESCE(MAX(CASE WHEN b.is_highest = 1 THEN b.bid_amount END), a.open_bid) AS current_bid,
                MAX(CASE WHEN b.is_highest = 1 THEN b.user_id END) AS top_bidder_id,
                MAX(CASE WHEN b.is_highest = 1 THEN u.full_name END) AS top_bidder_name,
                MAX(c.name) AS company_name,
                MAX(ap.status) AS payment_status
            FROM assets a
            INNER JOIN biddings b ON b.asset_id = a.id
            LEFT JOIN users u ON u.id = b.user_id
            LEFT JOIN companies c ON c.id = a.company_id
            LEFT JOIN auction_payments ap ON ap.asset_id = a.id
            WHERE a.status <> 'draft'
              AND EXISTS (SELECT 1 FROM biddings ub WHERE ub.asset_id = a.id AND ub.user_id = :uid4)
            GROUP BY a.id
            ORDER BY
                CASE WHEN a.status = 'active' AND a.end_time > NOW() THEN 0 ELSE 1 END ASC,
                my_last_bid_time DESC
        ";

        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':uid1' => $userId,
            ':uid2' => $userId,
            ':uid3' => $userId,
            ':uid4' => $userId,
        ]);

        $rows = $stmt->fetchAll();
        return array_map(function (array $row) use ($userId): array {
            $images = json_decode((string) ($row['images'] ?? '[]'), true);
            $firstImage = (is_array($images) && !empty($images[0])) ? (string) $images[0] : '';

            $serverTs = (int) ($row['server_ts'] ?? time());
            $startTs = (int) ($row['start_ts'] ?? 0);
            $endTs = (int) ($row['end_ts'] ?? 0);

            $phase = 'closed';
            if ($row['status'] === 'active' && $endTs > $serverTs) {
                $phase = $startTs > $serverTs ? 'upcoming' : 'ongoing';
            }

            return [
                'id' => (int) $row['id'],
                'asset_code' => $row['asset_code'],
                'title' => $row['title'],
                'category' => $row['category'],
                'image' => $firstImage,
                'phase' => $phase,
                'remaining_seconds' => max(0, $endTs - $serverTs),
                'start_time' => $row['start_time'],
                'end_time' => $row['end_time'],
                'my_highest_bid' => (float) $row['my_highest_bid'],
                'my_bids_count' => (int) $row['my_bids_count'],
                'current_bid' => (float) $row['current_bid'],
                'is_winning' => ((int) ($row['top_bidder_id'] ?? 0) === $userId),
                'top_bidder_name' => $row['top_bidder_name'] ?: null,
                'company_name' => $row['company_name'] ?: null,
                'payment_status' => $row['payment_status'] ?: null,
            ];
        }, $rows);
    }

    /**
     * Place a bid using strict InnoDB row-level locking (SELECT ... FOR UPDATE).
     * Follows PRD Section 6.1, 6.2, and 6.3.
     */
    public static function placeBid(int $assetId, int $userId, int $bidAmount): array
    {
        $pdo = Database::getConnection();

        try {
            $pdo->beginTransaction();

            // 1. Lock the asset row to serialize concurrent bids for this asset
            $assetStmt = $pdo->prepare(
                'SELECT *, UNIX_TIMESTAMP(NOW()) AS server_ts,
                        UNIX_TIMESTAMP(start_time) AS start_ts,
                        UNIX_TIMESTAMP(end_time) AS end_ts
                 FROM assets WHERE id = :id FOR UPDATE'
            );
            $assetStmt->execute([':id' => $assetId]);
            $asset = $assetStmt->fetch();

            if (!$asset) {
                $pdo->rollBack();
                return ['success' => false, 'status' => 404, 'message' => 'Aset lelang tidak ditemukan.'];
            }

            $serverTs = (int) $asset['server_ts'];
            $startTs = (int) $asset['start_ts'];
            $endTs = (int) $asset['end_ts'];

            // 2. Auto-close enforcement if server time passed end_time
            if ($asset['status'] === 'closed' || $serverTs >= $endTs) {
                if ($asset['status'] === 'active' && $serverTs >= $endTs) {
                    $closeStmt = $pdo->prepare("UPDATE assets SET status = 'closed' WHERE id = :id");
                    $closeStmt->execute([':id' => $assetId]);
                }
                $pdo->commit();
                Mailer::dispatchAuctionClosureEmails($assetId);
                return ['success' => false, 'status' => 400, 'message' => 'Lelang telah berakhir dan pemenang telah dikunci.'];
            }

            if ($asset['status'] !== 'active' || $serverTs < $startTs) {
                $pdo->rollBack();
                return ['success' => false, 'status' => 400, 'message' => 'Lelang belum dibuka untuk penawaran.'];
            }

            // 3. Lock current highest bid row (if any)
            $topStmt = $pdo->prepare(
                'SELECT id, user_id, bid_amount
                 FROM biddings
                 WHERE asset_id = :asset_id AND is_highest = 1 AND is_forfeited = 0
                 ORDER BY bid_amount DESC, id DESC
                 LIMIT 1 FOR UPDATE'
            );
            $topStmt->execute([':asset_id' => $assetId]);
            $currentTop = $topStmt->fetch();

            $openBid = (int) round((float) $asset['open_bid']);
            $increment = max(1, (int) round((float) $asset['bid_increment']));

            if ($bidAmount <= 0) {
                $pdo->rollBack();
                return ['success' => false, 'status' => 422, 'message' => 'Nominal penawaran tidak valid.'];
            }

            // 4. Validate bid minimum and increment against current highest bid (or open_bid when no valid bids yet)
            if ($currentTop && (int) round((float) $currentTop['bid_amount']) >= $openBid) {
                $currentHighest = (int) round((float) $currentTop['bid_amount']);
                $minRequired = $currentHighest + $increment;
                if ($bidAmount < $minRequired) {
                    $pdo->rollBack();
                    return [
                        'success' => false,
                        'status' => 422,
                        'message' => 'Penawaran minimal saat ini adalah Rp ' . number_format($minRequired, 0, ',', '.') . '.',
                    ];
                }
                if ((($bidAmount - $currentHighest) % $increment) !== 0) {
                    $pdo->rollBack();
                    return [
                        'success' => false,
                        'status' => 422,
                        'message' => 'Kenaikan penawaran harus sesuai kelipatan Rp ' . number_format($increment, 0, ',', '.') . ' dari harga tertinggi saat ini.',
                    ];
                }
            } else {
                if ($bidAmount < $openBid || (($bidAmount - $openBid) % $increment) !== 0) {
                    $pdo->rollBack();
                    return [
                        'success' => false,
                        'status' => 422,
                        'message' => 'Nominal penawaran harus sesuai kelipatan Rp ' . number_format($increment, 0, ',', '.') . ' dari Open Bid.',
                    ];
                }
            }

            // Gather other participants before inserting new bid so we can send outbid notifications
            $prevWinnerUserId = $currentTop ? (int) $currentTop['user_id'] : 0;
            $otherBiddersStmt = $pdo->prepare(
                'SELECT DISTINCT user_id FROM biddings WHERE asset_id = :asset_id AND user_id <> :uid AND is_forfeited = 0'
            );
            $otherBiddersStmt->execute([':asset_id' => $assetId, ':uid' => $userId]);
            $otherBidderIds = array_map('intval', $otherBiddersStmt->fetchAll(\PDO::FETCH_COLUMN));

            // 5. Demote previous highest bid(s) and insert new highest bid
            $resetStmt = $pdo->prepare('UPDATE biddings SET is_highest = 0 WHERE asset_id = :asset_id AND is_highest = 1');
            $resetStmt->execute([':asset_id' => $assetId]);

            $insertStmt = $pdo->prepare(
                'INSERT INTO biddings (asset_id, user_id, bid_amount, is_highest)
                 VALUES (:asset_id, :user_id, :bid_amount, 1)'
            );
            $insertStmt->execute([
                ':asset_id' => $assetId,
                ':user_id' => $userId,
                ':bid_amount' => $bidAmount,
            ]);

            $pdo->commit();

            // Notify outbid / competing participants (non-blocking)
            try {
                $bidderRow = UserModel::findById($userId);
                $bidderLabel = $bidderRow ? ($bidderRow['full_name'] . ' (' . $bidderRow['department'] . ')') : 'Karyawan lain';
                $amountFmt = Helpers::formatRupiah($bidAmount);

                foreach ($otherBidderIds as $targetUid) {
                    if ($targetUid === $prevWinnerUserId) {
                        NotificationModel::create(
                            $targetUid,
                            $assetId,
                            'outbid',
                            "Tersalip pada {$asset['title']}!",
                            "{$bidderLabel} baru saja mengajukan {$amountFmt}. Segera naikkan penawaran Anda agar tidak kalah saing!",
                            '/lelang/' . $assetId
                        );
                    } else {
                        NotificationModel::create(
                            $targetUid,
                            $assetId,
                            'outbid',
                            "Penawaran Baru: {$asset['title']}",
                            "{$bidderLabel} menawar {$amountFmt}. Pantau lelang ini agar tetap bersaing.",
                            '/lelang/' . $assetId
                        );
                    }
                }
            } catch (Throwable) {
                // Keep bidding response fast and resilient
            }

            return ['success' => true, 'status' => 200, 'message' => 'Penawaran berhasil diajukan!'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'status' => 500, 'message' => 'Terjadi kesalahan server saat memproses penawaran.'];
        }
    }

    /**
     * Admin void bid: deletes an invalid bid and automatically restores the previous highest bidder.
     */
    public static function voidBid(int $bidId): array
    {
        $pdo = Database::getConnection();

        try {
            $pdo->beginTransaction();

            $bidStmt = $pdo->prepare('SELECT * FROM biddings WHERE id = :id FOR UPDATE');
            $bidStmt->execute([':id' => $bidId]);
            $bid = $bidStmt->fetch();

            if (!$bid) {
                $pdo->rollBack();
                return ['success' => false, 'message' => 'Data penawaran tidak ditemukan.'];
            }

            $assetId = (int) $bid['asset_id'];

            // Lock asset row to prevent race conditions during recalculation
            $pdo->prepare('SELECT id FROM assets WHERE id = :id FOR UPDATE')->execute([':id' => $assetId]);

            $delStmt = $pdo->prepare('DELETE FROM biddings WHERE id = :id');
            $delStmt->execute([':id' => $bidId]);

            // Reset any remaining is_highest flags for this asset
            $pdo->prepare('UPDATE biddings SET is_highest = 0 WHERE asset_id = :asset_id')
                ->execute([':asset_id' => $assetId]);

            // Promote highest remaining non-forfeited bid if any
            $prevStmt = $pdo->prepare(
                'SELECT id FROM biddings WHERE asset_id = :asset_id AND is_forfeited = 0 ORDER BY bid_amount DESC, id DESC LIMIT 1'
            );
            $prevStmt->execute([':asset_id' => $assetId]);
            $prev = $prevStmt->fetch();

            if ($prev) {
                $pdo->prepare('UPDATE biddings SET is_highest = 1 WHERE id = :id')
                    ->execute([':id' => (int) $prev['id']]);
            }

            $pdo->commit();
            return ['success' => true, 'message' => 'Penawaran berhasil dibatalkan dan top bidder telah diperbarui.'];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['success' => false, 'message' => 'Gagal membatalkan penawaran.'];
        }
    }

    /**
     * Returns bidder summaries grouped by asset_id for Finance & Monitoring overview.
     */
    public static function biddersGroupedByAsset(): array
    {
        $pdo = Database::getConnection();
        $rows = $pdo->query(
            'SELECT b.asset_id, b.user_id, u.nip, u.full_name, u.department, u.email, u.phone,
                    MAX(b.bid_amount) AS max_bid,
                    COUNT(b.id) AS bids_count,
                    MAX(b.is_highest) AS is_highest,
                    MAX(b.bid_time) AS last_bid_time
             FROM biddings b
             JOIN users u ON u.id = b.user_id
             GROUP BY b.asset_id, b.user_id, u.nip, u.full_name, u.department, u.email, u.phone
             ORDER BY max_bid DESC, last_bid_time DESC'
        )->fetchAll();

        $grouped = [];
        foreach ($rows as $row) {
            $aid = (int) $row['asset_id'];
            $grouped[$aid][] = $row;
        }
        return $grouped;
    }

    public static function recentEmailLogs(int $limit = 80, ?string $emailType = null): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT e.*, a.asset_code, a.title AS asset_title
                FROM email_logs e
                LEFT JOIN assets a ON a.id = e.asset_id';
        $hasType = ($emailType !== null && $emailType !== '');
        if ($hasType) {
            $sql .= ' WHERE e.email_type = :email_type';
        }
        $sql .= ' ORDER BY e.id DESC LIMIT :lim';

        $stmt = $pdo->prepare($sql);
        if ($hasType) {
            $stmt->bindValue(':email_type', $emailType, \PDO::PARAM_STR);
        }
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
}

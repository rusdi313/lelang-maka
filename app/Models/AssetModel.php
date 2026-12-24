<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;
use App\Core\Helpers;
use App\Core\Mailer;

class AssetModel
{
    public static function ensureLifecycleSchema(): void
    {
        static $checked = false;
        if ($checked) {
            return;
        }
        $checked = true;

        $pdo = Database::getConnection();
        $assetCols = $pdo->query("SHOW COLUMNS FROM `assets`")->fetchAll(\PDO::FETCH_COLUMN);
        if (!in_array('payment_deadline_at', $assetCols, true)) {
            $pdo->exec("ALTER TABLE `assets` ADD COLUMN `payment_deadline_at` DATETIME NULL DEFAULT NULL AFTER `closed_notified_at`");
        }
        if (!in_array('payment_reminder_sent_at', $assetCols, true)) {
            $pdo->exec("ALTER TABLE `assets` ADD COLUMN `payment_reminder_sent_at` DATETIME NULL DEFAULT NULL AFTER `payment_deadline_at`");
        }
        $bidCols = $pdo->query("SHOW COLUMNS FROM `biddings`")->fetchAll(\PDO::FETCH_COLUMN);
        if (!in_array('is_forfeited', $bidCols, true)) {
            $pdo->exec("ALTER TABLE `biddings` ADD COLUMN `is_forfeited` TINYINT(1) NOT NULL DEFAULT 0 AFTER `is_highest`");
        }
    }

    public static function syncExpiredStatuses(): void
    {
        static $running = false;
        if ($running) {
            return;
        }
        $running = true;

        try {
            self::ensureLifecycleSchema();
            $pdo = Database::getConnection();
            $expiredIds = $pdo->query(
                "SELECT id FROM assets WHERE status = 'active' AND end_time <= NOW()"
            )->fetchAll(\PDO::FETCH_COLUMN);

            if (!empty($expiredIds)) {
                $pdo->exec("UPDATE assets SET status = 'closed' WHERE status = 'active' AND end_time <= NOW()");
                foreach ($expiredIds as $aid) {
                    Mailer::dispatchAuctionClosureEmails((int) $aid);
                }
            }

            self::syncPaymentLifecycle();
        } finally {
            $running = false;
        }
    }

    /**
     * Enforces 3-working-day payment deadlines (excluding Sat, Sun, and national holidays):
     * - Backfills payment_deadline_at for closed assets with an active winner
     * - Sends H-1 payment reminder if winner has not uploaded payment proof
     * - Forfeits winner & transfers to 2nd highest bidder after 3 working days without payment
     */
    public static function syncPaymentLifecycle(): void
    {
        $pdo = Database::getConnection();

        // 1. Backfill missing payment_deadline_at on already-closed assets that have a winner
        $missingDeadlines = $pdo->query(
            "SELECT a.id, COALESCE(a.closed_notified_at, a.end_time, NOW()) AS closed_ref
             FROM assets a
             WHERE a.status = 'closed'
               AND a.closed_notified_at IS NOT NULL
               AND a.payment_deadline_at IS NULL
               AND EXISTS (SELECT 1 FROM biddings b WHERE b.asset_id = a.id AND b.is_highest = 1 AND b.is_forfeited = 0)"
        )->fetchAll();

        foreach ($missingDeadlines as $md) {
            $deadline = Helpers::addWorkingDays((string) $md['closed_ref'], 3);
            $pdo->prepare('UPDATE assets SET payment_deadline_at = :dl WHERE id = :id AND payment_deadline_at IS NULL')
                ->execute([':dl' => $deadline, ':id' => (int) $md['id']]);
        }

        $nowTs = (int) $pdo->query('SELECT UNIX_TIMESTAMP(NOW())')->fetchColumn();

        // 2. H-1 Reminder (1 working day before Tenggat Bayar) when no payment proof uploaded yet
        $reminderCandidates = $pdo->query(
            "SELECT a.id, a.payment_deadline_at, b.user_id AS winner_user_id
             FROM assets a
             JOIN biddings b ON b.asset_id = a.id AND b.is_highest = 1 AND b.is_forfeited = 0
             WHERE a.status = 'closed'
               AND a.payment_deadline_at IS NOT NULL
               AND a.payment_reminder_sent_at IS NULL
               AND a.payment_deadline_at > NOW()
               AND NOT EXISTS (
                   SELECT 1 FROM auction_payments ap
                   WHERE ap.asset_id = a.id
                     AND ap.user_id = b.user_id
                     AND ap.status IN ('pending_verification', 'verified')
               )"
        )->fetchAll();

        foreach ($reminderCandidates as $rc) {
            $h1At = Helpers::subWorkingDays((string) $rc['payment_deadline_at'], 1);
            if ($nowTs >= strtotime($h1At)) {
                $guard = $pdo->prepare(
                    'UPDATE assets SET payment_reminder_sent_at = NOW() WHERE id = :id AND payment_reminder_sent_at IS NULL'
                );
                $guard->execute([':id' => (int) $rc['id']]);
                if ($guard->rowCount() === 1) {
                    Mailer::sendPaymentReminderH1((int) $rc['id']);
                }
            }
        }

        // 3. Past 3 working days without payment -> forfeit & transfer to 2nd winner
        $overdueIds = $pdo->query(
            "SELECT a.id
             FROM assets a
             JOIN biddings b ON b.asset_id = a.id AND b.is_highest = 1 AND b.is_forfeited = 0
             WHERE a.status = 'closed'
               AND a.payment_deadline_at IS NOT NULL
               AND a.payment_deadline_at <= NOW()
               AND NOT EXISTS (
                   SELECT 1 FROM auction_payments ap
                   WHERE ap.asset_id = a.id
                     AND ap.user_id = b.user_id
                     AND ap.status IN ('pending_verification', 'verified')
               )"
        )->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($overdueIds as $aid) {
            self::forfeitWinnerAndTransfer((int) $aid);
        }
    }

    public static function forfeitWinnerAndTransfer(int $assetId): void
    {
        $pdo = Database::getConnection();
        $forfeitedWinner = null;
        $nextWinner = null;
        $newDeadline = null;

        try {
            $pdo->beginTransaction();

            $assetStmt = $pdo->prepare(
                'SELECT id, payment_deadline_at, UNIX_TIMESTAMP(NOW()) AS server_ts, UNIX_TIMESTAMP(payment_deadline_at) AS dl_ts
                 FROM assets WHERE id = :id FOR UPDATE'
            );
            $assetStmt->execute([':id' => $assetId]);
            $assetRow = $assetStmt->fetch();

            if (!$assetRow || empty($assetRow['payment_deadline_at']) || (int) $assetRow['server_ts'] < (int) $assetRow['dl_ts']) {
                $pdo->rollBack();
                return;
            }

            $winStmt = $pdo->prepare(
                'SELECT b.id AS bid_id, b.user_id, b.bid_amount, u.nip, u.full_name, u.department, u.email
                 FROM biddings b
                 JOIN users u ON u.id = b.user_id
                 WHERE b.asset_id = :aid AND b.is_highest = 1 AND b.is_forfeited = 0
                 ORDER BY b.bid_amount DESC, b.id DESC
                 LIMIT 1 FOR UPDATE'
            );
            $winStmt->execute([':aid' => $assetId]);
            $forfeitedWinner = $winStmt->fetch();

            if (!$forfeitedWinner) {
                $pdo->prepare('UPDATE assets SET payment_deadline_at = NULL WHERE id = :id')->execute([':id' => $assetId]);
                $pdo->commit();
                return;
            }

            // Re-check payment inside transaction
            $payStmt = $pdo->prepare(
                "SELECT id FROM auction_payments
                 WHERE asset_id = :aid AND user_id = :uid AND status IN ('pending_verification', 'verified')
                 LIMIT 1"
            );
            $payStmt->execute([':aid' => $assetId, ':uid' => (int) $forfeitedWinner['user_id']]);
            if ($payStmt->fetch()) {
                $pdo->rollBack();
                return;
            }

            // Mark all bids from forfeited user on this asset as forfeited
            $pdo->prepare('UPDATE biddings SET is_forfeited = 1, is_highest = 0 WHERE asset_id = :aid AND user_id = :uid')
                ->execute([':aid' => $assetId, ':uid' => (int) $forfeitedWinner['user_id']]);

            // Promote next highest valid bidder (2nd winner)
            $nextStmt = $pdo->prepare(
                'SELECT b.id AS bid_id, b.user_id, b.bid_amount, u.nip, u.full_name, u.department, u.email
                 FROM biddings b
                 JOIN users u ON u.id = b.user_id
                 WHERE b.asset_id = :aid AND b.is_forfeited = 0
                 ORDER BY b.bid_amount DESC, b.id ASC
                 LIMIT 1 FOR UPDATE'
            );
            $nextStmt->execute([':aid' => $assetId]);
            $nextWinner = $nextStmt->fetch() ?: null;

            if ($nextWinner) {
                $pdo->prepare('UPDATE biddings SET is_highest = 1 WHERE id = :bid_id')
                    ->execute([':bid_id' => (int) $nextWinner['bid_id']]);
                $newDeadline = Helpers::addWorkingDays(date('Y-m-d H:i:s'), 3);
                $pdo->prepare(
                    'UPDATE assets SET closed_notified_at = NOW(), payment_deadline_at = :dl, payment_reminder_sent_at = NULL WHERE id = :id'
                )->execute([':dl' => $newDeadline, ':id' => $assetId]);
            } else {
                $pdo->prepare(
                    'UPDATE assets SET payment_deadline_at = NULL, payment_reminder_sent_at = NULL WHERE id = :id'
                )->execute([':id' => $assetId]);
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return;
        }

        if ($forfeitedWinner) {
            Mailer::sendWinnerForfeitAndTransferEmails($assetId, $forfeitedWinner, $nextWinner, $newDeadline);
        }
    }

    public static function findByIdOrCode(string|int $idOrCode): ?array
    {
        self::syncExpiredStatuses();
        $pdo = Database::getConnection();

        $sql = self::baseSelectSql() . ' WHERE ';
        if (ctype_digit((string) $idOrCode)) {
            $sql .= 'a.id = :val';
            $param = (int) $idOrCode;
        } else {
            $sql .= 'a.asset_code = :val';
            $param = trim((string) $idOrCode);
        }
        $sql .= ' GROUP BY a.id LIMIT 1';

        $stmt = $pdo->prepare($sql);
        $stmt->execute([':val' => $param]);
        $row = $stmt->fetch();
        return $row ? self::hydrate($row) : null;
    }

    public static function topAuctions(int $limit = 4): array
    {
        self::syncExpiredStatuses();
        $pdo = Database::getConnection();

        $sql = self::baseSelectSql() . "
            WHERE a.status = 'active' AND a.start_time <= NOW() AND a.end_time > NOW()
            GROUP BY a.id
            ORDER BY unique_bidders DESC, total_bids DESC, a.end_time ASC
            LIMIT :lim
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return array_map([self::class, 'hydrate'], $stmt->fetchAll());
    }

    /**
     * Hot Deals: selects active auctions ordered by highest number of unique bidders & total bids.
     */
    public static function hotDeals(int $limit = 4): array
    {
        self::syncExpiredStatuses();
        $pdo = Database::getConnection();

        $sql = self::baseSelectSql() . "
            WHERE a.status = 'active' AND a.end_time > NOW()
            GROUP BY a.id
            ORDER BY
                CASE WHEN a.start_time <= NOW() THEN 0 ELSE 1 END ASC,
                unique_bidders DESC,
                total_bids DESC,
                a.end_time ASC
            LIMIT :lim
        ";
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();

        return array_map([self::class, 'hydrate'], $stmt->fetchAll());
    }

    public static function catalog(array $filters = []): array
    {
        self::syncExpiredStatuses();
        $pdo = Database::getConnection();

        $where = ["a.status <> 'draft'"];
        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(a.title LIKE :q1 OR a.asset_code LIKE :q2 OR a.description LIKE :q3 OR a.category LIKE :q4 OR c.name LIKE :q5)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
            $params[':q5'] = $like;
        }

        if (!empty($filters['categories']) && is_array($filters['categories'])) {
            $catPlaceholders = [];
            foreach (array_values($filters['categories']) as $idx => $cat) {
                $key = ':cat_' . $idx;
                $catPlaceholders[] = $key;
                $params[$key] = trim((string) $cat);
            }
            if ($catPlaceholders) {
                $where[] = 'a.category IN (' . implode(', ', $catPlaceholders) . ')';
            }
        }

        if (!empty($filters['statuses']) && is_array($filters['statuses'])) {
            $statusClauses = [];
            foreach ($filters['statuses'] as $st) {
                if ($st === 'ongoing') {
                    $statusClauses[] = "(a.status = 'active' AND a.start_time <= NOW() AND a.end_time > NOW())";
                } elseif ($st === 'upcoming') {
                    $statusClauses[] = "(a.status = 'active' AND a.start_time > NOW())";
                } elseif ($st === 'closed') {
                    $statusClauses[] = "(a.status = 'closed' OR a.end_time <= NOW())";
                }
            }
            if ($statusClauses) {
                $where[] = '(' . implode(' OR ', $statusClauses) . ')';
            }
        }

        $having = [];
        if (isset($filters['min_price']) && $filters['min_price'] !== '' && is_numeric($filters['min_price'])) {
            $having[] = 'current_bid >= :min_price';
            $params[':min_price'] = (float) $filters['min_price'];
        }
        if (isset($filters['max_price']) && $filters['max_price'] !== '' && is_numeric($filters['max_price'])) {
            $having[] = 'current_bid <= :max_price';
            $params[':max_price'] = (float) $filters['max_price'];
        }

        $sort = (string) ($filters['sort'] ?? 'ending-soon');
        $orderBy = match ($sort) {
            'lowest-price' => 'current_bid ASC, a.end_time ASC',
            'highest-price' => 'current_bid DESC, a.end_time ASC',
            'most-popular' => 'unique_bidders DESC, total_bids DESC, a.end_time ASC',
            default => "CASE WHEN a.status = 'active' AND a.start_time <= NOW() AND a.end_time > NOW() THEN 0 WHEN a.status = 'active' AND a.start_time > NOW() THEN 1 ELSE 2 END ASC, a.end_time ASC",
        };

        $sql = self::baseSelectSql()
            . ' WHERE ' . implode(' AND ', $where)
            . ' GROUP BY a.id'
            . ($having ? ' HAVING ' . implode(' AND ', $having) : '')
            . ' ORDER BY ' . $orderBy;

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        return array_map([self::class, 'hydrate'], $stmt->fetchAll());
    }

    public static function allForAdmin(): array
    {
        self::syncExpiredStatuses();
        $pdo = Database::getConnection();
        $sql = self::baseSelectSql() . ' GROUP BY a.id ORDER BY a.created_at DESC, a.id DESC';
        return array_map([self::class, 'hydrate'], $pdo->query($sql)->fetchAll());
    }

    public static function categories(): array
    {
        $pdo = Database::getConnection();
        $rows = $pdo->query('SELECT DISTINCT category FROM assets ORDER BY category ASC')->fetchAll();
        $cats = array_column($rows, 'category');
        $defaults = ['Elektronik', 'Furnitur', 'Perangkat Kerja', 'Aksesoris'];
        return array_values(array_unique(array_merge($defaults, $cats)));
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO assets (company_id, asset_code, title, category, description, specifications, images, open_bid, bid_increment, start_time, end_time, status)
             VALUES (:company_id, :asset_code, :title, :category, :description, :specifications, :images, :open_bid, :bid_increment, :start_time, :end_time, :status)'
        );
        $companyId = !empty($data['company_id']) ? (int) $data['company_id'] : null;
        $stmt->execute([
            ':company_id' => $companyId,
            ':asset_code' => trim((string) $data['asset_code']),
            ':title' => trim((string) $data['title']),
            ':category' => trim((string) $data['category']),
            ':description' => trim((string) $data['description']),
            ':specifications' => trim((string) ($data['specifications'] ?? '')) ?: null,
            ':images' => json_encode(array_values($data['images'] ?? []), JSON_UNESCAPED_SLASHES),
            ':open_bid' => (float) $data['open_bid'],
            ':bid_increment' => (float) $data['bid_increment'],
            ':start_time' => $data['start_time'],
            ':end_time' => $data['end_time'],
            ':status' => in_array($data['status'] ?? 'draft', ['draft', 'active', 'closed'], true) ? $data['status'] : 'draft',
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE assets SET
                company_id = :company_id,
                asset_code = :asset_code,
                title = :title,
                category = :category,
                description = :description,
                specifications = :specifications,
                images = :images,
                open_bid = :open_bid,
                bid_increment = :bid_increment,
                start_time = :start_time,
                end_time = :end_time,
                status = :status,
                closed_notified_at = CASE WHEN :reopen_status = \'active\' AND :reopen_end > NOW() THEN NULL ELSE closed_notified_at END,
                payment_deadline_at = CASE WHEN :reopen_status2 = \'active\' AND :reopen_end2 > NOW() THEN NULL ELSE payment_deadline_at END,
                payment_reminder_sent_at = CASE WHEN :reopen_status3 = \'active\' AND :reopen_end3 > NOW() THEN NULL ELSE payment_reminder_sent_at END
             WHERE id = :id'
        );
        $companyId = !empty($data['company_id']) ? (int) $data['company_id'] : null;
        $openBid = (float) $data['open_bid'];
        $cleanStatus = in_array($data['status'] ?? 'draft', ['draft', 'active', 'closed'], true) ? $data['status'] : 'draft';
        $stmt->execute([
            ':id' => $id,
            ':company_id' => $companyId,
            ':asset_code' => trim((string) $data['asset_code']),
            ':title' => trim((string) $data['title']),
            ':category' => trim((string) $data['category']),
            ':description' => trim((string) $data['description']),
            ':specifications' => trim((string) ($data['specifications'] ?? '')) ?: null,
            ':images' => json_encode(array_values($data['images'] ?? []), JSON_UNESCAPED_SLASHES),
            ':open_bid' => $openBid,
            ':bid_increment' => (float) $data['bid_increment'],
            ':start_time' => $data['start_time'],
            ':end_time' => $data['end_time'],
            ':status' => $cleanStatus,
            ':reopen_status' => $cleanStatus,
            ':reopen_end' => $data['end_time'],
            ':reopen_status2' => $cleanStatus,
            ':reopen_end2' => $data['end_time'],
            ':reopen_status3' => $cleanStatus,
            ':reopen_end3' => $data['end_time'],
        ]);

        if ($cleanStatus === 'active' && strtotime($data['end_time']) > time()) {
            $pdo->prepare('UPDATE biddings SET is_forfeited = 0 WHERE asset_id = :id')->execute([':id' => $id]);
        }

        // Invalidate any stale bids below the new open_bid and re-sync is_highest
        $delStale = $pdo->prepare('DELETE FROM biddings WHERE asset_id = :id AND bid_amount < :open_bid');
        $delStale->execute([':id' => $id, ':open_bid' => $openBid]);
        if ($delStale->rowCount() > 0) {
            $pdo->prepare('UPDATE biddings SET is_highest = 0 WHERE asset_id = :id')->execute([':id' => $id]);
            $topRem = $pdo->prepare('SELECT id FROM biddings WHERE asset_id = :id ORDER BY bid_amount DESC, id DESC LIMIT 1');
            $topRem->execute([':id' => $id]);
            $topRow = $topRem->fetch();
            if ($topRow) {
                $pdo->prepare('UPDATE biddings SET is_highest = 1 WHERE id = :bid_id')->execute([':bid_id' => (int) $topRow['id']]);
            }
        }
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM assets WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    public static function closeAuction(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare("UPDATE assets SET status = 'closed' WHERE id = :id");
        $stmt->execute([':id' => $id]);
        Mailer::dispatchAuctionClosureEmails($id);
    }

    private static function baseSelectSql(): string
    {
        return "
            SELECT
                a.*,
                MAX(c.name) AS company_name,
                MAX(c.bank_name) AS bank_name,
                MAX(c.account_number) AS account_number,
                MAX(c.account_holder) AS account_holder,
                MAX(ap.id) AS payment_id,
                MAX(ap.status) AS payment_status,
                MAX(ap.proof_image) AS payment_proof_image,
                MAX(ap.uploaded_at) AS payment_uploaded_at,
                UNIX_TIMESTAMP(NOW()) AS server_ts,
                UNIX_TIMESTAMP(a.start_time) AS start_ts,
                UNIX_TIMESTAMP(a.end_time) AS end_ts,
                COALESCE(MAX(CASE WHEN b.is_highest = 1 AND b.bid_amount >= a.open_bid THEN b.bid_amount END), a.open_bid) AS current_bid,
                MAX(CASE WHEN b.is_highest = 1 THEN b.user_id END) AS top_bidder_id,
                MAX(CASE WHEN b.is_highest = 1 THEN u.full_name END) AS top_bidder_name,
                MAX(CASE WHEN b.is_highest = 1 THEN u.department END) AS top_bidder_dept,
                MAX(CASE WHEN b.is_highest = 1 THEN u.nip END) AS top_bidder_nip,
                MAX(CASE WHEN b.is_highest = 1 THEN u.phone END) AS top_bidder_phone,
                MAX(CASE WHEN b.is_highest = 1 THEN u.email END) AS top_bidder_email,
                COUNT(DISTINCT b.user_id) AS unique_bidders,
                COUNT(b.id) AS total_bids
            FROM assets a
            LEFT JOIN companies c ON c.id = a.company_id
            LEFT JOIN auction_payments ap ON ap.asset_id = a.id
            LEFT JOIN biddings b ON b.asset_id = a.id AND b.is_forfeited = 0
            LEFT JOIN users u ON u.id = b.user_id
        ";
    }

    private static function hydrate(array $row): array
    {
        $images = json_decode((string) ($row['images'] ?? '[]'), true);
        if (!is_array($images)) {
            $images = [];
        }

        $serverTs = (int) ($row['server_ts'] ?? time());
        $startTs = (int) ($row['start_ts'] ?? 0);
        $endTs = (int) ($row['end_ts'] ?? 0);

        $phase = 'closed';
        if ($row['status'] === 'draft') {
            $phase = 'draft';
        } elseif ($row['status'] === 'active' && $endTs > $serverTs) {
            $phase = $startTs > $serverTs ? 'upcoming' : 'ongoing';
        }

        $remainingSeconds = max(0, $endTs - $serverTs);
        $openBid = (float) $row['open_bid'];
        $rawCurrentBid = (float) $row['current_bid'];
        $hasBids = ((int) ($row['total_bids'] ?? 0)) > 0 && $rawCurrentBid >= $openBid;
        $currentBid = $hasBids ? max($openBid, $rawCurrentBid) : $openBid;
        $increment = (float) $row['bid_increment'];

        $row['id'] = (int) $row['id'];
        $row['images_list'] = $images;
        $row['open_bid'] = $openBid;
        $row['bid_increment'] = $increment;
        $row['current_bid'] = $currentBid;
        $row['has_bids'] = $hasBids;
        $row['next_min_bid'] = $hasBids ? ($currentBid + $increment) : $openBid;
        $row['unique_bidders'] = (int) ($row['unique_bidders'] ?? 0);
        $row['total_bids'] = (int) ($row['total_bids'] ?? 0);
        $row['phase'] = $phase;
        $row['remaining_seconds'] = $remainingSeconds;
        $row['is_urgent'] = ($phase === 'ongoing' && $remainingSeconds > 0 && $remainingSeconds < 3600);

        return $row;
    }
}

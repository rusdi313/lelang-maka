<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class AssetModel
{
    public static function syncExpiredStatuses(): void
    {
        $pdo = Database::getConnection();
        $pdo->exec("UPDATE assets SET status = 'closed' WHERE status = 'active' AND end_time <= NOW()");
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

    public static function catalog(array $filters = []): array
    {
        self::syncExpiredStatuses();
        $pdo = Database::getConnection();

        $where = ["a.status <> 'draft'"];
        $params = [];

        $search = trim((string) ($filters['search'] ?? ''));
        if ($search !== '') {
            $where[] = '(a.title LIKE :q1 OR a.asset_code LIKE :q2 OR a.description LIKE :q3 OR a.category LIKE :q4)';
            $like = '%' . $search . '%';
            $params[':q1'] = $like;
            $params[':q2'] = $like;
            $params[':q3'] = $like;
            $params[':q4'] = $like;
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
            'INSERT INTO assets (asset_code, title, category, description, images, open_bid, bid_increment, start_time, end_time, status)
             VALUES (:asset_code, :title, :category, :description, :images, :open_bid, :bid_increment, :start_time, :end_time, :status)'
        );
        $stmt->execute([
            ':asset_code' => trim((string) $data['asset_code']),
            ':title' => trim((string) $data['title']),
            ':category' => trim((string) $data['category']),
            ':description' => trim((string) $data['description']),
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
                asset_code = :asset_code,
                title = :title,
                category = :category,
                description = :description,
                images = :images,
                open_bid = :open_bid,
                bid_increment = :bid_increment,
                start_time = :start_time,
                end_time = :end_time,
                status = :status
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':asset_code' => trim((string) $data['asset_code']),
            ':title' => trim((string) $data['title']),
            ':category' => trim((string) $data['category']),
            ':description' => trim((string) $data['description']),
            ':images' => json_encode(array_values($data['images'] ?? []), JSON_UNESCAPED_SLASHES),
            ':open_bid' => (float) $data['open_bid'],
            ':bid_increment' => (float) $data['bid_increment'],
            ':start_time' => $data['start_time'],
            ':end_time' => $data['end_time'],
            ':status' => in_array($data['status'] ?? 'draft', ['draft', 'active', 'closed'], true) ? $data['status'] : 'draft',
        ]);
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
    }

    private static function baseSelectSql(): string
    {
        return "
            SELECT
                a.*,
                UNIX_TIMESTAMP(NOW()) AS server_ts,
                UNIX_TIMESTAMP(a.start_time) AS start_ts,
                UNIX_TIMESTAMP(a.end_time) AS end_ts,
                COALESCE(MAX(CASE WHEN b.is_highest = 1 THEN b.bid_amount END), a.open_bid) AS current_bid,
                MAX(CASE WHEN b.is_highest = 1 THEN b.user_id END) AS top_bidder_id,
                MAX(CASE WHEN b.is_highest = 1 THEN u.full_name END) AS top_bidder_name,
                MAX(CASE WHEN b.is_highest = 1 THEN u.department END) AS top_bidder_dept,
                MAX(CASE WHEN b.is_highest = 1 THEN u.nip END) AS top_bidder_nip,
                MAX(CASE WHEN b.is_highest = 1 THEN u.phone END) AS top_bidder_phone,
                MAX(CASE WHEN b.is_highest = 1 THEN u.email END) AS top_bidder_email,
                COUNT(DISTINCT b.user_id) AS unique_bidders,
                COUNT(b.id) AS total_bids
            FROM assets a
            LEFT JOIN biddings b ON b.asset_id = a.id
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
        $hasBids = ((int) ($row['total_bids'] ?? 0)) > 0;
        $openBid = (float) $row['open_bid'];
        $currentBid = $hasBids ? (float) $row['current_bid'] : $openBid;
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

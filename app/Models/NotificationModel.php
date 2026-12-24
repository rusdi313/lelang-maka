<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class NotificationModel
{
    public static function create(
        int $userId,
        ?int $assetId,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): int {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO notifications (user_id, asset_id, type, title, message, action_url, is_read)
             VALUES (:user_id, :asset_id, :type, :title, :message, :action_url, 0)'
        );
        $stmt->execute([
            ':user_id' => $userId,
            ':asset_id' => $assetId,
            ':type' => $type,
            ':title' => $title,
            ':message' => $message,
            ':action_url' => $actionUrl,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function notifyRoles(
        array $roles,
        ?int $assetId,
        string $type,
        string $title,
        string $message,
        ?string $actionUrl = null
    ): void {
        if (empty($roles)) {
            return;
        }
        $pdo = Database::getConnection();
        $placeholders = implode(', ', array_fill(0, count($roles), '?'));
        $stmt = $pdo->prepare("SELECT id FROM users WHERE role IN ({$placeholders})");
        $stmt->execute(array_values($roles));
        $ids = $stmt->fetchAll(\PDO::FETCH_COLUMN);

        foreach ($ids as $uid) {
            self::create((int) $uid, $assetId, $type, $title, $message, $actionUrl);
        }
    }

    public static function forUser(int $userId, int $limit = 20, ?int $sinceId = null): array
    {
        $pdo = Database::getConnection();
        $sql = 'SELECT id, user_id, asset_id, type, title, message, action_url, is_read, created_at
                FROM notifications
                WHERE user_id = :uid';
        if ($sinceId !== null && $sinceId > 0) {
            $sql .= ' AND id > :since_id';
        }
        $sql .= ' ORDER BY id DESC LIMIT :lim';

        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':uid', $userId, \PDO::PARAM_INT);
        if ($sinceId !== null && $sinceId > 0) {
            $stmt->bindValue(':since_id', $sinceId, \PDO::PARAM_INT);
        }
        $stmt->bindValue(':lim', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public static function unreadCount(int $userId): int
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND is_read = 0');
        $stmt->execute([':uid' => $userId]);
        return (int) $stmt->fetchColumn();
    }

    public static function markRead(int $id, int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE id = :id AND user_id = :uid');
        $stmt->execute([':id' => $id, ':uid' => $userId]);
    }

    public static function markAllRead(int $userId): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('UPDATE notifications SET is_read = 1 WHERE user_id = :uid AND is_read = 0');
        $stmt->execute([':uid' => $userId]);
    }
}

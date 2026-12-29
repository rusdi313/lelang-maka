<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class UserModel
{
    public static function normalizeNip(string $raw): string
    {
        $s = str_replace(["\xC2\xA0", "\xE2\x80\x8B", "\xE2\x80\x8C", "\xE2\x80\x8D", "\xEF\xBB\xBF"], ' ', $raw);
        $s = trim($s, " \t\n\r\0\x0B");
        if (preg_match('/^=\s*"(.*)"$/s', $s, $m)) {
            $s = trim($m[1]);
        }
        $s = trim($s, " \t\n\r\0\x0B\"'");
        return $s;
    }

    public static function findByNip(string $nip): ?array
    {
        $clean = self::normalizeNip($nip);
        if ($clean === '') {
            return null;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE nip = :nip LIMIT 1');
        $stmt->execute([':nip' => $clean]);
        $row = $stmt->fetch();
        if ($row) {
            return $row;
        }

        // Collation-safe fallback (matches hidden \r, \t, NBSP, zero-width, leading quotes, or ="..." wrappers)
        $stmt2 = $pdo->prepare('SELECT * FROM users WHERE nip LIKE :like_nip LIMIT 20');
        $stmt2->execute([':like_nip' => '%' . $clean . '%']);
        foreach ($stmt2->fetchAll() as $candidate) {
            if (self::normalizeNip((string) $candidate['nip']) === $clean) {
                return $candidate;
            }
        }
        return null;
    }

    public static function findAdminByIdentifier(string $identifier): ?array
    {
        $clean = self::normalizeNip($identifier);
        if ($clean === '') {
            return null;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT * FROM users
             WHERE role IN ('super_admin', 'admin_aset', 'admin_finance', 'admin')
               AND (nip = :id_nip OR email = :id_email OR full_name = :id_name)
             LIMIT 1"
        );
        $stmt->execute([':id_nip' => $clean, ':id_email' => $clean, ':id_name' => $clean]);
        $row = $stmt->fetch();
        if ($row) {
            return $row;
        }

        // Collation-safe fallback for CSV-imported NIP/email with hidden characters
        $like = '%' . $clean . '%';
        $stmt2 = $pdo->prepare(
            "SELECT * FROM users
             WHERE role IN ('super_admin', 'admin_aset', 'admin_finance', 'admin')
               AND (nip LIKE :l1 OR email LIKE :l2 OR full_name LIKE :l3)
             LIMIT 20"
        );
        $stmt2->execute([':l1' => $like, ':l2' => $like, ':l3' => $like]);
        $cleanLower = mb_strtolower($clean, 'UTF-8');
        foreach ($stmt2->fetchAll() as $candidate) {
            $cNip = mb_strtolower(self::normalizeNip((string) ($candidate['nip'] ?? '')), 'UTF-8');
            $cEmail = mb_strtolower(self::normalizeNip((string) ($candidate['email'] ?? '')), 'UTF-8');
            $cName = mb_strtolower(trim((string) ($candidate['full_name'] ?? '')), 'UTF-8');
            if ($cNip === $cleanLower || ($cEmail !== '' && $cEmail === $cleanLower) || $cName === $cleanLower) {
                return $candidate;
            }
        }
        return null;
    }

    public static function findById(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function all(?string $search = null): array
    {
        $pdo = Database::getConnection();
        if ($search !== null && trim($search) !== '') {
            $q = '%' . trim($search) . '%';
            $stmt = $pdo->prepare(
                'SELECT id, nip, full_name, department, email, phone, role,
                        (pin_hash IS NOT NULL AND pin_hash <> \'\') AS has_password,
                        created_at
                 FROM users
                 WHERE nip LIKE :q1 OR full_name LIKE :q2 OR department LIKE :q3 OR email LIKE :q4
                 ORDER BY role DESC, full_name ASC'
            );
            $stmt->execute([':q1' => $q, ':q2' => $q, ':q3' => $q, ':q4' => $q]);
            return $stmt->fetchAll();
        }

        return $pdo->query(
            'SELECT id, nip, full_name, department, email, phone, role,
                    (pin_hash IS NOT NULL AND pin_hash <> \'\') AS has_password,
                    created_at
             FROM users
             ORDER BY role DESC, full_name ASC'
        )->fetchAll();
    }

    public static function create(array $data): int
    {
        $pdo = Database::getConnection();
        $role = in_array($data['role'] ?? 'user', ['user', 'super_admin', 'admin_aset', 'admin_finance'], true)
            ? (string) $data['role']
            : 'user';
        $pinHash = null;
        if ($role !== 'user' && !empty($data['password'])) {
            $pinHash = password_hash((string) $data['password'], PASSWORD_BCRYPT);
        }
        $stmt = $pdo->prepare(
            'INSERT INTO users (nip, pin_hash, full_name, department, email, phone, role)
             VALUES (:nip, :pin_hash, :full_name, :department, :email, :phone, :role)'
        );
        $stmt->execute([
            ':nip' => self::normalizeNip((string) $data['nip']),
            ':pin_hash' => $pinHash,
            ':full_name' => trim((string) $data['full_name']),
            ':department' => trim((string) $data['department']),
            ':email' => !empty($data['email']) ? trim((string) $data['email']) : null,
            ':phone' => !empty($data['phone']) ? trim((string) $data['phone']) : null,
            ':role' => $role,
        ]);
        return (int) $pdo->lastInsertId();
    }

    public static function update(int $id, array $data): void
    {
        $pdo = Database::getConnection();
        $role = in_array($data['role'] ?? 'user', ['user', 'super_admin', 'admin_aset', 'admin_finance'], true)
            ? (string) $data['role']
            : 'user';
        $fields = [
            'nip = :nip',
            'full_name = :full_name',
            'department = :department',
            'email = :email',
            'phone = :phone',
            'role = :role',
        ];
        $params = [
            ':id' => $id,
            ':nip' => self::normalizeNip((string) $data['nip']),
            ':full_name' => trim((string) $data['full_name']),
            ':department' => trim((string) $data['department']),
            ':email' => !empty($data['email']) ? trim((string) $data['email']) : null,
            ':phone' => !empty($data['phone']) ? trim((string) $data['phone']) : null,
            ':role' => $role,
        ];

        if (!empty($data['password'])) {
            $fields[] = 'pin_hash = :pin_hash';
            $params[':pin_hash'] = password_hash((string) $data['password'], PASSWORD_BCRYPT);
        }

        $sql = 'UPDATE users SET ' . implode(', ', $fields) . ' WHERE id = :id';
        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
    }

    public static function delete(int $id): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('DELETE FROM users WHERE id = :id');
        $stmt->execute([':id' => $id]);
    }

    /**
     * Mirror-sync users from CSV without modifying existing users:
     * - NIP in CSV & not in DB -> inserted
     * - NIP in CSV & already in DB -> kept untouched
     * - NIP in DB & not in CSV -> deleted (except super_admin & active actor)
     */
    public static function syncFromCsv(array $rows, int $actorUserId = 0, ?\PDO $pdo = null): array
    {
        $csvMap = [];
        $skipped = 0;

        foreach ($rows as $row) {
            $nip = self::normalizeNip((string) ($row['nip'] ?? ''));
            $fullName = trim((string) ($row['full_name'] ?? ''));
            $department = trim((string) ($row['department'] ?? ''));
            if ($nip === '' || $fullName === '') {
                $skipped++;
                continue;
            }
            if ($department === '') {
                $department = '-';
            }
            $rawRole = strtolower(trim((string) ($row['role'] ?? 'user')));
            $role = in_array($rawRole, ['user', 'super_admin', 'admin_aset', 'admin_finance'], true)
                ? $rawRole
                : ($rawRole === 'admin' ? 'super_admin' : 'user');

            $key = mb_strtolower($nip, 'UTF-8');
            if (!isset($csvMap[$key])) {
                $csvMap[$key] = [
                    'nip' => $nip,
                    'full_name' => $fullName,
                    'department' => $department,
                    'email' => !empty($row['email']) ? trim((string) $row['email']) : null,
                    'phone' => !empty($row['phone']) ? trim((string) $row['phone']) : null,
                    'role' => $role,
                ];
            }
        }

        if (empty($csvMap)) {
            return ['added' => 0, 'kept' => 0, 'deleted' => 0, 'skipped' => $skipped];
        }

        $pdo = $pdo ?? Database::getConnection();
        $insertStmt = $pdo->prepare(
            'INSERT INTO users (nip, pin_hash, full_name, department, email, phone, role)
             VALUES (:nip, NULL, :full_name, :department, :email, :phone, :role)'
        );

        $added = 0;
        $kept = 0;
        $deleted = 0;

        $pdo->beginTransaction();
        try {
            $existingRows = $pdo->query('SELECT id, nip, role FROM users')->fetchAll();
            $existingKeys = [];
            $deleteIds = [];

            foreach ($existingRows as $er) {
                $key = mb_strtolower(trim((string) $er['nip']), 'UTF-8');
                $existingKeys[$key] = true;
                if (!isset($csvMap[$key])) {
                    $uid = (int) $er['id'];
                    if ((string) $er['role'] !== 'super_admin' && $uid !== $actorUserId) {
                        $deleteIds[] = $uid;
                    }
                }
            }

            foreach ($csvMap as $key => $item) {
                if (isset($existingKeys[$key])) {
                    $kept++;
                    continue;
                }
                $insertStmt->execute([
                    ':nip' => $item['nip'],
                    ':full_name' => $item['full_name'],
                    ':department' => $item['department'],
                    ':email' => $item['email'],
                    ':phone' => $item['phone'],
                    ':role' => $item['role'],
                ]);
                $added++;
            }

            foreach (array_chunk($deleteIds, 500) as $chunk) {
                $placeholders = implode(', ', array_fill(0, count($chunk), '?'));
                $delStmt = $pdo->prepare("DELETE FROM users WHERE id IN ({$placeholders})");
                $delStmt->execute($chunk);
                $deleted += $delStmt->rowCount();
            }

            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return [
            'added' => $added,
            'kept' => $kept,
            'deleted' => $deleted,
            'skipped' => $skipped,
        ];
    }

    public static function upsertFromCsv(array $rows): array
    {
        $res = self::syncFromCsv($rows);
        return [
            'imported' => $res['added'] + $res['kept'],
            'skipped' => $res['skipped'],
        ];
    }
}

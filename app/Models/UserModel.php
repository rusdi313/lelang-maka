<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class UserModel
{
    public static function findByNip(string $nip): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM users WHERE nip = :nip LIMIT 1');
        $stmt->execute([':nip' => trim($nip)]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function findAdminByIdentifier(string $identifier): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "SELECT * FROM users
             WHERE role IN ('super_admin', 'admin_aset', 'admin_finance', 'admin')
               AND (nip = :id_nip OR email = :id_email OR full_name = :id_name)
             LIMIT 1"
        );
        $clean = trim($identifier);
        $stmt->execute([':id_nip' => $clean, ':id_email' => $clean, ':id_name' => $clean]);
        $row = $stmt->fetch();
        return $row ?: null;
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
                'SELECT id, nip, full_name, department, email, phone, role, created_at
                 FROM users
                 WHERE nip LIKE :q1 OR full_name LIKE :q2 OR department LIKE :q3 OR email LIKE :q4
                 ORDER BY role DESC, full_name ASC'
            );
            $stmt->execute([':q1' => $q, ':q2' => $q, ':q3' => $q, ':q4' => $q]);
            return $stmt->fetchAll();
        }

        return $pdo->query(
            'SELECT id, nip, full_name, department, email, phone, role, created_at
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
            ':nip' => trim((string) $data['nip']),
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
            ':nip' => trim((string) $data['nip']),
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

    public static function upsertFromCsv(array $rows): array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'INSERT INTO users (nip, pin_hash, full_name, department, email, phone, role)
             VALUES (:nip, NULL, :full_name, :department, :email, :phone, :role)
             ON DUPLICATE KEY UPDATE
               full_name = VALUES(full_name),
               department = VALUES(department),
               email = COALESCE(VALUES(email), email),
               phone = COALESCE(VALUES(phone), phone)'
        );

        $imported = 0;
        $skipped = 0;
        $pdo->beginTransaction();
        try {
            foreach ($rows as $row) {
                $nip = trim((string) ($row['nip'] ?? ''));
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
                $stmt->execute([
                    ':nip' => $nip,
                    ':full_name' => $fullName,
                    ':department' => $department,
                    ':email' => !empty($row['email']) ? trim((string) $row['email']) : null,
                    ':phone' => !empty($row['phone']) ? trim((string) $row['phone']) : null,
                    ':role' => $role,
                ]);
                $imported++;
            }
            $pdo->commit();
        } catch (\Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }

        return ['imported' => $imported, 'skipped' => $skipped];
    }
}

<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class CompanyModel
{
    public static function all(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query('SELECT * FROM companies ORDER BY id ASC')->fetchAll();
    }

    public static function find(int $id): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare('SELECT * FROM companies WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function updateBank(int $id, string $bankName, string $accountNumber, string $accountHolder): void
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE companies
             SET bank_name = :bank_name,
                 account_number = :account_number,
                 account_holder = :account_holder
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $id,
            ':bank_name' => trim($bankName),
            ':account_number' => trim($accountNumber),
            ':account_holder' => trim($accountHolder),
        ]);
    }
}

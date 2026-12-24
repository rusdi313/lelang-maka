<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Database;

class PaymentModel
{
    public static function findByAsset(int $assetId): ?array
    {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'SELECT p.*, c.name AS company_name, c.bank_name, c.account_number, c.account_holder,
                    u.full_name AS payer_name, u.nip AS payer_nip, u.department AS payer_dept
             FROM auction_payments p
             LEFT JOIN companies c ON c.id = p.company_id
             LEFT JOIN users u ON u.id = p.user_id
             WHERE p.asset_id = :asset_id
             LIMIT 1'
        );
        $stmt->execute([':asset_id' => $assetId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public static function allWithDetails(): array
    {
        $pdo = Database::getConnection();
        return $pdo->query(
            'SELECT p.*, a.asset_code, a.title AS asset_title, c.name AS company_name,
                    c.bank_name, c.account_number, c.account_holder,
                    u.full_name AS payer_name, u.nip AS payer_nip, u.department AS payer_dept,
                    v.full_name AS verifier_name
             FROM auction_payments p
             JOIN assets a ON a.id = p.asset_id
             LEFT JOIN companies c ON c.id = p.company_id
             LEFT JOIN users u ON u.id = p.user_id
             LEFT JOIN users v ON v.id = p.verified_by
             ORDER BY p.uploaded_at DESC'
        )->fetchAll();
    }

    public static function upsertProof(
        int $assetId,
        int $userId,
        ?int $companyId,
        float $amount,
        string $proofImage,
        string $notes = ''
    ): int {
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            "INSERT INTO auction_payments (asset_id, user_id, company_id, amount, proof_image, notes, status, uploaded_at, verified_by, verified_at)
             VALUES (:asset_id, :user_id, :company_id, :amount, :proof_image, :notes, 'pending_verification', NOW(), NULL, NULL)
             ON DUPLICATE KEY UPDATE
               user_id = VALUES(user_id),
               company_id = VALUES(company_id),
               amount = VALUES(amount),
               proof_image = VALUES(proof_image),
               notes = VALUES(notes),
               status = 'pending_verification',
               uploaded_at = NOW(),
               verified_by = NULL,
               verified_at = NULL"
        );
        $stmt->execute([
            ':asset_id' => $assetId,
            ':user_id' => $userId,
            ':company_id' => $companyId,
            ':amount' => $amount,
            ':proof_image' => $proofImage,
            ':notes' => trim($notes),
        ]);

        $row = self::findByAsset($assetId);
        return (int) ($row['id'] ?? $pdo->lastInsertId());
    }

    public static function verify(int $paymentId, int $verifierId, string $status): void
    {
        if (!in_array($status, ['verified', 'rejected'], true)) {
            return;
        }
        $pdo = Database::getConnection();
        $stmt = $pdo->prepare(
            'UPDATE auction_payments
             SET status = :status, verified_by = :verified_by, verified_at = NOW()
             WHERE id = :id'
        );
        $stmt->execute([
            ':id' => $paymentId,
            ':status' => $status,
            ':verified_by' => $verifierId,
        ]);
    }
}

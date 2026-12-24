<?php
declare(strict_types=1);

/**
 * Idempotent v2 database migration for lelang.maka.id
 * Upgrades existing databases (local or cPanel) without dropping existing data.
 * Usage: php database/migrate_v2.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$config = require __DIR__ . '/../config/app.php';
$db = $config['db'];

$dsn = sprintf('mysql:host=%s;port=%s;dbname=%s;charset=%s', $db['host'], $db['port'], $db['name'], $db['charset']);
$pdo = new PDO($dsn, $db['user'], $db['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);

// 1. Create companies table
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `companies` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `name` VARCHAR(150) NOT NULL,
      `bank_name` VARCHAR(100) NOT NULL DEFAULT 'BCA',
      `account_number` VARCHAR(80) NOT NULL DEFAULT '-',
      `account_holder` VARCHAR(150) NOT NULL DEFAULT '',
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_companies_name` (`name`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$companies = [
    [1, 'PT Makna Angan Karya Andanu', 'BCA', '5410-1122-001', 'PT Makna Angan Karya Andanu'],
    [2, 'PT Berangan Ragam Rasa', 'BCA', '5410-1122-002', 'PT Berangan Ragam Rasa'],
    [3, 'PT Ryouri Karya Futago', 'Mandiri', '1240-0088-003', 'PT Ryouri Karya Futago'],
    [4, 'PT Karya Tetangga Tuku', 'BCA', '5410-1122-004', 'PT Karya Tetangga Tuku'],
    [5, 'PT Sajian Untaian Karya Alam', 'Mandiri', '1240-0088-005', 'PT Sajian Untaian Karya Alam'],
    [6, 'PT Selaras Karya Angan Langkah', 'BCA', '5410-1122-006', 'PT Selaras Karya Angan Langkah'],
];
$compStmt = $pdo->prepare(
    "INSERT INTO `companies` (`id`, `name`, `bank_name`, `account_number`, `account_holder`)
     VALUES (?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE `name` = VALUES(`name`)"
);
foreach ($companies as $c) {
    $compStmt->execute($c);
}

// 2. Upgrade users.role ENUM safely & seed fixed role accounts
$colRole = $pdo->query("SHOW COLUMNS FROM `users` LIKE 'role'")->fetch();
$typeStr = (string) ($colRole['Type'] ?? '');
if (!str_contains($typeStr, 'admin_finance')) {
    $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('user','admin','super_admin','admin_aset','admin_finance') NOT NULL DEFAULT 'user'");
    $pdo->exec("UPDATE `users` SET `role` = 'super_admin' WHERE `role` = 'admin'");
    $pdo->exec("ALTER TABLE `users` MODIFY COLUMN `role` ENUM('user','super_admin','admin_aset','admin_finance') NOT NULL DEFAULT 'user'");
}

$defaultAdminHash = '$2y$10$.2OrZ9uvWpwYlFUvYbvjvOuM1kHwFd6jcdj7kFSFdvA8aSChAFcNC';
$pdo->exec("UPDATE `users` SET `department` = 'Engineering' WHERE `nip` = '20240819' AND `department` = 'IT Dept'");
$pdo->exec("UPDATE `users` SET `full_name` = 'Super Admin', `department` = 'General Affairs' WHERE `nip` = 'ADMIN001'");

$seedAdmins = [
    ['ADMIN001', $defaultAdminHash, 'Super Admin', 'General Affairs', 'admin@maka.id', '081200000001', 'super_admin'],
    ['ASET001', $defaultAdminHash, 'Sahril', 'General Affairs', 'sahril@maka.id', '081200000011', 'admin_aset'],
    ['ASET002', $defaultAdminHash, 'Niar', 'General Affairs', 'niar@maka.id', '081200000012', 'admin_aset'],
    ['ASET003', $defaultAdminHash, 'Rini', 'General Affairs', 'rini@maka.id', '081200000013', 'admin_aset'],
    ['ASET004', $defaultAdminHash, 'Marcel', 'General Affairs', 'marcel@maka.id', '081200000014', 'admin_aset'],
    ['FIN001', $defaultAdminHash, 'Rinto', 'Finance', 'rinto@maka.id', '081200000021', 'admin_finance'],
    ['FIN002', $defaultAdminHash, 'Rayi', 'Finance', 'rayi@maka.id', '081200000022', 'admin_finance'],
    ['FIN003', $defaultAdminHash, 'Retha', 'Finance', 'retha@maka.id', '081200000023', 'admin_finance'],
    ['FIN004', $defaultAdminHash, 'Bayu', 'Finance', 'bayu@maka.id', '081200000024', 'admin_finance'],
];
$uStmt = $pdo->prepare(
    "INSERT INTO `users` (`nip`, `pin_hash`, `full_name`, `department`, `email`, `phone`, `role`)
     VALUES (?, ?, ?, ?, ?, ?, ?)
     ON DUPLICATE KEY UPDATE
       `full_name` = VALUES(`full_name`),
       `department` = VALUES(`department`),
       `email` = VALUES(`email`),
       `role` = VALUES(`role`)"
);
foreach ($seedAdmins as $u) {
    $uStmt->execute($u);
}

// 3. Upgrade assets table (company_id, closed_notified_at)
$assetCols = array_column($pdo->query("SHOW COLUMNS FROM `assets`")->fetchAll(), 'Field');
if (!in_array('company_id', $assetCols, true)) {
    $pdo->exec("ALTER TABLE `assets` ADD COLUMN `company_id` INT NULL DEFAULT NULL AFTER `id`");
    $pdo->exec("ALTER TABLE `assets` ADD KEY `idx_assets_company` (`company_id`)");
    $pdo->exec("ALTER TABLE `assets` ADD CONSTRAINT `fk_assets_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL ON UPDATE CASCADE");
}
if (!in_array('closed_notified_at', $assetCols, true)) {
    $pdo->exec("ALTER TABLE `assets` ADD COLUMN `closed_notified_at` DATETIME NULL DEFAULT NULL AFTER `status`");
}
if (!in_array('specifications', $assetCols, true)) {
    $pdo->exec("ALTER TABLE `assets` ADD COLUMN `specifications` TEXT NULL DEFAULT NULL AFTER `description`");
}

// Map existing seed assets without company_id to the 6 companies & clean GA text
$assetCompMap = [
    'AST-2026-089' => 1,
    'AST-2026-092' => 2,
    'AST-2026-094' => 3,
    'AST-2026-097' => 4,
    'AST-2026-101' => 5,
    'AST-2026-104' => 6,
    'AST-2026-108' => 1,
    'AST-2026-112' => 4,
];
$mapStmt = $pdo->prepare("UPDATE `assets` SET `company_id` = ? WHERE `asset_code` = ? AND `company_id` IS NULL");
foreach ($assetCompMap as $code => $cid) {
    $mapStmt->execute([$cid, $code]);
}
$pdo->exec("UPDATE `assets` SET `company_id` = 1 WHERE `company_id` IS NULL");
$pdo->exec("UPDATE `assets` SET `description` = REPLACE(`description`, 'tim IT Operations', 'tim GA')");

// 4. Create auction_payments, notifications, email_logs
$pdo->exec("
    CREATE TABLE IF NOT EXISTS `auction_payments` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `asset_id` INT NOT NULL,
      `user_id` INT NOT NULL,
      `company_id` INT NULL DEFAULT NULL,
      `amount` DECIMAL(15, 2) NOT NULL,
      `proof_image` VARCHAR(255) NOT NULL,
      `notes` TEXT NULL DEFAULT NULL,
      `status` ENUM('pending_verification', 'verified', 'rejected') NOT NULL DEFAULT 'pending_verification',
      `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
      `verified_by` INT NULL DEFAULT NULL,
      `verified_at` DATETIME NULL DEFAULT NULL,
      PRIMARY KEY (`id`),
      UNIQUE KEY `uq_payments_asset` (`asset_id`),
      KEY `idx_payments_user` (`user_id`),
      KEY `idx_payments_status` (`status`),
      CONSTRAINT `fk_payments_asset` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT `fk_payments_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
      CONSTRAINT `fk_payments_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `notifications` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `user_id` INT NOT NULL,
      `asset_id` INT NULL DEFAULT NULL,
      `type` VARCHAR(40) NOT NULL,
      `title` VARCHAR(160) NOT NULL,
      `message` TEXT NOT NULL,
      `action_url` VARCHAR(255) NULL DEFAULT NULL,
      `is_read` TINYINT(1) NOT NULL DEFAULT 0,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_notifications_user_read` (`user_id`, `is_read`, `created_at`),
      KEY `idx_notifications_asset` (`asset_id`),
      CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

$pdo->exec("
    CREATE TABLE IF NOT EXISTS `email_logs` (
      `id` INT NOT NULL AUTO_INCREMENT,
      `asset_id` INT NULL DEFAULT NULL,
      `user_id` INT NULL DEFAULT NULL,
      `recipient_email` VARCHAR(150) NOT NULL,
      `recipient_name` VARCHAR(120) NOT NULL DEFAULT '',
      `email_type` VARCHAR(40) NOT NULL,
      `subject` VARCHAR(200) NOT NULL,
      `body_html` MEDIUMTEXT NOT NULL,
      `delivery_status` VARCHAR(40) NOT NULL DEFAULT 'logged',
      `error_message` TEXT NULL DEFAULT NULL,
      `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
      PRIMARY KEY (`id`),
      KEY `idx_email_logs_asset` (`asset_id`),
      KEY `idx_email_logs_type` (`email_type`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
");

// 3. Ensure payment deadline & forfeit columns exist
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

echo "Migration v2 completed successfully on database '{$db['name']}'.\n";

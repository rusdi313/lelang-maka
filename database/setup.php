<?php
declare(strict_types=1);

/**
 * CLI / First-time database installer for lelang.maka.id
 * Usage: php database/setup.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$config = require __DIR__ . '/../config/app.php';
$db = $config['db'];

$dsn = sprintf('mysql:host=%s;port=%s;charset=%s', $db['host'], $db['port'], $db['charset']);
$pdo = new PDO($dsn, $db['user'], $db['pass'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::MYSQL_ATTR_MULTI_STATEMENTS => true,
]);

$schemaSql = file_get_contents(__DIR__ . '/schema.sql');
$seedSql = file_get_contents(__DIR__ . '/seed.sql');

$pdo->exec($schemaSql);
$pdo->exec($seedSql);

echo "Database '{$db['name']}' initialized and seeded successfully.\n";

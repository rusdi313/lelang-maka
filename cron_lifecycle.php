<?php
declare(strict_types=1);

/**
 * Scheduled lifecycle runner for expired auctions, H-1 payment reminders,
 * and 3-working-day automatic handover to the 2nd highest bidder.
 * Usage (CLI / cPanel Cron): php cron_lifecycle.php
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI only');
}

$config = require __DIR__ . '/config/app.php';
date_default_timezone_set($config['timezone']);

spl_autoload_register(function (string $class): void {
    $prefix = 'App\\';
    if (!str_starts_with($class, $prefix)) {
        return;
    }
    $relative = substr($class, strlen($prefix));
    $file = __DIR__ . '/app/' . str_replace('\\', '/', $relative) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

\App\Models\AssetModel::syncExpiredStatuses();
echo '[' . date('Y-m-d H:i:s') . "] Lifecycle sync completed.\n";

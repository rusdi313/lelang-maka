<?php
declare(strict_types=1);

// Support PHP built-in web server for static uploads
if (PHP_SAPI === 'cli-server') {
    $reqPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
    $fullPath = __DIR__ . $reqPath;
    if (str_starts_with($reqPath, '/uploads/') && is_file($fullPath)) {
        return false;
    }
}

$config = require __DIR__ . '/config/app.php';
date_default_timezone_set($config['timezone']);

// Simple PSR-4 autoloader for App\*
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

use App\Controllers\AdminController;
use App\Controllers\AuctionController;
use App\Controllers\AuthController;
use App\Core\Auth;
use App\Core\View;

Auth::startSession();

$method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
$rawUri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';

// Normalize path when deployed in a subdirectory (e.g., /lelang-maka)
if (PHP_SAPI !== 'cli-server') {
    $scriptDir = rtrim(str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '')), '/');
    if ($scriptDir !== '' && $scriptDir !== '/' && str_starts_with($rawUri, $scriptDir)) {
        $rawUri = substr($rawUri, strlen($scriptDir)) ?: '/';
    }
}
$path = '/' . trim($rawUri, '/');
if ($path === '') {
    $path = '/';
}

// Route Dispatch
if ($path === '/' && $method === 'GET') {
    (new AuctionController())->index();
    exit;
}
if ($path === '/katalog' && $method === 'GET') {
    (new AuctionController())->katalog();
    exit;
}
if ($path === '/bid-saya' && $method === 'GET') {
    (new AuctionController())->myBidsPage();
    exit;
}
if ($path === '/api/my-bids' && $method === 'GET') {
    (new AuctionController())->myBidsApi();
    exit;
}

if ($path === '/login' && $method === 'GET') {
    (new AuthController())->showLogin();
    exit;
}
if ($path === '/login' && $method === 'POST') {
    (new AuthController())->handleLogin();
    exit;
}
if ($path === '/logout' && $method === 'POST') {
    (new AuthController())->logout();
    exit;
}

if ($path === '/admin/login' && $method === 'GET') {
    (new AuthController())->showAdminLogin();
    exit;
}
if ($path === '/admin/login' && $method === 'POST') {
    (new AuthController())->handleAdminLogin();
    exit;
}

if (preg_match('#^/lelang/([^/]+)$#', $path, $matches) && $method === 'GET') {
    (new AuctionController())->show(urldecode($matches[1]));
    exit;
}

if ($path === '/api/assets' && $method === 'GET') {
    (new AuctionController())->catalogApi();
    exit;
}
if (preg_match('#^/api/assets/([^/]+)/live$#', $path, $matches) && $method === 'GET') {
    (new AuctionController())->liveApi(urldecode($matches[1]));
    exit;
}
if ($path === '/api/bids' && $method === 'POST') {
    (new AuctionController())->placeBidApi();
    exit;
}
if ($path === '/api/accept-rules' && $method === 'POST') {
    (new AuctionController())->acceptRulesApi();
    exit;
}
if ($path === '/api/notifications' && $method === 'GET') {
    (new AuctionController())->notificationsApi();
    exit;
}
if ($path === '/api/notifications/read' && $method === 'POST') {
    (new AuctionController())->markNotificationsReadApi();
    exit;
}
if (preg_match('#^/pembayaran/([^/]+)$#', $path, $matches) && $method === 'GET') {
    (new AuctionController())->paymentPage(urldecode($matches[1]));
    exit;
}
if (preg_match('#^/pembayaran/([^/]+)/upload$#', $path, $matches) && $method === 'POST') {
    (new AuctionController())->uploadPaymentProof(urldecode($matches[1]));
    exit;
}

// Admin Routes
if ($path === '/admin' && $method === 'GET') {
    (new AdminController())->index();
    exit;
}
if ($path === '/admin/finance/company/save' && $method === 'POST') {
    (new AdminController())->saveCompanyBank();
    exit;
}
if ($path === '/admin/finance/payment/verify' && $method === 'POST') {
    (new AdminController())->verifyPayment();
    exit;
}
if ($path === '/admin/notifications/read' && $method === 'POST') {
    (new AdminController())->markAdminNotificationsRead();
    exit;
}
if ($path === '/admin/cms' && $method === 'POST') {
    (new AdminController())->saveCms();
    exit;
}
if ($path === '/admin/assets/save' && $method === 'POST') {
    (new AdminController())->saveAsset();
    exit;
}
if ($path === '/admin/assets/delete' && $method === 'POST') {
    (new AdminController())->deleteAsset();
    exit;
}
if ($path === '/admin/assets/close' && $method === 'POST') {
    (new AdminController())->closeAsset();
    exit;
}
if ($path === '/admin/bids/void' && $method === 'POST') {
    (new AdminController())->voidBid();
    exit;
}
if ($path === '/admin/users/save' && $method === 'POST') {
    (new AdminController())->saveUser();
    exit;
}
if ($path === '/admin/users/delete' && $method === 'POST') {
    (new AdminController())->deleteUser();
    exit;
}
if ($path === '/admin/users/import' && $method === 'POST') {
    (new AdminController())->importUsersCsv();
    exit;
}
if ($path === '/admin/export' && $method === 'GET') {
    (new AdminController())->exportReport();
    exit;
}

http_response_code(404);
View::render('errors/404');

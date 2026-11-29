<?php

declare(strict_types=1);

/**
 * RewardBox – Smart Customer Loyalty Rewards System
 * Front Controller (Single Entry Point)
 */

// 1. Bootstrap the application (Autoloader, Constants, Helpers, Env, Session)
require_once __DIR__ . '/../src/bootstrap.php';

use RewardBox\Controllers\Admin\AuditLogController as AdminAuditLogController;
use RewardBox\Controllers\Admin\BatchController as AdminBatchController;
use RewardBox\Controllers\Admin\DashboardController as AdminDashboardController;
use RewardBox\Controllers\Admin\FraudController as AdminFraudController;
use RewardBox\Controllers\Admin\ProductController as AdminProductController;
use RewardBox\Controllers\Admin\RedemptionController as AdminRedemptionController;
use RewardBox\Controllers\Admin\RewardController as AdminRewardController;
use RewardBox\Controllers\AuthController;
use RewardBox\Controllers\Customer\ClaimController;
use RewardBox\Controllers\Customer\DashboardController as CustomerDashboardController;
use RewardBox\Controllers\Customer\HistoryController;
use RewardBox\Controllers\Customer\RedemptionHistoryController as CustomerRedemptionController;
use RewardBox\Controllers\Customer\StoreController as CustomerStoreController;
use RewardBox\Core\Config;
use RewardBox\Core\Database;
use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Router;
use RewardBox\Core\View;
use RewardBox\Middleware\AuthMiddleware;
use RewardBox\Middleware\CsrfMiddleware;
use RewardBox\Middleware\GuestMiddleware;

// 2. Instantiate Request and Router
$request = new Request();
$router  = new Router();

// =====================================================================
// 3. Register Application Routes
// =====================================================================

/**
 * Public Informational Routes
 */
$router->get('/', function (Request $req) {
    $html = View::render('home/index', [
        'title'     => 'RewardBox – Loyalty System Overview',
        'activeNav' => 'home',
    ], 'base');

    return Response::html($html);
});

$router->get('/health', function (Request $req) {
    $dbCheck = Database::checkConnection();

    $data = [
        'title'     => 'System Health – RewardBox',
        'activeNav' => 'health',
        'app' => [
            'name'     => Config::get('app.name', 'RewardBox'),
            'env'      => Config::get('app.env', 'development'),
            'debug'    => Config::get('app.debug', true),
            'timezone' => Config::get('app.timezone', 'UTC'),
        ],
        'php' => [
            'version' => PHP_VERSION,
        ],
        'session' => [
            'lifetime' => Config::get('app.session.lifetime', 1800),
        ],
        'database' => [
            'connected' => $dbCheck['connected'],
            'database'  => $dbCheck['database'],
            'host'      => Config::get('database.host', '127.0.0.1'),
            'port'      => Config::get('database.port', 3306),
            'version'   => $dbCheck['version'],
            'error'     => $dbCheck['error'],
        ],
    ];

    $html = View::render('health/index', $data, 'base');
    return Response::html($html);
});

$router->get('/api/health', function (Request $req) {
    $dbCheck = Database::checkConnection();

    return Response::json([
        'status'    => $dbCheck['connected'] ? 'healthy' : 'degraded',
        'timestamp' => date('c'),
        'app' => [
            'name'        => Config::get('app.name', 'RewardBox'),
            'environment' => Config::get('app.env', 'development'),
            'version'     => '1.5.0-phase6',
        ],
        'runtime' => [
            'php_version' => PHP_VERSION,
            'os'          => PHP_OS_FAMILY,
        ],
        'database' => [
            'connected' => $dbCheck['connected'],
            'database'  => $dbCheck['database'],
            'version'   => $dbCheck['version'],
            'error'     => $dbCheck['error'],
        ],
    ], $dbCheck['connected'] ? 200 : 503);
});

/**
 * Authentication Routes (Phase 2)
 */
// Guest login
$router->get('/login', [AuthController::class, 'showLogin'], [GuestMiddleware::class]);
$router->post('/login', [AuthController::class, 'processLogin'], [CsrfMiddleware::class]);

// Guest registration
$router->get('/register', [AuthController::class, 'showRegister'], [GuestMiddleware::class]);
$router->post('/register', [AuthController::class, 'processRegister'], [CsrfMiddleware::class]);

// Logout
$router->post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class]);
$router->get('/logout', [AuthController::class, 'logout']);

/**
 * Customer Routes (Phase 2, 4, 5)
 */
$router->get('/customer/dashboard', [CustomerDashboardController::class, 'index'], [AuthMiddleware::customer()]);
$router->get('/claim', [ClaimController::class, 'showClaim'], [AuthMiddleware::customer()]);
$router->post('/claim', [ClaimController::class, 'processClaim'], [AuthMiddleware::customer(), CsrfMiddleware::class]);
$router->get('/customer/history', [HistoryController::class, 'index'], [AuthMiddleware::customer()]);
$router->get('/rewards', [CustomerStoreController::class, 'index'], [AuthMiddleware::customer()]);
$router->post('/rewards/redeem', [CustomerStoreController::class, 'redeem'], [AuthMiddleware::customer(), CsrfMiddleware::class]);
$router->get('/customer/redemptions', [CustomerRedemptionController::class, 'index'], [AuthMiddleware::customer()]);

/**
 * Admin Routes: Dashboard (Phase 2)
 */
$router->get('/admin/dashboard', [AdminDashboardController::class, 'index'], [AuthMiddleware::admin()]);

/**
 * Admin Routes: Product Management (Phase 3)
 */
$router->get('/admin/products', [AdminProductController::class, 'index'], [AuthMiddleware::admin()]);
$router->get('/admin/products/create', [AdminProductController::class, 'create'], [AuthMiddleware::admin()]);
$router->post('/admin/products/create', [AdminProductController::class, 'store'], [AuthMiddleware::admin(), CsrfMiddleware::class]);
$router->get('/admin/products/edit', [AdminProductController::class, 'edit'], [AuthMiddleware::admin()]);
$router->post('/admin/products/edit', [AdminProductController::class, 'update'], [AuthMiddleware::admin(), CsrfMiddleware::class]);
$router->post('/admin/products/toggle-status', [AdminProductController::class, 'toggleStatus'], [AuthMiddleware::admin(), CsrfMiddleware::class]);

/**
 * Admin Routes: Code Batches & Packaging QR Export (Phase 3)
 */
$router->get('/admin/batches', [AdminBatchController::class, 'index'], [AuthMiddleware::admin()]);
$router->get('/admin/batches/create', [AdminBatchController::class, 'create'], [AuthMiddleware::admin()]);
$router->post('/admin/batches/create', [AdminBatchController::class, 'store'], [AuthMiddleware::admin(), CsrfMiddleware::class]);
$router->get('/admin/batches/view', [AdminBatchController::class, 'view'], [AuthMiddleware::admin()]);
$router->get('/admin/batches/export', [AdminBatchController::class, 'export'], [AuthMiddleware::admin()]);
$router->get('/admin/batches/download-csv', [AdminBatchController::class, 'downloadCsv'], [AuthMiddleware::admin()]);
$router->get('/admin/batches/print-packaging', [AdminBatchController::class, 'printPackaging'], [AuthMiddleware::admin()]);

/**
 * Admin Routes: Rewards Catalog Management (Phase 5)
 */
$router->get('/admin/rewards', [AdminRewardController::class, 'index'], [AuthMiddleware::admin()]);
$router->get('/admin/rewards/create', [AdminRewardController::class, 'create'], [AuthMiddleware::admin()]);
$router->post('/admin/rewards/create', [AdminRewardController::class, 'store'], [AuthMiddleware::admin(), CsrfMiddleware::class]);
$router->get('/admin/rewards/edit', [AdminRewardController::class, 'edit'], [AuthMiddleware::admin()]);
$router->post('/admin/rewards/edit', [AdminRewardController::class, 'update'], [AuthMiddleware::admin(), CsrfMiddleware::class]);
$router->post('/admin/rewards/toggle-status', [AdminRewardController::class, 'toggleStatus'], [AuthMiddleware::admin(), CsrfMiddleware::class]);

/**
 * Admin Routes: Redemptions Management (Phase 5)
 */
$router->get('/admin/redemptions', [AdminRedemptionController::class, 'index'], [AuthMiddleware::admin()]);
$router->get('/admin/redemptions/view', [AdminRedemptionController::class, 'view'], [AuthMiddleware::admin()]);
$router->post('/admin/redemptions/update-status', [AdminRedemptionController::class, 'updateStatus'], [AuthMiddleware::admin(), CsrfMiddleware::class]);

/**
 * Admin Routes: Fraud Monitoring & Audit Logs (Phase 6)
 */
$router->get('/admin/fraud', [AdminFraudController::class, 'index'], [AuthMiddleware::admin()]);
$router->post('/admin/fraud/unblock', [AdminFraudController::class, 'unblock'], [AuthMiddleware::admin(), CsrfMiddleware::class]);
$router->get('/admin/audit-logs', [AdminAuditLogController::class, 'index'], [AuthMiddleware::admin()]);

// =====================================================================
// 4. Dispatch the Request and send the Response
// =====================================================================
$response = $router->dispatch($request);
$response->send();

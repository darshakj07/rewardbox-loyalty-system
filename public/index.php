<?php

declare(strict_types=1);

/**
 * RewardBox – Smart Customer Loyalty Rewards System
 * Front Controller (Single Entry Point)
 */

// 1. Bootstrap the application (Autoloader, Constants, Helpers, Env, Session)
require_once __DIR__ . '/../src/bootstrap.php';

use RewardBox\Controllers\Admin\DashboardController as AdminDashboardController;
use RewardBox\Controllers\AuthController;
use RewardBox\Controllers\Customer\DashboardController as CustomerDashboardController;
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
            'version'     => '1.1.0-phase2',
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

// Logout (POST with CSRF protection, plus GET fallback)
$router->post('/logout', [AuthController::class, 'logout'], [CsrfMiddleware::class]);
$router->get('/logout', [AuthController::class, 'logout']);

/**
 * Protected Customer Routes (Phase 2)
 */
$router->get('/customer/dashboard', [CustomerDashboardController::class, 'index'], [AuthMiddleware::customer()]);

/**
 * Protected Admin Routes (Phase 2)
 */
$router->get('/admin/dashboard', [AdminDashboardController::class, 'index'], [AuthMiddleware::admin()]);

// =====================================================================
// 4. Dispatch the Request and send the Response
// =====================================================================
$response = $router->dispatch($request);
$response->send();

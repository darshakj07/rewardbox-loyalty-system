<?php

declare(strict_types=1);

/**
 * RewardBox – Smart Customer Loyalty Rewards System
 * Front Controller (Single Entry Point)
 */

// 1. Bootstrap the application (Autoloader, Constants, Env, Session)
require_once __DIR__ . '/../src/bootstrap.php';

use RewardBox\Core\Config;
use RewardBox\Core\Database;
use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Router;
use RewardBox\Core\View;

// 2. Instantiate Request and Router
$request = new Request();
$router  = new Router();

// 3. Register Phase 1 Routes

/**
 * Route: GET /
 * Purpose: Application Home & Phase 1 status overview
 */
$router->get('/', function (Request $req) {
    $html = View::render('home/index', [
        'title'     => 'RewardBox – Loyalty System Overview',
        'activeNav' => 'home',
    ], 'base');

    return Response::html($html);
});

/**
 * Route: GET /health
 * Purpose: Human-readable system health & database diagnostics page
 */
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

/**
 * Route: GET /api/health
 * Purpose: JSON health-check endpoint for automated monitors & testing
 */
$router->get('/api/health', function (Request $req) {
    $dbCheck = Database::checkConnection();

    return Response::json([
        'status'    => $dbCheck['connected'] ? 'healthy' : 'degraded',
        'timestamp' => date('c'),
        'app' => [
            'name'        => Config::get('app.name', 'RewardBox'),
            'environment' => Config::get('app.env', 'development'),
            'version'     => '1.0.0-phase1',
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

// 4. Dispatch the Request and send the Response
$response = $router->dispatch($request);
$response->send();

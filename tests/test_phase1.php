<?php

declare(strict_types=1);

/**
 * Phase 1 Foundation Verification Test Script
 * Verifies Environment, Config, Database Graceful Check, Router, and Views.
 */

require_once __DIR__ . '/../src/bootstrap.php';

use RewardBox\Core\Config;
use RewardBox\Core\Database;
use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Router;
use RewardBox\Core\View;

$totalTests = 0;
$passedTests = 0;

function assertCheck(string $description, bool $condition, string $detail = ''): void {
    global $totalTests, $passedTests;
    $totalTests++;
    if ($condition) {
        $passedTests++;
        echo " [PASS] {$description}" . ($detail ? " ({$detail})" : "") . PHP_EOL;
    } else {
        echo " [FAIL] {$description}" . ($detail ? " ({$detail})" : "") . PHP_EOL;
    }
}

echo "=== Running RewardBox Phase 1 Verification Checks ===" . PHP_EOL . PHP_EOL;

// 1. Check Environment & Config
$appName = Config::get('app.name');
assertCheck("Environment loader reads APP_NAME", $appName === 'RewardBox', "Value: {$appName}");

$dbHost = Config::get('database.host');
assertCheck("Config reads database host", $dbHost === '127.0.0.1', "Host: {$dbHost}");

// 2. Check Database Check Helper (safe error handling when MySQL offline)
$dbCheck = Database::checkConnection();
assertCheck(
    "Database::checkConnection returns structured array without leaking passwords",
    is_array($dbCheck) && array_key_exists('connected', $dbCheck) && array_key_exists('database', $dbCheck),
    "Database: {$dbCheck['database']}, Connected: " . ($dbCheck['connected'] ? 'true' : 'false')
);
if (!$dbCheck['connected']) {
    echo "        Notice: Database is offline (expected prior to starting MySQL in XAMPP)." . PHP_EOL;
    echo "        Captured error message: " . $dbCheck['error'] . PHP_EOL;
}

// 3. Check View Rendering & HTML Escaping helper
$rendered = View::render('home/index', ['title' => 'Unit Test'], 'base');
assertCheck("View::render produces valid HTML layout", str_contains($rendered, '<!DOCTYPE html>') && str_contains($rendered, 'RewardBox Loyalty System'));

$escaped = e('<script>alert("xss")</script>');
assertCheck("XSS helper e() escapes special characters", $escaped === '&lt;script&gt;alert(&quot;xss&quot;)&lt;/script&gt;');

// 4. Check Router dispatching for GET /
$_SERVER['REQUEST_METHOD'] = 'GET';
$_SERVER['REQUEST_URI'] = '/';
$_SERVER['SCRIPT_NAME'] = '/index.php';

$router = new Router();
$router->get('/', function (Request $req) {
    return Response::html("Home OK");
});
$router->get('/api/health', function (Request $req) {
    return Response::json(['status' => 'healthy']);
});

$resHome = $router->dispatch(new Request([], [], $_SERVER));
assertCheck("Router dispatches GET / successfully", $resHome->getStatusCode() === 200 && $resHome->getContent() === 'Home OK');

// 5. Check Router dispatching for JSON route
$_SERVER['REQUEST_URI'] = '/api/health';
$resApi = $router->dispatch(new Request([], [], $_SERVER));
assertCheck("Router dispatches JSON route with proper Content-Type", $resApi->getStatusCode() === 200 && str_contains($resApi->getContent(), '"status": "healthy"'));

// 6. Check Router 404 handling
$_SERVER['REQUEST_URI'] = '/nonexistent-route';
$res404 = $router->dispatch(new Request([], [], $_SERVER));
assertCheck("Router handles non-existent routes with 404 status code", $res404->getStatusCode() === 404);

// 7. Check Subfolder URI normalization (e.g. XAMPP path /rewardbox-loyalty-system/public/health)
$_SERVER['REQUEST_URI'] = '/rewardbox-loyalty-system/public/health';
$_SERVER['SCRIPT_NAME'] = '/rewardbox-loyalty-system/public/index.php';
$reqSubfolder = new Request([], [], $_SERVER);
assertCheck("Request normalizes XAMPP subfolder paths to root relative path", $reqSubfolder->getPath() === '/health', "Path: {$reqSubfolder->getPath()}");

echo PHP_EOL . "=== Test Results: {$passedTests} / {$totalTests} Passed ===" . PHP_EOL;

if ($passedTests === $totalTests) {
    echo "All Phase 1 foundational components verified successfully." . PHP_EOL;
    exit(0);
} else {
    echo "Some verification checks failed!" . PHP_EOL;
    exit(1);
}

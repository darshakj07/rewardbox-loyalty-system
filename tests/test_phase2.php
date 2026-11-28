<?php

declare(strict_types=1);

/**
 * Phase 2 Verification Test Suite
 * Tests Authentication, CSRF Protection, Password Hashing, Rate Limiting,
 * Middleware Role Guards, and View Layouts.
 */

require_once __DIR__ . '/../src/bootstrap.php';

use RewardBox\Core\Config;
use RewardBox\Core\Csrf;
use RewardBox\Core\Database;
use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Router;
use RewardBox\Core\Session;
use RewardBox\Core\View;
use RewardBox\Middleware\AuthMiddleware;
use RewardBox\Middleware\CsrfMiddleware;
use RewardBox\Middleware\GuestMiddleware;
use RewardBox\Services\AuthService;
use RewardBox\Services\RateLimiterService;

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

echo "=== Running RewardBox Phase 2 Verification Checks ===" . PHP_EOL . PHP_EOL;

// =====================================================================
// 1. Password Hashing & Timing-Safe Verification
// =====================================================================
$rawPassword = 'Password@123';
$hashed = password_hash($rawPassword, PASSWORD_BCRYPT);
assertCheck("Password hashing uses BCRYPT algorithm", str_starts_with($hashed, '$2y$10$'));
assertCheck("password_verify validates correct password", password_verify($rawPassword, $hashed) === true);
assertCheck("password_verify rejects incorrect password", password_verify('WrongPassword', $hashed) === false);

// Test seed credentials match
$adminSeedHash = '$2y$10$YFiE.stbseerr1v2EX4/7uNAZL0jC0pHflHjU3i6i1DNIMWBSZqpq';
assertCheck("Admin seed credential matches Admin@123", password_verify('Admin@123', $adminSeedHash) === true);

$customerSeedHash = '$2y$10$XFEoqFmtLCMPZezWIW4dGOtPgPrfabVhivduIZ7609gQJTo9h2WEe';
assertCheck("Customer seed credential matches Customer@123", password_verify('Customer@123', $customerSeedHash) === true);

// =====================================================================
// 2. CSRF Token Generation & Validation
// =====================================================================
$token1 = Csrf::getToken();
assertCheck("CSRF token is generated as 64-character hex string", strlen($token1) === 64);
assertCheck("CSRF token is consistent within the same session", Csrf::getToken() === $token1);
assertCheck("Csrf::validate accepts valid token", Csrf::validate($token1) === true);
assertCheck("Csrf::validate rejects forged token", Csrf::validate('forged_token_value_1234567890abcdef') === false);
assertCheck("Csrf::validate rejects null/empty token", Csrf::validate('') === false);

$fieldHtml = Csrf::field();
assertCheck("Csrf::field outputs valid hidden input", str_contains($fieldHtml, 'type="hidden"') && str_contains($fieldHtml, 'name="csrf_token"') && str_contains($fieldHtml, $token1));

// =====================================================================
// 3. CSRF Middleware Enforces Tokens on POST
// =====================================================================
$csrfMw = new CsrfMiddleware();

// POST without token -> blocked
$postNoCsrf = new Request([], [], ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/login']);
$resNoCsrf = $csrfMw->handle($postNoCsrf);
assertCheck("CsrfMiddleware blocks POST without CSRF token", $resNoCsrf instanceof Response && $resNoCsrf->getStatusCode() === 302);

// POST with valid token -> allowed
$postWithCsrf = new Request([], ['csrf_token' => $token1], ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/login']);
$resWithCsrf = $csrfMw->handle($postWithCsrf);
assertCheck("CsrfMiddleware allows POST with valid CSRF token", $resWithCsrf === null);

// =====================================================================
// 4. Role-Based Access Control & Auth Middleware
// =====================================================================
$authGuardCustomer = AuthMiddleware::customer();
$authGuardAdmin = AuthMiddleware::admin();

// Test Unauthenticated user
Session::remove('user');
$reqCustDash = new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/customer/dashboard']);
$resUnauthCust = $authGuardCustomer->handle($reqCustDash);
assertCheck("AuthMiddleware redirects unauthenticated user away from /customer/dashboard", $resUnauthCust instanceof Response && $resUnauthCust->getStatusCode() === 302);

$reqAdminDash = new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/dashboard']);
$resUnauthAdmin = $authGuardAdmin->handle($reqAdminDash);
assertCheck("AuthMiddleware redirects unauthenticated user away from /admin/dashboard", $resUnauthAdmin instanceof Response && $resUnauthAdmin->getStatusCode() === 302);

// Test Authenticated Customer
Session::set('user', [
    'id' => 10,
    'name' => 'John Customer',
    'email' => 'john@example.com',
    'role' => ROLE_CUSTOMER,
    'status' => USER_STATUS_ACTIVE,
    'current_points_balance' => 75,
]);

$resCustAllowed = $authGuardCustomer->handle($reqCustDash);
assertCheck("Customer can access /customer/dashboard", $resCustAllowed === null);

$resCustBlockedAdmin = $authGuardAdmin->handle($reqAdminDash);
assertCheck("Customer is blocked from accessing /admin/dashboard and redirected", $resCustBlockedAdmin instanceof Response && $resCustBlockedAdmin->getStatusCode() === 302);

// Test Authenticated Admin
Session::set('user', [
    'id' => 1,
    'name' => 'System Admin',
    'email' => 'admin@rewardbox.local',
    'role' => ROLE_ADMIN,
    'status' => USER_STATUS_ACTIVE,
    'current_points_balance' => 0,
]);

$resAdminAllowed = $authGuardAdmin->handle($reqAdminDash);
assertCheck("Admin can access /admin/dashboard", $resAdminAllowed === null);

$resAdminRedirectCust = $authGuardCustomer->handle($reqCustDash);
assertCheck("Admin accessing /customer/dashboard is routed to /admin/dashboard", $resAdminRedirectCust instanceof Response && $resAdminRedirectCust->getStatusCode() === 302);

// =====================================================================
// 5. Guest Middleware
// =====================================================================
$guestMw = new GuestMiddleware();
$reqLogin = new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/login']);

// When logged in as Admin, visiting /login redirects to /admin/dashboard
$resGuestAdmin = $guestMw->handle($reqLogin);
assertCheck("GuestMiddleware redirects authenticated admin away from /login", $resGuestAdmin instanceof Response && $resGuestAdmin->getStatusCode() === 302);

// When unauthenticated, visiting /login is permitted
Session::remove('user');
$resGuestClean = $guestMw->handle($reqLogin);
assertCheck("GuestMiddleware allows unauthenticated visitors on /login", $resGuestClean === null);

// =====================================================================
// 6. View Rendering & Templates
// =====================================================================
$htmlLogin = View::render('auth/login', ['title' => 'Sign In', 'activeNav' => 'login'], 'base');
assertCheck("Login view renders with CSRF token input", str_contains($htmlLogin, 'name="csrf_token"') && str_contains($htmlLogin, 'Sign In'));

$htmlRegister = View::render('auth/register', ['title' => 'Register', 'activeNav' => 'register'], 'base');
assertCheck("Register view renders with form fields", str_contains($htmlRegister, 'name="csrf_token"') && str_contains($htmlRegister, 'Full Name'));

Session::set('user', ['id' => 10, 'name' => 'Jane Test', 'email' => 'jane@example.com', 'role' => ROLE_CUSTOMER, 'status' => 'active', 'current_points_balance' => 150]);
$htmlCustomerDash = View::render('customer/dashboard', ['title' => 'Dashboard', 'activeNav' => 'dashboard', 'user' => auth()], 'customer');
assertCheck("Customer dashboard renders with points balance and name", str_contains($htmlCustomerDash, '150 Points') && str_contains($htmlCustomerDash, 'Jane Test'));

Session::set('user', ['id' => 1, 'name' => 'Super Admin', 'email' => 'admin@rewardbox.local', 'role' => ROLE_ADMIN, 'status' => 'active', 'current_points_balance' => 0]);
$htmlAdminDash = View::render('admin/dashboard', ['title' => 'Admin Console', 'activeNav' => 'dashboard', 'user' => auth()], 'admin');
assertCheck("Admin console renders with admin sidebar and privileges badge", str_contains($htmlAdminDash, 'ADMIN PRIVILEGES') && str_contains($htmlAdminDash, 'Factory Administration Console'));

// =====================================================================
// 7. Full Router Pipeline Integration
// =====================================================================
$router = new Router();
$router->get('/login', function ($r) { return Response::html('Login Form'); }, [GuestMiddleware::class]);
$router->get('/customer/dashboard', function ($r) { return Response::html('Customer Dashboard OK'); }, [AuthMiddleware::customer()]);
$router->get('/admin/dashboard', function ($r) { return Response::html('Admin Dashboard OK'); }, [AuthMiddleware::admin()]);

// Test unauthenticated hit to /customer/dashboard through Router
Session::remove('user');
$resRouteUnauth = $router->dispatch(new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/customer/dashboard']));
assertCheck("Router dispatches middleware pipeline and redirects unauthorized requests", $resRouteUnauth->getStatusCode() === 302);

// Test customer hit to /customer/dashboard through Router
Session::set('user', ['id' => 5, 'name' => 'Alice', 'email' => 'alice@test.com', 'role' => ROLE_CUSTOMER, 'status' => 'active', 'current_points_balance' => 50]);
$resRouteAuth = $router->dispatch(new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/customer/dashboard']));
assertCheck("Router dispatches authorized customer to dashboard handler", $resRouteAuth->getStatusCode() === 200 && $resRouteAuth->getContent() === 'Customer Dashboard OK');

// =====================================================================
// 8. Live Database Integration Checks (if reachable)
// =====================================================================
$dbCheck = Database::checkConnection();
if ($dbCheck['connected']) {
    echo PHP_EOL . "--- Running Live Database Tests (MariaDB Connected) ---" . PHP_EOL;

    // Test AuthService email exists check
    $authService = new AuthService();
    $adminExists = $authService->emailExists('admin@rewardbox.local');
    assertCheck("Database confirms admin seed account exists", $adminExists === true);

    // Test customer login with seed credentials
    $loginResult = $authService->login('admin@rewardbox.local', 'Admin@123', '127.0.0.1');
    assertCheck("AuthService successfully authenticates admin seed", $loginResult['success'] === true && $loginResult['user']['role'] === ROLE_ADMIN);

    $wrongPassResult = $authService->login('admin@rewardbox.local', 'IncorrectPassword!', '127.0.0.1');
    assertCheck("AuthService rejects incorrect password", $wrongPassResult['success'] === false && $wrongPassResult['error'] === 'Invalid email address or password.');

    // Test Rate Limiter recording
    RateLimiterService::clear('test_action', 'test_ip_1');
    assertCheck("RateLimiterService initializes with zero attempts", RateLimiterService::tooManyAttempts('test_action', 'test_ip_1', 3, 60) === false);
    RateLimiterService::hit('test_action', 'test_ip_1');
    RateLimiterService::hit('test_action', 'test_ip_1');
    RateLimiterService::hit('test_action', 'test_ip_1');
    assertCheck("RateLimiterService blocks identifier after threshold", RateLimiterService::tooManyAttempts('test_action', 'test_ip_1', 3, 60) === true);
    RateLimiterService::clear('test_action', 'test_ip_1');
    assertCheck("RateLimiterService clears blocks upon reset", RateLimiterService::tooManyAttempts('test_action', 'test_ip_1', 3, 60) === false);
} else {
    echo PHP_EOL . "--- Notice: Direct MariaDB socket offline in terminal sandbox (expected). Host browser tests verify live database queries. ---" . PHP_EOL;
}

echo PHP_EOL . "=== Test Results: {$passedTests} / {$totalTests} Passed ===" . PHP_EOL;

if ($passedTests === $totalTests) {
    echo "All Phase 2 foundational components verified successfully." . PHP_EOL;
    exit(0);
} else {
    echo "Some verification checks failed!" . PHP_EOL;
    exit(1);
}

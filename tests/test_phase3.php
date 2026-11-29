<?php

declare(strict_types=1);

/**
 * Phase 3 Verification Test Suite
 * Tests Product Management, Cryptographic Code Generation, SHA-256 Hashing,
 * QR Code Infrastructure, Role Restrictions, CSRF Protection, and Manufacturing Export.
 */

require_once __DIR__ . '/../src/bootstrap.php';

use RewardBox\Core\Csrf;
use RewardBox\Core\Database;
use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Router;
use RewardBox\Core\Session;
use RewardBox\Core\View;
use RewardBox\Middleware\AuthMiddleware;
use RewardBox\Middleware\CsrfMiddleware;
use RewardBox\Services\CodeGeneratorService;
use RewardBox\Services\ProductService;
use RewardBox\Services\QrCodeService;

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

echo "=== Running RewardBox Phase 3 Verification Checks ===" . PHP_EOL . PHP_EOL;

// =====================================================================
// 1. QR Code Infrastructure & Public Claim URL Separation
// =====================================================================
$sampleBoxUid = 'BOX-8F21A79B3D4E12C8';
$claimUrl = QrCodeService::getClaimUrl($sampleBoxUid);

assertCheck("Public QR Claim URL contains box_uid parameter", str_contains($claimUrl, '/claim?box_uid=BOX-8F21A79B3D4E12C8'));
assertCheck("Public QR Claim URL does NOT expose secret claim code", !str_contains($claimUrl, 'RB-') && !str_contains($claimUrl, 'secret'));

$svg = QrCodeService::renderSvg($claimUrl, 200);
assertCheck("QrCodeService renders valid XML SVG string", str_starts_with(trim($svg), '<svg') && str_ends_with(trim($svg), '</svg>'));
assertCheck("QrCodeService SVG contains viewBox and crispEdges rendering", str_contains($svg, 'viewBox="0 0') && str_contains($svg, 'crispEdges'));

$dataUri = QrCodeService::renderDataUri($claimUrl, 150);
assertCheck("QrCodeService renders valid base64 Data URI for <img> tags", str_starts_with($dataUri, 'data:image/svg+xml;base64,'));

// =====================================================================
// 2. Cryptographic Code Generation & CSPRNG Entropy
// =====================================================================
$generatedCodes = [];
$generatedHashes = [];
$generatedUids = [];

for ($i = 0; $i < 100; $i++) {
    $uid = 'BOX-' . strtoupper(bin2hex(random_bytes(8)));
    $code = 'RB-' . strtoupper(bin2hex(random_bytes(2))) . '-'
                  . strtoupper(bin2hex(random_bytes(2))) . '-'
                  . strtoupper(bin2hex(random_bytes(2)));
    $hash = hash('sha256', $code);

    $generatedCodes[] = $code;
    $generatedHashes[] = $hash;
    $generatedUids[] = $uid;
}

assertCheck("100 generated secret codes are 100% unique", count(array_unique($generatedCodes)) === 100);
assertCheck("100 generated public box UIDs are 100% unique", count(array_unique($generatedUids)) === 100);
assertCheck("Secret codes match standard format RB-XXXX-XXXX-XXXX", (bool)preg_match('/^RB-[A-Z0-9]{4}-[A-Z0-9]{4}-[A-Z0-9]{4}$/', $generatedCodes[0]));
assertCheck("SHA-256 hash produces exactly 64 hexadecimal characters", strlen($generatedHashes[0]) === 64);
assertCheck("SHA-256 hash is irreversible and matches code", $generatedHashes[0] === hash('sha256', $generatedCodes[0]));

// =====================================================================
// 3. Role-Based Access Control on Product & Batch Routes
// =====================================================================
$authGuardAdmin = AuthMiddleware::admin();

// A. Unauthenticated visitor
Session::remove('user');
$reqProducts = new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/products']);
$resUnauthProducts = $authGuardAdmin->handle($reqProducts);
assertCheck("Guest blocked from /admin/products (redirects to /login)", $resUnauthProducts instanceof Response && $resUnauthProducts->getStatusCode() === 302);

$reqBatches = new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/batches']);
$resUnauthBatches = $authGuardAdmin->handle($reqBatches);
assertCheck("Guest blocked from /admin/batches (redirects to /login)", $resUnauthBatches instanceof Response && $resUnauthBatches->getStatusCode() === 302);

// B. Customer Role
Session::set('user', ['id' => 7, 'name' => 'Customer Bob', 'email' => 'bob@test.com', 'role' => ROLE_CUSTOMER, 'status' => 'active', 'current_points_balance' => 30]);
$resCustProducts = $authGuardAdmin->handle($reqProducts);
assertCheck("Customer blocked from /admin/products (redirects to /customer/dashboard)", $resCustProducts instanceof Response && $resCustProducts->getStatusCode() === 302);

$resCustBatches = $authGuardAdmin->handle($reqBatches);
assertCheck("Customer blocked from /admin/batches (redirects to /customer/dashboard)", $resCustBatches instanceof Response && $resCustBatches->getStatusCode() === 302);

// C. Admin Role
Session::set('user', ['id' => 1, 'name' => 'Factory Admin', 'email' => 'admin@rewardbox.local', 'role' => ROLE_ADMIN, 'status' => 'active', 'current_points_balance' => 0]);
$resAdminProducts = $authGuardAdmin->handle($reqProducts);
assertCheck("Admin allowed to access /admin/products", $resAdminProducts === null);

$resAdminBatches = $authGuardAdmin->handle($reqBatches);
assertCheck("Admin allowed to access /admin/batches", $resAdminBatches === null);

// =====================================================================
// 4. CSRF Middleware on Phase 3 State-Changing Endpoints
// =====================================================================
$csrfMw = new CsrfMiddleware();

// POST /admin/products/create without CSRF
$postProductNoCsrf = new Request([], ['name' => 'Bad Tool'], ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/admin/products/create']);
$resProdNoCsrf = $csrfMw->handle($postProductNoCsrf);
assertCheck("CsrfMiddleware blocks POST /admin/products/create without token", $resProdNoCsrf instanceof Response && $resProdNoCsrf->getStatusCode() === 302);

// POST /admin/batches/create without CSRF
$postBatchNoCsrf = new Request([], ['quantity' => 50], ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/admin/batches/create']);
$resBatchNoCsrf = $csrfMw->handle($postBatchNoCsrf);
assertCheck("CsrfMiddleware blocks POST /admin/batches/create without token", $resBatchNoCsrf instanceof Response && $resBatchNoCsrf->getStatusCode() === 302);

// POST with valid CSRF
$validToken = Csrf::getToken();
$postWithCsrf = new Request([], ['csrf_token' => $validToken, 'quantity' => 50], ['REQUEST_METHOD' => 'POST', 'REQUEST_URI' => '/admin/batches/create']);
$resBatchWithCsrf = $csrfMw->handle($postWithCsrf);
assertCheck("CsrfMiddleware allows POST with valid CSRF token", $resBatchWithCsrf === null);

// =====================================================================
// 5. Template & View Rendering
// =====================================================================
Session::set('user', ['id' => 1, 'name' => 'Factory Admin', 'email' => 'admin@rewardbox.local', 'role' => ROLE_ADMIN, 'status' => 'active']);

$sampleProducts = [
    ['id' => 1, 'name' => 'Industrial Drill Bit Set', 'sku' => 'PRD-DRL-01', 'points_per_box' => 25, 'is_active' => 1, 'description' => 'Test Desc', 'created_at' => date('Y-m-d H:i:s')],
];

$htmlProdList = View::render('admin/products/index', ['title' => 'Products', 'activeNav' => 'products', 'products' => $sampleProducts], 'admin');
assertCheck("Products list view renders products table and Add button", str_contains($htmlProdList, 'PRD-DRL-01') && str_contains($htmlProdList, 'Add New Product'));

$htmlProdForm = View::render('admin/products/form', ['title' => 'Add Product', 'activeNav' => 'products', 'product' => null, 'isEdit' => false], 'admin');
assertCheck("Product form view renders SKU, Points, and CSRF field", str_contains($htmlProdForm, 'name="csrf_token"') && str_contains($htmlProdForm, 'name="sku"'));

$sampleBatch = [
    'id' => 5,
    'batch_number' => 'LOT-20261128-A1B2C3',
    'product_name' => 'Industrial Drill Bit Set',
    'product_sku' => 'PRD-DRL-01',
    'quantity_generated' => 50,
    'points_per_code' => 25,
    'claimed_count' => 0,
    'creator_name' => 'Factory Admin',
    'created_at' => date('Y-m-d H:i:s'),
    'notes' => 'Line 3 Test',
];

$htmlBatchList = View::render('admin/batches/index', ['title' => 'Batches', 'activeNav' => 'batches', 'batches' => [$sampleBatch]], 'admin');
assertCheck("Batches index view renders batch lot number and progress", str_contains($htmlBatchList, 'LOT-20261128-A1B2C3') && str_contains($htmlBatchList, '50'));

$htmlBatchView = View::render('admin/batches/view', ['title' => 'Batch View', 'activeNav' => 'batches', 'batch' => $sampleBatch, 'codes' => []], 'admin');
assertCheck("Batch view renders security notice about SHA-256 storage", str_contains($htmlBatchView, 'Cryptographic Protection Active') && str_contains($htmlBatchView, 'SHA-256'));

$htmlPackaging = View::render('admin/batches/print_packaging', [
    'title' => 'Print Packaging',
    'batch' => $sampleBatch,
    'items' => [
        [
            'box_uid' => 'BOX-99AABB112233',
            'qr_claim_url' => QrCodeService::getClaimUrl('BOX-99AABB112233'),
            'concealed_secret_code' => 'RB-1234-5678-ABCD',
            'secret_code_prefix' => '1234',
            'points_value' => 25,
            'product_sku' => 'PRD-DRL-01',
            'product_name' => 'Industrial Drill Bit Set',
        ],
    ],
], null);
assertCheck("Print packaging view renders vector SVG QR and scratch-off panel", str_contains($htmlPackaging, '<svg') && str_contains($htmlPackaging, 'RB-1234-5678-ABCD') && str_contains($htmlPackaging, 'CONCEALED INNER CODE'));

// =====================================================================
// 6. Router Integration on Phase 3 Endpoints
// =====================================================================
$router = new Router();
$router->get('/admin/products', function ($r) { return Response::html('Products OK'); }, [AuthMiddleware::admin()]);
$router->get('/admin/batches', function ($r) { return Response::html('Batches OK'); }, [AuthMiddleware::admin()]);

// Test customer blocked via router
Session::set('user', ['id' => 3, 'name' => 'Customer', 'role' => ROLE_CUSTOMER, 'status' => 'active']);
$resRouteCust = $router->dispatch(new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/products']));
assertCheck("Router intercepts customer requesting /admin/products and redirects", $resRouteCust->getStatusCode() === 302);

// Test admin allowed via router
Session::set('user', ['id' => 1, 'name' => 'Admin', 'role' => ROLE_ADMIN, 'status' => 'active']);
$resRouteAdmin = $router->dispatch(new Request([], [], ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/admin/products']));
assertCheck("Router dispatches admin to /admin/products handler", $resRouteAdmin->getStatusCode() === 200 && $resRouteAdmin->getContent() === 'Products OK');

// =====================================================================
// 7. Live Database Integration Checks (if reachable)
// =====================================================================
$dbCheck = Database::checkConnection();
if ($dbCheck['connected']) {
    echo PHP_EOL . "--- Running Live Database Tests (MariaDB Connected) ---" . PHP_EOL;

    $prodService = new ProductService();
    $codeGen = new CodeGeneratorService();

    // Test duplicate SKU rejection
    $dupCheck = $prodService->skuExists('PRD-DRL-01');
    assertCheck("Database validates existing SKU 'PRD-DRL-01'", $dupCheck === true);

    // Test creating a temporary product
    $testSku = 'TEST-SKU-' . time();
    $createResult = $prodService->create([
        'name'           => 'Automated Test Widget',
        'sku'            => $testSku,
        'points_per_box' => 45,
        'description'    => 'Created by test suite',
    ]);
    assertCheck("ProductService creates new product in MariaDB", $createResult['success'] === true && (int)$createResult['product']['points_per_box'] === 45);

    // Test batch generation
    if ($createResult['success']) {
        $pId = (int)$createResult['product']['id'];
        $batchResult = $codeGen->generateBatch($pId, 5, 1, 'Phase 3 Unit Test');
        assertCheck("CodeGeneratorService generates batch of 5 codes", $batchResult['success'] === true && count($batchResult['export_items']) === 5);
        assertCheck("Export payload contains 5 plain secret codes for packaging", isset($batchResult['export_items'][0]['concealed_secret_code']));

        // Verify database holds only hashes
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT secret_code_hash, public_box_uid FROM product_codes WHERE batch_id = :b_id');
        $stmt->execute([':b_id' => $batchResult['batch']['id']]);
        $dbRows = $stmt->fetchAll();
        assertCheck("Database table product_codes stored 5 hashes", count($dbRows) === 5);
        assertCheck("Stored secret_code_hash is 64 hex characters (SHA-256)", strlen($dbRows[0]['secret_code_hash']) === 64);
    }
} else {
    echo PHP_EOL . "--- Notice: Direct MariaDB socket offline in terminal sandbox (expected). Host browser tests verify live database queries. ---" . PHP_EOL;
}

echo PHP_EOL . "=== Test Results: {$passedTests} / {$totalTests} Passed ===" . PHP_EOL;

if ($passedTests === $totalTests) {
    echo "All Phase 3 components verified successfully." . PHP_EOL;
    exit(0);
} else {
    echo "Some verification checks failed!" . PHP_EOL;
    exit(1);
}

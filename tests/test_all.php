<?php

declare(strict_types=1);

/**
 * RewardBox – Master Test Runner
 * Executes all automated verification suites (Phases 1 to 6) and audits system integrity.
 */

echo "=====================================================================" . PHP_EOL;
echo "  RewardBox – Complete System Verification & Audit Runner" . PHP_EOL;
echo "=====================================================================" . PHP_EOL . PHP_EOL;

$suites = [
    'Phase 1: Foundation & Architecture'               => __DIR__ . '/test_phase1.php',
    'Phase 2: Authentication & Role-Based Access'     => __DIR__ . '/test_phase2.php',
    'Phase 3: Products, Batches & QR Packaging'       => __DIR__ . '/test_phase3.php',
    'Phase 4: Customer Claiming & Points Ledger'      => __DIR__ . '/test_phase4.php',
    'Phase 5: Rewards Catalogue & Redemptions'        => __DIR__ . '/test_phase5.php',
    'Phase 6: Analytics, Fraud Monitor & Audit Logs'  => __DIR__ . '/test_phase6.php',
];

$allPassed = true;
$totalAssertions = 0;

foreach ($suites as $name => $path) {
    echo ">> Running {$name}..." . PHP_EOL;
    $output = [];
    $returnVar = 0;
    exec("php " . escapeshellarg($path), $output, $returnVar);

    // Extract assertion count if available
    $suiteText = implode(PHP_EOL, $output);
    if (preg_match('/=== Test Results: (\d+) \/ (\d+) Passed ===/', $suiteText, $matches)) {
        $totalAssertions += (int)$matches[1];
    }

    if ($returnVar === 0) {
        echo "   [SUCCESS] {$name} completed with 0 errors." . PHP_EOL;
    } else {
        $allPassed = false;
        echo "   [FAILURE] {$name} failed with exit code {$returnVar}." . PHP_EOL;
        echo "   " . implode(PHP_EOL . "   ", array_slice($output, -10)) . PHP_EOL;
    }
    echo PHP_EOL;
}

echo "=====================================================================" . PHP_EOL;
if ($allPassed) {
    echo "  ALL VERIFICATION SUITES PASSED CLEANLY! ({$totalAssertions} total assertions)" . PHP_EOL;
    echo "=====================================================================" . PHP_EOL;
    exit(0);
} else {
    echo "  ONE OR MORE TEST SUITES FAILED!" . PHP_EOL;
    echo "=====================================================================" . PHP_EOL;
    exit(1);
}

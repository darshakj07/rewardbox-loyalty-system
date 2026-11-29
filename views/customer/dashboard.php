<?php
$stats = $stats ?? [
    'current_balance'     => (int)($user['current_points_balance'] ?? 0),
    'total_earned'        => 0,
    'total_redeemed'      => 0,
    'codes_claimed_count' => 0,
    'recent_transactions' => [],
];
?>
<div class="container py-2">
    <!-- Welcome Header -->
    <div class="row align-items-center mb-4">
        <div class="col-md-7">
            <h2 class="fw-bold text-dark mb-1">
                Hello, <?= e($user['name']) ?>! <span class="fs-4">👋</span>
            </h2>
            <p class="text-secondary mb-0">Welcome to your RewardBox customer loyalty portal.</p>
        </div>
        <div class="col-md-5 text-md-end mt-3 mt-md-0 d-flex gap-2 justify-content-md-end align-items-center">
            <a href="<?= url('/claim') ?>" class="btn btn-warning fw-bold px-4 shadow-sm text-dark">
                <i class="bi bi-qr-code-scan me-1"></i>Claim Points
            </a>
            <span class="badge bg-success-subtle text-success border px-3 py-2">
                <i class="bi bi-patch-check-fill me-1"></i>Active Member
            </span>
        </div>
    </div>

    <!-- Metric Cards -->
    <div class="row g-4 mb-4">
        <!-- Points Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white border-start border-warning border-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="text-uppercase text-muted fw-bold small">Available Points</span>
                            <h2 class="display-5 fw-bold text-dark mb-0 mt-1"><?= (int)$stats['current_balance'] ?></h2>
                        </div>
                        <div class="bg-warning-subtle text-warning-emphasis p-3 rounded-circle">
                            <i class="bi bi-coin fs-3"></i>
                        </div>
                    </div>
                    <div class="small text-muted border-top pt-2 d-flex justify-content-between align-items-center">
                        <span><i class="bi bi-shield-check text-success me-1"></i>Verified Ledger Balance</span>
                        <a href="<?= url('/customer/history') ?>" class="text-decoration-none small fw-semibold">History &rarr;</a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Total Earned Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white border-start border-success border-4">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="text-uppercase text-muted fw-bold small">Lifetime Points Earned</span>
                            <h2 class="display-5 fw-bold text-success mb-0 mt-1">+<?= (int)$stats['total_earned'] ?></h2>
                        </div>
                        <div class="bg-success-subtle text-success p-3 rounded-circle">
                            <i class="bi bi-trophy-fill fs-3"></i>
                        </div>
                    </div>
                    <div class="small text-muted border-top pt-2">
                        <i class="bi bi-box-seam me-1 text-primary"></i>From <?= (int)$stats['codes_claimed_count'] ?> claimed product box(es)
                    </div>
                </div>
            </div>
        </div>

        <!-- Claim Action Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white border-start border-primary border-4">
                <div class="card-body p-4 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="text-uppercase text-muted fw-bold small">Have a Product Box?</span>
                                <h5 class="fw-bold text-dark mb-0 mt-1">Claim Codes</h5>
                            </div>
                            <div class="bg-primary-subtle text-primary p-3 rounded-circle">
                                <i class="bi bi-upc-scan fs-3"></i>
                            </div>
                        </div>
                        <p class="small text-muted mb-3">Scan exterior QR or enter your scratch-off code to earn rewards.</p>
                    </div>
                    <div>
                        <a href="<?= url('/claim') ?>" class="btn btn-outline-primary btn-sm w-100 fw-bold">
                            <i class="bi bi-arrow-right-circle me-1"></i>Open Claim Center
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Activity & Profile Section -->
    <div class="row g-4">
        <!-- Recent Ledger Activity -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 bg-white mb-4">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title fw-bold mb-0">
                        <i class="bi bi-clock-history text-primary me-2"></i>Recent Points Activity
                    </h5>
                    <?php if (!empty($stats['recent_transactions'])): ?>
                        <a href="<?= url('/customer/history') ?>" class="btn btn-sm btn-outline-secondary">
                            View All
                        </a>
                    <?php endif; ?>
                </div>
                <div class="card-body p-0">
                    <?php if (empty($stats['recent_transactions'])): ?>
                        <div class="text-center py-5">
                            <div class="text-muted mb-3">
                                <i class="bi bi-receipt fs-1 text-secondary"></i>
                            </div>
                            <h6 class="fw-semibold text-dark">No points activity recorded yet</h6>
                            <p class="text-muted small col-md-8 mx-auto mb-3">
                                Enter the scratch code from your physical product box to earn your first loyalty reward points!
                            </p>
                            <a href="<?= url('/claim') ?>" class="btn btn-primary px-4 shadow-sm">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Claim Your First Box
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light small text-uppercase text-secondary">
                                    <tr>
                                        <th class="ps-4">Date</th>
                                        <th>Activity</th>
                                        <th class="text-end">Points</th>
                                        <th class="text-end pe-4">Balance</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($stats['recent_transactions'] as $tx): ?>
                                        <tr>
                                            <td class="ps-4 small text-muted">
                                                <?= date('M d, Y', strtotime($tx['created_at'])) ?>
                                            </td>
                                            <td>
                                                <div class="fw-medium text-dark"><?= e($tx['description']) ?></div>
                                                <span class="badge bg-light text-muted border" style="font-size: 0.7rem;">
                                                    <?= e(str_replace('_', ' ', $tx['transaction_type'])) ?>
                                                </span>
                                            </td>
                                            <td class="text-end font-monospace fw-bold">
                                                <?php if ((int)$tx['points'] > 0): ?>
                                                    <span class="text-success">+<?= (int)$tx['points'] ?></span>
                                                <?php elseif ((int)$tx['points'] < 0): ?>
                                                    <span class="text-danger"><?= (int)$tx['points'] ?></span>
                                                <?php else: ?>
                                                    <span class="text-muted">0</span>
                                                <?php endif; ?>
                                            </td>
                                            <td class="text-end pe-4 font-monospace text-secondary small">
                                                <?= (int)$tx['balance_after'] ?> pts
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Account Profile Overview -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title fw-bold mb-0">
                        <i class="bi bi-person-badge text-primary me-2"></i>Account Overview
                    </h5>
                </div>
                <div class="card-body p-4">
                    <div class="mb-3">
                        <small class="text-muted d-block">Full Name</small>
                        <span class="fw-medium text-dark"><?= e($user['name']) ?></span>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Email Address</small>
                        <span class="fw-medium text-dark"><?= e($user['email']) ?></span>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Phone Number</small>
                        <span class="fw-medium text-dark"><?= e($user['phone'] ?? 'Not provided') ?></span>
                    </div>
                    <div class="mb-3">
                        <small class="text-muted d-block">Account Status</small>
                        <span class="badge bg-success-subtle text-success border">
                            <i class="bi bi-check2-circle me-1"></i><?= e(ucfirst($user['status'])) ?>
                        </span>
                    </div>
                    <div class="border-top pt-3">
                        <a href="<?= url('/customer/history') ?>" class="btn btn-outline-secondary btn-sm w-100">
                            <i class="bi bi-clock-history me-1"></i>Full Points History
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

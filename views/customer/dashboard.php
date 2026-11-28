<div class="container py-4">
    <!-- Welcome Header -->
    <div class="row align-items-center mb-4">
        <div class="col-md-8">
            <h2 class="fw-bold text-dark mb-1">
                Hello, <?= e($user['name']) ?>! <span class="fs-4">👋</span>
            </h2>
            <p class="text-secondary mb-0">Welcome to your RewardBox customer loyalty portal.</p>
        </div>
        <div class="col-md-4 text-md-end mt-3 mt-md-0">
            <span class="badge bg-success-subtle text-success border px-3 py-2">
                <i class="bi bi-patch-check-fill me-1"></i>Verified Customer Account
            </span>
        </div>
    </div>

    <!-- Metric Cards -->
    <div class="row g-4 mb-4">
        <!-- Points Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <span class="text-uppercase text-muted fw-bold small">Available Points</span>
                            <h2 class="display-5 fw-bold text-warning mb-0 mt-1"><?= (int)$user['current_points_balance'] ?></h2>
                        </div>
                        <div class="bg-warning-subtle text-warning p-3 rounded-circle">
                            <i class="bi bi-coin fs-3"></i>
                        </div>
                    </div>
                    <div class="small text-muted border-top pt-2">
                        <i class="bi bi-shield-check text-success me-1"></i>Backed by immutable ledger
                    </div>
                </div>
            </div>
        </div>

        <!-- Claim Teaser Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <span class="text-uppercase text-muted fw-bold small">Product Claiming</span>
                            <h5 class="fw-bold text-dark mb-0 mt-2">Scan Box Code</h5>
                        </div>
                        <div class="bg-primary-subtle text-primary p-3 rounded-circle">
                            <i class="bi bi-qr-code-scan fs-3"></i>
                        </div>
                    </div>
                    <p class="small text-muted mb-2">Claim unique scratch-off codes from product boxes to earn reward points.</p>
                    <span class="badge bg-primary-subtle text-primary border">Scheduled for Phase 5</span>
                </div>
            </div>
        </div>

        <!-- Rewards Teaser Card -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-4">
                    <div class="d-flex justify-content-between align-items-start mb-3">
                        <div>
                            <span class="text-uppercase text-muted fw-bold small">Rewards Catalog</span>
                            <h5 class="fw-bold text-dark mb-0 mt-2">Redeem Merchandise</h5>
                        </div>
                        <div class="bg-success-subtle text-success p-3 rounded-circle">
                            <i class="bi bi-gift fs-3"></i>
                        </div>
                    </div>
                    <p class="small text-muted mb-2">Redeem your accumulated points for factory tools, caps, and digital vouchers.</p>
                    <span class="badge bg-success-subtle text-success border">Scheduled for Phase 6</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Account Details Card -->
    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 bg-white mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title fw-bold mb-0">
                        <i class="bi bi-clock-history text-primary me-2"></i>Recent Points Activity
                    </h5>
                </div>
                <div class="card-body p-4 text-center py-5">
                    <div class="text-muted mb-3">
                        <i class="bi bi-receipt fs-1 text-secondary"></i>
                    </div>
                    <h6 class="fw-semibold text-dark">Points Ledger Ready</h6>
                    <p class="text-muted small col-md-8 mx-auto">
                        Once Phase 5 (Product Code Claiming) is active, every point credited to your account will be immutably recorded here.
                    </p>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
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
                    <div>
                        <small class="text-muted d-block">Account Status</small>
                        <span class="badge bg-success-subtle text-success border">
                            <i class="bi bi-check2-circle me-1"></i><?= e(ucfirst($user['status'])) ?>
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

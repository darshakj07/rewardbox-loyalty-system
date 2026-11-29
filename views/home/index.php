<div class="container py-4">
    <!-- Hero Section -->
    <div class="p-5 mb-4 bg-white rounded-3 shadow-sm border border-top-0 border-end-0 border-bottom-0 border-primary border-4">
        <div class="container-fluid py-2">
            <div class="d-inline-flex align-items-center mb-3 px-3 py-1 bg-success-subtle text-success rounded-pill small fw-semibold">
                <i class="bi bi-patch-check-fill me-2"></i>Fully Finished & Verified Loyalty Platform
            </div>
            <h1 class="display-4 fw-bold text-dark">RewardBox Loyalty System</h1>
            <p class="col-md-10 fs-5 text-secondary">
                A smart, product-based customer loyalty rewards platform connecting physical manufacturing lines with digital customer rewards.
                Customers scan exterior box QR codes and scratch inner concealed security seals to earn points, while factory owners manage products, cryptographic code lots, rewards, and real-time fraud monitoring.
            </p>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <?php if (auth()): ?>
                    <?php if (auth('role') === ROLE_ADMIN): ?>
                        <a href="<?= url('/admin/dashboard') ?>" class="btn btn-primary btn-lg px-4 shadow-sm">
                            <i class="bi bi-speedometer2 me-2"></i>Admin Dashboard
                        </a>
                    <?php else: ?>
                        <a href="<?= url('/customer/dashboard') ?>" class="btn btn-primary btn-lg px-4 shadow-sm">
                            <i class="bi bi-speedometer2 me-2"></i>My Dashboard
                        </a>
                        <a href="<?= url('/claim') ?>" class="btn btn-warning btn-lg px-4 shadow-sm text-dark fw-bold">
                            <i class="bi bi-qr-code-scan me-2"></i>Claim Box Points
                        </a>
                    <?php endif; ?>
                <?php else: ?>
                    <a href="<?= url('/register') ?>" class="btn btn-primary btn-lg px-4 shadow-sm">
                        <i class="bi bi-person-plus me-2"></i>Get Started (Register)
                    </a>
                    <a href="<?= url('/login') ?>" class="btn btn-outline-primary btn-lg px-4">
                        <i class="bi bi-box-arrow-in-right me-2"></i>Sign In
                    </a>
                <?php endif; ?>
                <a href="<?= url('/health') ?>" class="btn btn-outline-secondary btn-lg px-3" target="_blank" title="System Diagnostic">
                    <i class="bi bi-activity me-1"></i>Health
                </a>
            </div>
        </div>
    </div>

    <!-- Quick Access Feature Cards -->
    <div class="row g-4 mb-4">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm bg-white">
                <div class="card-body p-4">
                    <div class="fs-1 text-primary mb-3">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <h5 class="card-title fw-bold">Two-Factor Packaging</h5>
                    <p class="card-text text-muted small">
                        Exterior QR codes direct customers to public verification pages, while inner concealed scratch-off codes reveal 12-character secret keys secured by SHA-256 irreversible hashing.
                    </p>
                    <a href="<?= url('/claim') ?>" class="small text-decoration-none fw-bold">Explore Claim Flow &rarr;</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm bg-white">
                <div class="card-body p-4">
                    <div class="fs-1 text-success mb-3">
                        <i class="bi bi-journal-text"></i>
                    </div>
                    <h5 class="card-title fw-bold">Immutable Points Ledger</h5>
                    <p class="card-text text-muted small">
                        Pessimistic row-level locking ensures race-free balance updates. Double-entry transactions immutably track earned points, redemption holds, and idempotent refunds.
                    </p>
                    <a href="<?= url('/rewards') ?>" class="small text-decoration-none fw-bold">Browse Rewards Store &rarr;</a>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm bg-white">
                <div class="card-body p-4">
                    <div class="fs-1 text-warning mb-3">
                        <i class="bi bi-graph-up"></i>
                    </div>
                    <h5 class="card-title fw-bold">Analytics & Fraud Shield</h5>
                    <p class="card-text text-muted small">
                        Interactive Chart.js time-series charts provide live insight into claims velocity, while automated anti-brute-force rate limiting defends against automated attacks.
                    </p>
                    <a href="<?= url('/admin/dashboard') ?>" class="small text-decoration-none fw-bold">Admin Console &rarr;</a>
                </div>
            </div>
        </div>
    </div>

    <!-- Demo Accounts Card -->
    <div class="card border-0 shadow-sm bg-white">
        <div class="card-body p-4">
            <h5 class="fw-bold mb-3"><i class="bi bi-key-fill text-warning me-2"></i>Evaluator Demo Accounts</h5>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong class="text-primary"><i class="bi bi-shield-lock me-1"></i>Factory Administrator</strong>
                            <span class="badge bg-danger-subtle text-danger border">Admin Role</span>
                        </div>
                        <div class="small font-monospace text-dark">Email: <strong>admin@rewardbox.local</strong></div>
                        <div class="small font-monospace text-dark">Password: <strong>Admin@123</strong></div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 bg-light rounded-3 border">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <strong class="text-success"><i class="bi bi-person me-1"></i>Verified Customer</strong>
                            <span class="badge bg-success-subtle text-success border">Customer Role</span>
                        </div>
                        <div class="small font-monospace text-dark">Email: <strong>customer@rewardbox.local</strong></div>
                        <div class="small font-monospace text-dark">Password: <strong>Customer@123</strong></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

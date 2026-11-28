<div class="container py-4">
    <div class="p-5 mb-4 bg-white rounded-3 shadow-sm border">
        <div class="container-fluid py-2">
            <div class="d-inline-flex align-items-center mb-3 px-3 py-1 bg-primary-subtle text-primary rounded-pill small fw-semibold">
                <i class="bi bi-shield-check me-2"></i>Phase 1: Project Skeleton & Environment Foundation
            </div>
            <h1 class="display-5 fw-bold text-dark">RewardBox Loyalty System</h1>
            <p class="col-md-9 fs-5 text-secondary">
                A smart, product-based customer loyalty rewards platform engineered for physical goods manufacturing.
                Customers claim unique concealed codes from product boxes to earn points, while administrators oversee code batches, inventory, and redemption fulfillment.
            </p>
            <div class="d-flex flex-wrap gap-2 mt-4">
                <a href="<?= url('/health') ?>" class="btn btn-primary btn-lg px-4">
                    <i class="bi bi-activity me-2"></i>Check System Health
                </a>
                <a href="<?= url('/api/health') ?>" class="btn btn-outline-secondary btn-lg px-4" target="_blank">
                    <i class="bi bi-braces me-2"></i>View JSON API
                </a>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="fs-1 text-primary mb-3">
                        <i class="bi bi-cpu"></i>
                    </div>
                    <h5 class="card-title fw-bold">Pure Core PHP 8.2+</h5>
                    <p class="card-text text-muted">
                        Constructed without heavy frameworks using clean MVC patterns, custom routing, and secure request/response abstractions.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="fs-1 text-success mb-3">
                        <i class="bi bi-database-check"></i>
                    </div>
                    <h5 class="card-title fw-bold">Audit-Grade Database</h5>
                    <p class="card-text text-muted">
                        Pessimistic locking, points ledger double-entry system, and MariaDB 10.4+ relational schema with foreign key integrity.
                    </p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 border-0 shadow-sm">
                <div class="card-body p-4">
                    <div class="fs-1 text-warning mb-3">
                        <i class="bi bi-qr-code-scan"></i>
                    </div>
                    <h5 class="card-title fw-bold">Two-Factor Packaging</h5>
                    <p class="card-text text-muted">
                        Exterior QR codes direct customers to the claim portal, while inner concealed scratch codes secure point redemptions against fraud.
                    </p>
                </div>
            </div>
        </div>
    </div>
</div>

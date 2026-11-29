<div class="container-fluid p-0">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">Factory Administration Console</h2>
            <p class="text-secondary mb-0">Overview of loyalty points, manufacturing code batches, and customer operations.</p>
        </div>
        <div>
            <a href="<?= url('/health') ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                <i class="bi bi-activity me-1"></i>System Health
            </a>
        </div>
    </div>

    <!-- Security & Status Alert -->
    <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4" role="alert">
        <i class="bi bi-shield-check fs-4 text-info me-3"></i>
        <div>
            <strong>Phase 2 Active:</strong> Authentication, Session Hardening, CSRF Defense, and Rate-Limiting are running on Core PHP 8.2 & MariaDB 10.4.
        </div>
    </div>

    <!-- Operational Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase">Admin User</span>
                            <h5 class="fw-bold text-dark mt-1 mb-0"><?= e($user['name']) ?></h5>
                        </div>
                        <div class="bg-primary-subtle text-primary p-2 rounded-circle">
                            <i class="bi bi-person-gear fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase">Role Status</span>
                            <h5 class="fw-bold text-danger mt-1 mb-0">Administrator</h5>
                        </div>
                        <div class="bg-danger-subtle text-danger p-2 rounded-circle">
                            <i class="bi bi-shield-lock fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase">Rate Limiting</span>
                            <h5 class="fw-bold text-success mt-1 mb-0">Enforced</h5>
                        </div>
                        <div class="bg-success-subtle text-success p-2 rounded-circle">
                            <i class="bi bi-speedometer fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body p-3">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small fw-semibold text-uppercase">CSRF Shield</span>
                            <h5 class="fw-bold text-warning mt-1 mb-0">Active</h5>
                        </div>
                        <div class="bg-warning-subtle text-warning p-2 rounded-circle">
                            <i class="bi bi-shield-fill-check fs-4"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Management Modules Roadmap -->
    <div class="card border-0 shadow-sm rounded-3 bg-white">
        <div class="card-header bg-white py-3 border-bottom">
            <h5 class="card-title fw-bold mb-0">
                <i class="bi bi-kanban text-primary me-2"></i>Upcoming Administrative Modules
            </h5>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-md-6 col-lg-4">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-boxes text-primary me-2"></i>Products & Batches</h6>
                            <span class="badge bg-success-subtle text-success border">Active (Phase 3)</span>
                        </div>
                        <p class="small text-muted mb-2">Manage manufacturing item catalogs, configure points per box, and generate CSPRNG code batches.</p>
                        <div class="d-flex gap-2 mt-2">
                            <a href="<?= url('/admin/products') ?>" class="btn btn-sm btn-outline-primary">Products</a>
                            <a href="<?= url('/admin/batches') ?>" class="btn btn-sm btn-outline-primary">Batches</a>
                        </div>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-gift text-success me-2"></i>Reward Redemptions</h6>
                            <span class="badge bg-success-subtle text-success border">Phase 6</span>
                        </div>
                        <p class="small text-muted mb-0">Manage catalog rewards inventory, approve or reject redemption requests, and release held points.</p>
                    </div>
                </div>

                <div class="col-md-6 col-lg-4">
                    <div class="border rounded p-3 h-100 bg-light">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h6 class="fw-bold text-dark mb-0"><i class="bi bi-graph-up-arrow text-danger me-2"></i>Analytics & Audit Logs</h6>
                            <span class="badge bg-danger-subtle text-danger border">Phase 7</span>
                        </div>
                        <p class="small text-muted mb-0">Chart.js visualizations, suspicious activity monitoring, and immutable audit logs.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

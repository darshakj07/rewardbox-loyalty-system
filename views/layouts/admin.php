<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Factory Admin Console – RewardBox') ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --rb-sidebar-bg: #0f172a;
            --rb-sidebar-hover: #1e293b;
            --rb-accent: #f59e0b;
        }
        body {
            background-color: #f8fafc;
            color: #1e293b;
            min-height: 100vh;
        }
        .admin-sidebar {
            background-color: var(--rb-sidebar-bg);
            min-height: 100vh;
        }
        .admin-sidebar .nav-link {
            color: #94a3b8;
            border-radius: 6px;
            padding: 0.65rem 1rem;
            margin-bottom: 0.25rem;
            font-weight: 500;
        }
        .admin-sidebar .nav-link:hover {
            color: #ffffff;
            background-color: var(--rb-sidebar-hover);
        }
        .admin-sidebar .nav-link.active {
            color: #ffffff;
            background-color: #2563eb;
        }
        .admin-navbar {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }
    </style>
</head>
<body>
    <div class="container-fluid p-0">
        <div class="row g-0">
            <!-- Sidebar -->
            <nav class="col-lg-2 col-md-3 admin-sidebar d-none d-md-block p-3">
                <div class="d-flex align-items-center mb-4 px-2">
                    <i class="bi bi-shield-lock-fill fs-3 text-warning me-2"></i>
                    <div>
                        <div class="fs-5 fw-bold text-white">Reward<span class="text-warning">Box</span></div>
                        <small class="text-secondary text-uppercase fw-semibold" style="font-size: 0.7rem; letter-spacing: 0.5px;">Admin Console</small>
                    </div>
                </div>

                <div class="mb-2 px-2 text-uppercase text-secondary fw-bold" style="font-size: 0.7rem;">Main Menu</div>
                <ul class="nav flex-column mb-4">
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'dashboard' ? 'active' : '' ?>" href="<?= url('/admin/dashboard') ?>">
                            <i class="bi bi-speedometer2 me-2"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link text-muted" title="Coming in Phase 4">
                            <i class="bi bi-boxes me-2"></i>Products & SKUs <span class="badge bg-dark-subtle text-muted float-end">Phase 4</span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link text-muted" title="Coming in Phase 4">
                            <i class="bi bi-qr-code me-2"></i>Batch Codes <span class="badge bg-dark-subtle text-muted float-end">Phase 4</span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link text-muted" title="Coming in Phase 6">
                            <i class="bi bi-gift me-2"></i>Rewards Catalog <span class="badge bg-dark-subtle text-muted float-end">Phase 6</span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link text-muted" title="Coming in Phase 6">
                            <i class="bi bi-inbox me-2"></i>Redemptions <span class="badge bg-dark-subtle text-muted float-end">Phase 6</span>
                        </span>
                    </li>
                </ul>

                <div class="mb-2 px-2 text-uppercase text-secondary fw-bold" style="font-size: 0.7rem;">Security & Logs</div>
                <ul class="nav flex-column">
                    <li class="nav-item">
                        <span class="nav-link text-muted" title="Coming in Phase 7">
                            <i class="bi bi-shield-exclamation me-2"></i>Fraud Monitor <span class="badge bg-dark-subtle text-muted float-end">Phase 7</span>
                        </span>
                    </li>
                    <li class="nav-item">
                        <span class="nav-link text-muted" title="Coming in Phase 7">
                            <i class="bi bi-journal-text me-2"></i>Audit Logs <span class="badge bg-dark-subtle text-muted float-end">Phase 7</span>
                        </span>
                    </li>
                    <li class="nav-item mt-3">
                        <a class="nav-link text-info" href="<?= url('/health') ?>" target="_blank">
                            <i class="bi bi-activity me-2"></i>System Health
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Main Content Area -->
            <div class="col-lg-10 col-md-9 d-flex flex-column min-vh-100">
                <!-- Top Navbar -->
                <header class="admin-navbar py-2 px-4 shadow-sm d-flex justify-content-between align-items-center">
                    <div class="d-flex align-items-center">
                        <span class="badge bg-danger-subtle text-danger border px-2 py-1 me-3">
                            <i class="bi bi-shield-check me-1"></i>ADMIN PRIVILEGES
                        </span>
                        <span class="text-secondary small d-none d-sm-inline">Factory Operations & Loyalty Engine</span>
                    </div>

                    <div class="d-flex align-items-center gap-3">
                        <div class="text-end d-none d-sm-block">
                            <div class="fw-semibold small text-dark"><?= e(auth('name')) ?></div>
                            <small class="text-muted"><?= e(auth('email')) ?></small>
                        </div>
                        <form action="<?= url('/logout') ?>" method="POST" class="m-0">
                            <?= csrf_field() ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                <i class="bi bi-box-arrow-right me-1"></i>Sign Out
                            </button>
                        </form>
                    </div>
                </header>

                <!-- Global Flash Notifications -->
                <?php if ($successMsg = RewardBox\Core\Session::getFlash('success')): ?>
                    <div class="container-fluid px-4 mt-3">
                        <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                            <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                            <div><?= e($successMsg) ?></div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    </div>
                <?php endif; ?>

                <?php if ($errorMsg = RewardBox\Core\Session::getFlash('error')): ?>
                    <div class="container-fluid px-4 mt-3">
                        <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                            <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                            <div><?= e($errorMsg) ?></div>
                            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Page Body Content -->
                <main class="p-4 flex-grow-1">
                    <?= $content ?? '' ?>
                </main>

                <!-- Footer -->
                <footer class="py-3 px-4 bg-white border-top text-muted small d-flex justify-content-between align-items-center">
                    <div>RewardBox Admin Console &ndash; Factory Owner Portal</div>
                    <div><span class="badge bg-secondary-subtle text-secondary border">MariaDB 10.4</span></div>
                </footer>
            </div>
        </div>
    </div>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>

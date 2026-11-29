<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Customer Portal – RewardBox') ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" integrity="sha384-QWTKZyjpPEjISv5WaRU9OFeRpok6YctnYmDr5pNlyT2bRjXh0JMhjY6hW+ALEwIH" crossorigin="anonymous">
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        :root {
            --rb-primary: #1e3a8a;
            --rb-accent: #f59e0b;
        }
        body {
            background-color: #f1f5f9;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .navbar-customer {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
        }
        .points-badge {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: #ffffff;
            font-weight: 700;
            letter-spacing: 0.3px;
        }
        footer {
            margin-top: auto;
            border-top: 1px solid #e2e8f0;
            background: #ffffff;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-customer shadow-sm py-3">
        <div class="container">
            <a class="navbar-brand fw-bold fs-4 text-primary" href="<?= url('/customer/dashboard') ?>">
                <i class="bi bi-box-seam me-2 text-primary"></i>Reward<span class="text-warning">Box</span>
                <span class="badge bg-secondary-subtle text-secondary fs-6 ms-2 fw-normal">Customer</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navCustomer">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navCustomer">
                <ul class="navbar-nav me-auto align-items-center ps-lg-3">
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'dashboard' ? 'active fw-bold text-primary' : '' ?>" href="<?= url('/customer/dashboard') ?>">
                            <i class="bi bi-speedometer2 me-1"></i>Dashboard
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'claim' ? 'active fw-bold text-primary' : '' ?>" href="<?= url('/claim') ?>">
                            <i class="bi bi-qr-code-scan me-1"></i>Claim Points
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'history' ? 'active fw-bold text-primary' : '' ?>" href="<?= url('/customer/history') ?>">
                            <i class="bi bi-clock-history me-1"></i>Points History
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'store' ? 'active fw-bold text-primary' : '' ?>" href="<?= url('/rewards') ?>">
                            <i class="bi bi-gift me-1"></i>Rewards Store
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'redemptions' ? 'active fw-bold text-primary' : '' ?>" href="<?= url('/customer/redemptions') ?>">
                            <i class="bi bi-inbox me-1"></i>My Redemptions
                        </a>
                    </li>
                </ul>

                <ul class="navbar-nav ms-auto align-items-center gap-3">
                    <!-- Points Balance Pill -->
                    <li class="nav-item">
                        <div class="points-badge px-3 py-1 rounded-pill shadow-sm d-flex align-items-center">
                            <i class="bi bi-coin fs-5 me-1"></i>
                            <span><?= (int)auth('current_points_balance') ?> Points</span>
                        </div>
                    </li>

                    <!-- User Dropdown -->
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle d-flex align-items-center fw-medium" href="#" role="button" data-bs-toggle="dropdown">
                            <i class="bi bi-person-circle fs-5 me-1 text-primary"></i>
                            <?= e(auth('name')) ?>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border">
                            <li class="px-3 py-2 border-bottom">
                                <small class="text-muted d-block">Signed in as</small>
                                <strong><?= e(auth('email')) ?></strong>
                            </li>
                            <li>
                                <form action="<?= url('/logout') ?>" method="POST" class="m-0 p-0">
                                    <?= csrf_field() ?>
                                    <button type="submit" class="dropdown-item text-danger py-2">
                                        <i class="bi bi-box-arrow-right me-2"></i>Sign Out
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </li>
                </ul>
            </div>
        </div>
    </nav>

    <!-- Global Flash Notification Alerts -->
    <?php if ($successMsg = RewardBox\Core\Session::getFlash('success')): ?>
        <div class="container mt-3">
            <div class="alert alert-success alert-dismissible fade show d-flex align-items-center" role="alert">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <div><?= e($successMsg) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($errorMsg = RewardBox\Core\Session::getFlash('error')): ?>
        <div class="container mt-3">
            <div class="alert alert-danger alert-dismissible fade show d-flex align-items-center" role="alert">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <div><?= e($errorMsg) ?></div>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>

    <main class="py-4 flex-grow-1">
        <?= $content ?? '' ?>
    </main>

    <footer class="py-3 text-center text-muted small bg-white border-top">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 text-md-start">
                    &copy; <?= date('Y') ?> <strong>RewardBox</strong> &ndash; Customer Loyalty Portal
                </div>
                <div class="col-md-6 text-md-end mt-2 mt-md-0">
                    <span class="badge bg-secondary-subtle text-secondary border">Customer Role</span>
                    <span class="badge bg-success-subtle text-success border ms-1">Session Active</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>

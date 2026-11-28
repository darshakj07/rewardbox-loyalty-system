<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'RewardBox – Smart Customer Loyalty Rewards') ?></title>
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
            background-color: #f8fafc;
            color: #1e293b;
            min-height: 100vh;
            display: flex;
            flex-direction: column;
        }
        .navbar-brand {
            font-weight: 700;
            letter-spacing: -0.5px;
            color: var(--rb-primary) !important;
        }
        .navbar-brand span {
            color: var(--rb-accent);
        }
        footer {
            margin-top: auto;
            border-top: 1px solid #e2e8f0;
            background: #ffffff;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg bg-white shadow-sm border-bottom py-3">
        <div class="container">
            <a class="navbar-brand fs-4" href="<?= url('/') ?>">
                <i class="bi bi-box-seam me-2 text-primary"></i>Reward<span>Box</span>
            </a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navContent" aria-controls="navContent" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navContent">
                <ul class="navbar-nav me-auto align-items-center ps-lg-3">
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'home' ? 'active fw-bold' : '' ?>" href="<?= url('/') ?>">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link <?= ($activeNav ?? '') === 'health' ? 'active fw-bold' : '' ?>" href="<?= url('/health') ?>">System Health</a>
                    </li>
                </ul>

                <ul class="navbar-nav ms-auto align-items-center gap-2">
                    <?php if (auth()): ?>
                        <li class="nav-item">
                            <span class="badge bg-primary-subtle text-primary border px-2 py-1">
                                <i class="bi bi-person-fill me-1"></i><?= e(auth('name')) ?> (<?= e(ucfirst(auth('role'))) ?>)
                            </span>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-sm btn-primary" href="<?= auth('role') === ROLE_ADMIN ? url('/admin/dashboard') : url('/customer/dashboard') ?>">
                                <i class="bi bi-speedometer2 me-1"></i>Dashboard
                            </a>
                        </li>
                        <li class="nav-item">
                            <form action="<?= url('/logout') ?>" method="POST" class="d-inline">
                                <?= csrf_field() ?>
                                <button type="submit" class="btn btn-sm btn-outline-danger">
                                    <i class="bi bi-box-arrow-right me-1"></i>Sign Out
                                </button>
                            </form>
                        </li>
                    <?php else: ?>
                        <li class="nav-item">
                            <a class="btn btn-sm btn-outline-primary px-3" href="<?= url('/login') ?>">
                                <i class="bi bi-box-arrow-in-right me-1"></i>Sign In
                            </a>
                        </li>
                        <li class="nav-item">
                            <a class="btn btn-sm btn-primary px-3" href="<?= url('/register') ?>">
                                <i class="bi bi-person-plus me-1"></i>Register
                            </a>
                        </li>
                    <?php endif; ?>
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

    <main class="py-4">
        <?= $content ?? '' ?>
    </main>

    <footer class="py-3 text-center text-muted small">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-md-6 text-md-start">
                    &copy; <?= date('Y') ?> <strong>RewardBox</strong> &ndash; Smart Customer Loyalty Rewards System
                </div>
                <div class="col-md-6 text-md-end mt-2 mt-md-0">
                    <span class="badge bg-secondary-subtle text-secondary border">Core PHP 8.2+</span>
                    <span class="badge bg-primary-subtle text-primary border ms-1">Phase 2 Authentication</span>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap 5 Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" integrity="sha384-YvpcrYf0tY3lHB60NNkmXc5s9fDVZLESaAA55NDzOxhy9GkcIdslK1eN7N6jIeHz" crossorigin="anonymous"></script>
</body>
</html>

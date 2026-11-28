<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-md-6 col-lg-5">
            <!-- Demo Credentials Helper Card -->
            <div class="card border-0 shadow-sm mb-4 bg-light">
                <div class="card-body p-3">
                    <div class="d-flex align-items-center mb-2">
                        <i class="bi bi-info-circle-fill text-primary me-2"></i>
                        <span class="fw-bold small text-dark">Pre-Configured Demo Credentials</span>
                    </div>
                    <div class="small text-muted">
                        <div class="d-flex justify-content-between py-1 border-bottom">
                            <span><strong class="text-primary">Admin:</strong> <code>admin@rewardbox.local</code></span>
                            <span><code>Admin@123</code></span>
                        </div>
                        <div class="d-flex justify-content-between pt-1">
                            <span><strong class="text-success">Customer:</strong> <code>customer@rewardbox.local</code></span>
                            <span><code>Customer@123</code></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Login Card -->
            <div class="card border-0 shadow-sm rounded-3">
                <div class="card-body p-4 p-sm-5">
                    <div class="text-center mb-4">
                        <div class="d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary rounded-circle mb-3" style="width: 56px; height: 56px;">
                            <i class="bi bi-box-arrow-in-right fs-3"></i>
                        </div>
                        <h3 class="fw-bold text-dark">Sign In</h3>
                        <p class="text-muted small">Access your RewardBox customer portal or factory admin console.</p>
                    </div>

                    <form action="<?= url('/login') ?>" method="POST" autocomplete="off">
                        <?= csrf_field() ?>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-semibold small text-secondary">Email Address</label>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-envelope"></i></span>
                                <input type="email" class="form-control border-start-0 ps-0" id="email" name="email" value="<?= e(old('email')) ?>" placeholder="you@domain.com" required autofocus>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label for="password" class="form-label fw-semibold small text-secondary mb-0">Password</label>
                            </div>
                            <div class="input-group">
                                <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-key"></i></span>
                                <input type="password" class="form-control border-start-0 ps-0" id="password" name="password" placeholder="••••••••" required>
                            </div>
                        </div>

                        <button type="submit" class="btn btn-primary w-100 py-2 fw-semibold">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Sign In to RewardBox
                        </button>
                    </form>

                    <div class="text-center mt-4 pt-3 border-top">
                        <p class="text-muted small mb-0">Don't have an account yet? 
                            <a href="<?= url('/register') ?>" class="text-primary fw-semibold text-decoration-none">Create an Account</a>
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

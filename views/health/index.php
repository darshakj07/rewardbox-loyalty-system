<div class="container py-4">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h2 class="fw-bold mb-1"><i class="bi bi-activity text-primary me-2"></i>System Health & Connectivity</h2>
            <p class="text-muted mb-0">Real-time status diagnostics of environment, PHP runtime, and MariaDB database.</p>
        </div>
        <a href="<?= url('/api/health') ?>" target="_blank" class="btn btn-outline-primary btn-sm">
            <i class="bi bi-filetype-json me-1"></i>Raw JSON Endpoint
        </a>
    </div>

    <div class="row g-4">
        <!-- Application Runtime Card -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title mb-0 fw-semibold">
                        <i class="bi bi-layers text-primary me-2"></i>Application Runtime
                    </h5>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-0">
                        <tbody>
                            <tr>
                                <th class="text-muted w-40" scope="row">Application Name</th>
                                <td class="fw-medium"><?= e($app['name']) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted" scope="row">Environment</th>
                                <td>
                                    <span class="badge bg-info-subtle text-info border">
                                        <?= e(strtoupper($app['env'])) ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-muted" scope="row">Debug Mode</th>
                                <td>
                                    <span class="badge <?= $app['debug'] ? 'bg-warning-subtle text-warning border' : 'bg-secondary-subtle text-secondary' ?>">
                                        <?= $app['debug'] ? 'Enabled' : 'Disabled' ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <th class="text-muted" scope="row">PHP Version</th>
                                <td class="fw-semibold text-dark"><?= e($php['version']) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted" scope="row">App Timezone</th>
                                <td><?= e($app['timezone']) ?></td>
                            </tr>
                            <tr>
                                <th class="text-muted" scope="row">Session Lifetime</th>
                                <td><?= e($session['lifetime']) ?> seconds (<?= (int)($session['lifetime'] / 60) ?> min)</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Database Connectivity Card -->
        <div class="col-lg-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0 fw-semibold">
                        <i class="bi bi-database text-success me-2"></i>Database Status
                    </h5>
                    <?php if ($database['connected']): ?>
                        <span class="badge bg-success-subtle text-success border px-2 py-1">
                            <i class="bi bi-check-circle-fill me-1"></i>Connected
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger border px-2 py-1">
                            <i class="bi bi-x-circle-fill me-1"></i>Disconnected
                        </span>
                    <?php endif; ?>
                </div>
                <div class="card-body">
                    <table class="table table-borderless mb-3">
                        <tbody>
                            <tr>
                                <th class="text-muted w-40" scope="row">Database Name</th>
                                <td class="fw-medium"><code><?= e($database['database']) ?></code></td>
                            </tr>
                            <tr>
                                <th class="text-muted" scope="row">Host / Port</th>
                                <td><code><?= e($database['host']) ?>:<?= e($database['port']) ?></code></td>
                            </tr>
                            <tr>
                                <th class="text-muted" scope="row">Database Version</th>
                                <td>
                                    <?php if ($database['connected']): ?>
                                        <span class="fw-medium text-dark"><?= e($database['version']) ?></span>
                                    <?php else: ?>
                                        <span class="text-muted fst-italic">Unavailable (Server offline or DB not imported)</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <?php if ($database['connected']): ?>
                        <div class="alert alert-success d-flex align-items-center mb-0" role="alert">
                            <i class="bi bi-check2-circle fs-4 me-2"></i>
                            <div>
                                <strong>Connection Successful:</strong> PDO connected to MariaDB without errors.
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0" role="alert">
                            <h6 class="alert-heading fw-bold mb-1">
                                <i class="bi bi-exclamation-triangle-fill me-1"></i> Database Not Reachable
                            </h6>
                            <p class="small mb-2 text-dark">
                                Ensure Apache & MySQL are running in <strong>XAMPP Control Panel</strong> and the <code>rewardbox</code> database is imported in <strong>phpMyAdmin</strong>.
                            </p>
                            <div class="small text-danger bg-light p-2 rounded border">
                                <strong>Error Detail:</strong> <?= e($database['error']) ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

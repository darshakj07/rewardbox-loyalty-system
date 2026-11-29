<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="bi bi-shield-exclamation text-danger me-2"></i>Fraud & Security Monitor
        </h2>
        <p class="text-muted mb-0">Live audit of anti-brute-force rate limiting, blocked IPs, and anomalous code claim velocities.</p>
    </div>
</div>

<!-- Security Alert Stats -->
<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-white border-start border-danger border-4">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-danger-subtle text-danger p-3 rounded-3 me-3">
                    <i class="bi bi-slash-circle-fill fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Currently Blocked</small>
                    <h3 class="fw-bold mb-0 text-dark"><?= count($blocked) ?></h3>
                    <small class="text-muted">IPs or accounts under active lockout</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-white border-start border-warning border-4">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-warning-subtle text-warning-emphasis p-3 rounded-3 me-3">
                    <i class="bi bi-speedometer fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Velocity Alerts</small>
                    <h3 class="fw-bold mb-0 text-dark"><?= count($velocityAlerts) ?></h3>
                    <small class="text-muted">&ge; 3 claims in last 30 minutes</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm bg-white border-start border-primary border-4">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-primary-subtle text-primary p-3 rounded-3 me-3">
                    <i class="bi bi-journal-check fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Total Incidents Logged</small>
                    <h3 class="fw-bold mb-0 text-dark"><?= count($incidents) ?></h3>
                    <small class="text-muted">Recorded in rate_limit_logs</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Velocity Alerts Section -->
<?php if (!empty($velocityAlerts)): ?>
    <div class="card border-0 shadow-sm bg-white mb-4 border-start border-warning border-4">
        <div class="card-header bg-white py-3 border-bottom">
            <span class="fw-bold text-dark"><i class="bi bi-exclamation-triangle-fill text-warning me-2"></i>High-Velocity Claim Warnings</span>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th class="ps-4">IP Address</th>
                            <th class="text-center">Recent Claims</th>
                            <th>First Claim</th>
                            <th>Latest Claim</th>
                            <th class="text-end pe-4">Severity</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($velocityAlerts as $alert): ?>
                            <tr>
                                <td class="ps-4 font-monospace fw-bold text-dark"><?= e($alert['claim_ip']) ?></td>
                                <td class="text-center">
                                    <span class="badge bg-warning-subtle text-warning-emphasis fw-bold px-2 py-1">
                                        <?= (int)$alert['recent_claims'] ?> claims
                                    </span>
                                </td>
                                <td class="small text-muted"><?= date('h:i:s A', strtotime($alert['first_claim'])) ?></td>
                                <td class="small text-muted"><?= date('h:i:s A', strtotime($alert['last_claim'])) ?></td>
                                <td class="text-end pe-4">
                                    <span class="badge bg-danger">Anomalous Burst</span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Rate Limiter Logs Table Card -->
<div class="card border-0 shadow-sm bg-white">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">
            <i class="bi bi-list-check me-2 text-primary"></i>Rate Limit & Lockout Incidents
        </span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th scope="col" class="ps-4">Action Type</th>
                    <th scope="col">Identifier / Target IP</th>
                    <th scope="col" class="text-center">Failed Attempts</th>
                    <th scope="col" class="text-center">Status</th>
                    <th scope="col">Last Attempt</th>
                    <th scope="col" class="text-end pe-4">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($incidents)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-shield-check fs-1 d-block mb-2 text-success"></i>
                            No rate limit incidents or security violations recorded. System is operating normally.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($incidents as $inc): ?>
                        <tr>
                            <td class="ps-4">
                                <span class="badge bg-light text-dark border font-monospace">
                                    <?= e($inc['action_key']) ?>
                                </span>
                            </td>
                            <td>
                                <code class="fw-bold text-dark"><?= e($inc['identifier']) ?></code>
                            </td>
                            <td class="text-center font-monospace fw-bold">
                                <?= (int)$inc['attempt_count'] ?>
                            </td>
                            <td class="text-center">
                                <?php if ((int)$inc['is_blocked'] === 1): ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-lock-fill me-1"></i>Blocked
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        Active
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted">
                                <?= date('M d, Y h:i:s A', strtotime($inc['last_attempt_at'])) ?>
                            </td>
                            <td class="text-end pe-4">
                                <?php if ((int)$inc['is_blocked'] === 1): ?>
                                    <form method="POST" action="<?= url('/admin/fraud/unblock') ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$inc['id'] ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success">
                                            <i class="bi bi-unlock me-1"></i>Unblock
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-muted small">No action needed</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

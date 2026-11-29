<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <small class="text-uppercase text-secondary fw-bold" style="font-size: 0.75rem;">Factory Administration Console</small>
        <h2 class="fw-bold mb-1">
            <i class="bi bi-speedometer2 text-primary me-2"></i>Executive Loyalty Analytics
        </h2>
        <p class="text-muted mb-0">Real-time overview of factory product claims, customer redemptions, and points velocity.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= url('/admin/batches/create') ?>" class="btn btn-primary px-3 shadow-sm">
            <i class="bi bi-qr-code me-1"></i>Generate Code Batch
        </a>
        <a href="<?= url('/admin/fraud') ?>" class="btn btn-outline-danger px-3">
            <i class="bi bi-shield-exclamation me-1"></i>Fraud Alerts
        </a>
    </div>
</div>

<!-- KPI Metric Cards Row -->
<div class="row g-3 mb-4">
    <!-- Total Customers -->
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-primary-subtle text-primary p-3 rounded-3 me-3">
                    <i class="bi bi-people-fill fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Verified Customers</small>
                    <h3 class="fw-bold mb-0 text-dark"><?= (int)($kpis['total_customers'] ?? 0) ?></h3>
                </div>
            </div>
        </div>
    </div>

    <!-- Claim Rate -->
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-success-subtle text-success p-3 rounded-3 me-3">
                    <i class="bi bi-box2-heart-fill fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Boxes Claimed</small>
                    <h3 class="fw-bold mb-0 text-dark">
                        <?= (int)($kpis['codes_claimed'] ?? 0) ?>
                        <small class="fs-6 text-muted fw-normal">/ <?= (int)($kpis['codes_generated'] ?? 0) ?></small>
                    </h3>
                    <small class="text-success fw-bold"><?= $kpis['claim_rate_percent'] ?? 0 ?>% Claim Rate</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Points in Circulation -->
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-warning-subtle text-warning-emphasis p-3 rounded-3 me-3">
                    <i class="bi bi-coin fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Points in Circulation</small>
                    <h3 class="fw-bold mb-0 text-dark"><?= number_format((int)($kpis['points_in_circulation'] ?? 0)) ?></h3>
                    <small class="text-muted"><?= number_format((int)($kpis['points_claimed_total'] ?? 0)) ?> total issued</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Pending Redemptions -->
    <div class="col-sm-6 col-xl-3">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-danger-subtle text-danger p-3 rounded-3 me-3">
                    <i class="bi bi-inbox-fill fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Pending Redemptions</small>
                    <h3 class="fw-bold mb-0 <?= !empty($kpis['pending_redemptions']) ? 'text-danger' : 'text-dark' ?>">
                        <?= (int)($kpis['pending_redemptions'] ?? 0) ?>
                    </h3>
                    <small class="text-muted"><?= (int)($kpis['total_redemptions'] ?? 0) ?> lifetime orders</small>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Visualization Row -->
<div class="row g-4 mb-4">
    <!-- Chart 1: Claims vs Redemptions Trend -->
    <div class="col-lg-7">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="bi bi-graph-up me-2 text-primary"></i>Activity Trends (Last 7 Days)
                </span>
                <span class="badge bg-light text-muted border">Claims vs Redemptions</span>
            </div>
            <div class="card-body p-4">
                <div style="height: 280px; position: relative;">
                    <canvas id="claimsRedemptionsChart"></canvas>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart 2: Points Velocity -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="bi bi-bar-chart-line me-2 text-warning-emphasis"></i>Points Velocity
                </span>
                <span class="badge bg-light text-muted border">Earned vs Spent</span>
            </div>
            <div class="card-body p-4">
                <div style="height: 280px; position: relative;">
                    <canvas id="pointsVelocityChart"></canvas>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Top Products Table & Quick Actions -->
<div class="row g-4">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm bg-white">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">
                    <i class="bi bi-trophy me-2 text-warning"></i>Top Claimed Products
                </span>
                <a href="<?= url('/admin/products') ?>" class="small text-decoration-none">Manage Catalog &rarr;</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light small text-uppercase text-secondary">
                        <tr>
                            <th scope="col" class="ps-4">Product Name</th>
                            <th scope="col">SKU</th>
                            <th scope="col" class="text-center">Points/Box</th>
                            <th scope="col" class="text-center">Boxes Claimed</th>
                            <th scope="col" class="text-end pe-4">Points Awarded</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($topProducts)): ?>
                            <tr>
                                <td colspan="5" class="text-center py-4 text-muted">
                                    No products have been claimed yet.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($topProducts as $idx => $tp): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="d-flex align-items-center">
                                            <span class="badge bg-light text-dark border me-2">#<?= $idx + 1 ?></span>
                                            <span class="fw-bold text-dark"><?= e($tp['name']) ?></span>
                                        </div>
                                    </td>
                                    <td><code><?= e($tp['sku']) ?></code></td>
                                    <td class="text-center font-monospace">+<?= (int)$tp['points_per_box'] ?></td>
                                    <td class="text-center">
                                        <span class="badge bg-primary-subtle text-primary fw-bold px-2 py-1">
                                            <?= (int)$tp['claimed_count'] ?> boxes
                                        </span>
                                    </td>
                                    <td class="text-end pe-4 font-monospace fw-bold text-success">
                                        <?= number_format((int)$tp['total_points_awarded']) ?> pts
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- System Quick Links -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm bg-white mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <span class="fw-bold text-dark"><i class="bi bi-shield-check me-2 text-primary"></i>Security & Administration</span>
            </div>
            <div class="card-body p-3">
                <div class="list-group list-group-flush">
                    <a href="<?= url('/admin/fraud') ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-2 py-3 border-0 rounded-2 mb-1">
                        <div>
                            <div class="fw-bold text-dark"><i class="bi bi-shield-exclamation text-danger me-2"></i>Fraud Monitor</div>
                            <small class="text-muted">Inspect blocked IPs & rate-limit events</small>
                        </div>
                        <i class="bi bi-chevron-right text-muted"></i>
                    </a>
                    <a href="<?= url('/admin/audit-logs') ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-2 py-3 border-0 rounded-2 mb-1">
                        <div>
                            <div class="fw-bold text-dark"><i class="bi bi-journal-text text-primary me-2"></i>Audit Logs</div>
                            <small class="text-muted">Immutable event trail for security audits</small>
                        </div>
                        <i class="bi bi-chevron-right text-muted"></i>
                    </a>
                    <a href="<?= url('/admin/redemptions') ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center px-2 py-3 border-0 rounded-2">
                        <div>
                            <div class="fw-bold text-dark"><i class="bi bi-inbox text-warning-emphasis me-2"></i>Redemption Orders</div>
                            <small class="text-muted">Fulfill pending customer reward orders</small>
                        </div>
                        <i class="bi bi-chevron-right text-muted"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Chart.js Script -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.2/dist/chart.umd.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const trendLabels = <?= json_encode($trends['labels'] ?? []) ?>;
    const claimsData = <?= json_encode($trends['claims'] ?? []) ?>;
    const redemptionsData = <?= json_encode($trends['redemptions'] ?? []) ?>;
    const pointsEarnedData = <?= json_encode($trends['points_earned'] ?? []) ?>;
    const pointsSpentData = <?= json_encode($trends['points_spent'] ?? []) ?>;

    // 1. Claims vs Redemptions Line Chart
    const ctx1 = document.getElementById('claimsRedemptionsChart');
    if (ctx1 && typeof Chart !== 'undefined') {
        new Chart(ctx1, {
            type: 'line',
            data: {
                labels: trendLabels,
                datasets: [
                    {
                        label: 'Boxes Claimed',
                        data: claimsData,
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.1)',
                        tension: 0.3,
                        fill: true,
                        pointRadius: 4,
                        borderWidth: 2
                    },
                    {
                        label: 'Reward Redemptions',
                        data: redemptionsData,
                        borderColor: '#dc2626',
                        backgroundColor: 'rgba(220, 38, 38, 0.05)',
                        tension: 0.3,
                        fill: true,
                        pointRadius: 4,
                        borderWidth: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }

    // 2. Points Velocity Bar Chart
    const ctx2 = document.getElementById('pointsVelocityChart');
    if (ctx2 && typeof Chart !== 'undefined') {
        new Chart(ctx2, {
            type: 'bar',
            data: {
                labels: trendLabels,
                datasets: [
                    {
                        label: 'Points Earned (+)',
                        data: pointsEarnedData,
                        backgroundColor: '#10b981',
                        borderRadius: 4
                    },
                    {
                        label: 'Points Spent (-)',
                        data: pointsSpentData,
                        backgroundColor: '#f59e0b',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'top' }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { precision: 0 }
                    }
                }
            }
        });
    }
});
</script>

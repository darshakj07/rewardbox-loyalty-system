<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="bi bi-clock-history text-primary me-2"></i>Points Ledger History
        </h2>
        <p class="text-muted mb-0">Complete audit trail of all loyalty points earned, redeemed, and credited to your account.</p>
    </div>
    <div>
        <a href="<?= url('/claim') ?>" class="btn btn-primary px-3 shadow-sm">
            <i class="bi bi-qr-code-scan me-1"></i>Claim More Points
        </a>
    </div>
</div>

<!-- Summary Metrics -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-warning-subtle text-warning-emphasis p-3 rounded-3 me-3">
                    <i class="bi bi-coin fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Available Balance</small>
                    <h4 class="fw-bold mb-0 text-dark"><?= (int)$stats['current_balance'] ?></h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-success-subtle text-success p-3 rounded-3 me-3">
                    <i class="bi bi-arrow-up-right-circle fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Total Earned</small>
                    <h4 class="fw-bold mb-0 text-success">+<?= (int)$stats['total_earned'] ?></h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-danger-subtle text-danger p-3 rounded-3 me-3">
                    <i class="bi bi-arrow-down-left-circle fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Total Redeemed</small>
                    <h4 class="fw-bold mb-0 text-danger">-<?= (int)$stats['total_redeemed'] ?></h4>
                </div>
            </div>
        </div>
    </div>
    <div class="col-sm-6 col-lg-3">
        <div class="card border-0 shadow-sm bg-white h-100">
            <div class="card-body p-3 d-flex align-items-center">
                <div class="bg-primary-subtle text-primary p-3 rounded-3 me-3">
                    <i class="bi bi-box-seam fs-3"></i>
                </div>
                <div>
                    <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Boxes Claimed</small>
                    <h4 class="fw-bold mb-0 text-primary"><?= (int)$stats['codes_claimed_count'] ?></h4>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Ledger Transactions Table Card -->
<div class="card border-0 shadow-sm bg-white">
    <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between flex-wrap gap-2">
        <span class="fw-bold text-dark">
            <i class="bi bi-journal-text me-1 text-primary"></i>Ledger Transactions (<?= (int)$total ?> total)
        </span>
        
        <!-- Filter Form -->
        <form method="GET" action="<?= url('/customer/history') ?>" class="d-flex align-items-center gap-2">
            <select name="type" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="">All Transactions</option>
                <option value="earned_claim" <?= ($typeFilter ?? '') === 'earned_claim' ? 'selected' : '' ?>>Product Claims (+)</option>
                <option value="redeemed_hold" <?= ($typeFilter ?? '') === 'redeemed_hold' ? 'selected' : '' ?>>Redemption Hold (-)</option>
                <option value="redeemed_fulfill" <?= ($typeFilter ?? '') === 'redeemed_fulfill' ? 'selected' : '' ?>>Redemption Fulfill</option>
                <option value="redeemed_refund" <?= ($typeFilter ?? '') === 'redeemed_refund' ? 'selected' : '' ?>>Refunds (+)</option>
                <option value="admin_adjustment" <?= ($typeFilter ?? '') === 'admin_adjustment' ? 'selected' : '' ?>>Admin Adjustments</option>
            </select>
            <?php if (!empty($typeFilter)): ?>
                <a href="<?= url('/customer/history') ?>" class="btn btn-sm btn-outline-secondary" title="Clear filter">
                    <i class="bi bi-x-lg"></i>
                </a>
            <?php endif; ?>
        </form>
    </div>

    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th scope="col" class="ps-4">ID</th>
                    <th scope="col">Date & Time</th>
                    <th scope="col">Type</th>
                    <th scope="col">Description</th>
                    <th scope="col" class="text-end">Points Delta</th>
                    <th scope="col" class="text-end pe-4">Balance After</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($transactions)): ?>
                    <tr>
                        <td colspan="6" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                            No points transactions found.
                            <div class="mt-2">
                                <a href="<?= url('/claim') ?>" class="btn btn-sm btn-primary">Claim your first box code</a>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($transactions as $tx): ?>
                        <tr>
                            <td class="ps-4 text-muted small">#<?= (int)$tx['id'] ?></td>
                            <td>
                                <div class="fw-medium text-dark"><?= date('M d, Y', strtotime($tx['created_at'])) ?></div>
                                <div class="small text-muted"><?= date('h:i A', strtotime($tx['created_at'])) ?></div>
                            </td>
                            <td>
                                <?php if ($tx['transaction_type'] === 'earned_claim'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-arrow-up me-1"></i>Box Claim
                                    </span>
                                <?php elseif ($tx['transaction_type'] === 'redeemed_hold'): ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-lock me-1"></i>Redeem Hold
                                    </span>
                                <?php elseif ($tx['transaction_type'] === 'redeemed_fulfill'): ?>
                                    <span class="badge bg-secondary-subtle text-secondary border">
                                        <i class="bi bi-check2-circle me-1"></i>Fulfilled
                                    </span>
                                <?php elseif ($tx['transaction_type'] === 'redeemed_refund'): ?>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                        <i class="bi bi-arrow-counterclockwise me-1"></i>Refunded
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border">
                                        <i class="bi bi-gear me-1"></i>Adjustment
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="fw-medium text-dark"><?= e($tx['description']) ?></span>
                            </td>
                            <td class="text-end font-monospace fw-bold fs-6">
                                <?php if ((int)$tx['points'] > 0): ?>
                                    <span class="text-success">+<?= (int)$tx['points'] ?></span>
                                <?php elseif ((int)$tx['points'] < 0): ?>
                                    <span class="text-danger"><?= (int)$tx['points'] ?></span>
                                <?php else: ?>
                                    <span class="text-muted">0</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4 font-monospace fw-semibold text-secondary">
                                <?= (int)$tx['balance_after'] ?> pts
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center">
            <span class="small text-muted">Showing page <?= $page ?> of <?= $totalPages ?></span>
            <nav aria-label="Points history pagination">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= url('/customer/history?page=' . ($page - 1) . ($typeFilter ? '&type=' . urlencode($typeFilter) : '')) ?>">Previous</a>
                    </li>
                    <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= url('/customer/history?page=' . $p . ($typeFilter ? '&type=' . urlencode($typeFilter) : '')) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= url('/customer/history?page=' . ($page + 1) . ($typeFilter ? '&type=' . urlencode($typeFilter) : '')) ?>">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

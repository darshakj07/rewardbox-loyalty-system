<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="bi bi-inboxes text-primary me-2"></i>Customer Redemptions Management
        </h2>
        <p class="text-muted mb-0">Review customer reward orders, approve fulfillment requests, and track voucher code redemptions.</p>
    </div>
</div>

<!-- Filters Card -->
<div class="card border-0 shadow-sm bg-white mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= url('/admin/redemptions') ?>" class="row g-2 align-items-center">
            <div class="col-md-3">
                <select name="status" class="form-select" onchange="this.form.submit()">
                    <option value="">All Statuses</option>
                    <option value="pending" <?= ($status ?? '') === 'pending' ? 'selected' : '' ?>>Pending Review</option>
                    <option value="approved" <?= ($status ?? '') === 'approved' ? 'selected' : '' ?>>Approved</option>
                    <option value="fulfilled" <?= ($status ?? '') === 'fulfilled' ? 'selected' : '' ?>>Fulfilled</option>
                    <option value="rejected" <?= ($status ?? '') === 'rejected' ? 'selected' : '' ?>>Rejected</option>
                </select>
            </div>
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search by voucher, customer name, email..." value="<?= e($search ?? '') ?>">
                </div>
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-secondary px-3">Filter</button>
                <?php if (!empty($status) || !empty($search)): ?>
                    <a href="<?= url('/admin/redemptions') ?>" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Redemptions Table -->
<div class="card border-0 shadow-sm bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th scope="col" class="ps-4">Voucher Code</th>
                    <th scope="col">Customer</th>
                    <th scope="col">Reward Item</th>
                    <th scope="col" class="text-center">Points</th>
                    <th scope="col" class="text-center">Status</th>
                    <th scope="col">Date Submitted</th>
                    <th scope="col" class="text-end pe-4">Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($redemptions)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                            No redemption requests found matching your filter criteria.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($redemptions as $rdm): ?>
                        <tr>
                            <td class="ps-4">
                                <code class="fw-bold text-primary fs-6"><?= e($rdm['redemption_code']) ?></code>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= e($rdm['user_name']) ?></div>
                                <small class="text-muted"><?= e($rdm['user_email']) ?></small>
                            </td>
                            <td>
                                <div class="fw-medium text-dark"><?= e($rdm['reward_name']) ?></div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-warning-subtle text-warning-emphasis fw-bold">
                                    <i class="bi bi-coin me-1"></i><?= (int)$rdm['points_spent'] ?> pts
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if ($rdm['status'] === 'pending'): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        <i class="bi bi-hourglass-split me-1"></i>Pending
                                    </span>
                                <?php elseif ($rdm['status'] === 'approved'): ?>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                        <i class="bi bi-check-circle me-1"></i>Approved
                                    </span>
                                <?php elseif ($rdm['status'] === 'fulfilled'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-patch-check me-1"></i>Fulfilled
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-x-circle me-1"></i>Rejected
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-muted">
                                <div><?= date('M d, Y', strtotime($rdm['created_at'])) ?></div>
                                <div><?= date('h:i A', strtotime($rdm['created_at'])) ?></div>
                            </td>
                            <td class="text-end pe-4">
                                <a href="<?= url('/admin/redemptions/view?id=' . $rdm['id']) ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i>Manage
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="bi bi-gift text-primary me-2"></i>Rewards Catalog Management
        </h2>
        <p class="text-muted mb-0">Configure available loyalty merchandise, voucher codes, point redemption costs, and stock levels.</p>
    </div>
    <div>
        <a href="<?= url('/admin/rewards/create') ?>" class="btn btn-primary px-3 shadow-sm">
            <i class="bi bi-plus-circle me-1"></i>Add New Reward
        </a>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card border-0 shadow-sm bg-white mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= url('/admin/rewards') ?>" class="row g-2 align-items-center">
            <div class="col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search rewards by name or description..." value="<?= e($search ?? '') ?>">
                </div>
            </div>
            <div class="col-md-auto">
                <button type="submit" class="btn btn-secondary px-3">Filter</button>
                <?php if (!empty($search)): ?>
                    <a href="<?= url('/admin/rewards') ?>" class="btn btn-outline-secondary">Reset</a>
                <?php endif; ?>
            </div>
        </form>
    </div>
</div>

<!-- Rewards Catalog Table -->
<div class="card border-0 shadow-sm bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th scope="col" class="ps-4">Reward Item</th>
                    <th scope="col" class="text-center">Points Required</th>
                    <th scope="col" class="text-center">Stock</th>
                    <th scope="col" class="text-center">Status</th>
                    <th scope="col" class="text-end pe-4">Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($rewards)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-gift fs-1 d-block mb-2 text-secondary"></i>
                            No reward items found. Click "Add New Reward" to stock your first loyalty item.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($rewards as $r): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center">
                                    <div class="bg-primary-subtle text-primary p-2 rounded-3 me-3 text-center" style="width: 44px; height: 44px;">
                                        <i class="bi bi-gift fs-4"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark"><?= e($r['name']) ?></div>
                                        <small class="text-muted d-block text-truncate" style="max-width: 320px;">
                                            <?= e($r['description'] ?? 'No description provided') ?>
                                        </small>
                                    </div>
                                </div>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-warning-subtle text-warning-emphasis fs-6 fw-bold px-3 py-1 rounded-pill">
                                    <i class="bi bi-coin me-1"></i><?= (int)$r['points_required'] ?> pts
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if ((int)$r['stock_quantity'] > 0): ?>
                                    <span class="badge bg-success-subtle text-success px-2 py-1">
                                        <?= (int)$r['stock_quantity'] ?> units
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger px-2 py-1">
                                        Out of Stock
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <?php if ((int)$r['is_active'] === 1): ?>
                                    <span class="badge bg-success">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end align-items-center gap-2">
                                    <a href="<?= url('/admin/rewards/edit?id=' . $r['id']) ?>" class="btn btn-sm btn-outline-primary" title="Edit Reward">
                                        <i class="bi bi-pencil me-1"></i>Edit
                                    </a>
                                    <form method="POST" action="<?= url('/admin/rewards/toggle-status') ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int)$r['id'] ?>">
                                        <?php if ((int)$r['is_active'] === 1): ?>
                                            <button type="submit" class="btn btn-sm btn-outline-warning" title="Deactivate Item">
                                                <i class="bi bi-pause-circle"></i>
                                            </button>
                                        <?php else: ?>
                                            <button type="submit" class="btn btn-sm btn-outline-success" title="Activate Item">
                                                <i class="bi bi-play-circle"></i>
                                            </button>
                                        <?php endif; ?>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

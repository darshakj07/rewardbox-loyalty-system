<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Products & SKUs</h2>
        <p class="text-secondary mb-0">Manage manufacturing item models, SKUs, and loyalty points per box.</p>
    </div>
    <a href="<?= url('/admin/products/create') ?>" class="btn btn-primary">
        <i class="bi bi-plus-circle me-1"></i>Add New Product
    </a>
</div>

<div class="card border-0 shadow-sm rounded-3 bg-white">
    <div class="card-body p-0">
        <?php if (empty($products)): ?>
            <div class="text-center py-5">
                <i class="bi bi-boxes fs-1 text-muted"></i>
                <h5 class="fw-semibold text-dark mt-3">No Products Registered</h5>
                <p class="text-muted small">Create your first manufacturing product model to begin generating code batches.</p>
                <a href="<?= url('/admin/products/create') ?>" class="btn btn-primary btn-sm mt-2">
                    <i class="bi bi-plus-lg me-1"></i>Add Product
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-secondary">
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Product Name</th>
                            <th>SKU</th>
                            <th>Points / Box</th>
                            <th>Status</th>
                            <th>Created</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($products as $p): ?>
                            <tr>
                                <td class="ps-4 text-muted fw-bold">#<?= (int)$p['id'] ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($p['name']) ?></div>
                                    <?php if (!empty($p['description'])): ?>
                                        <small class="text-muted text-truncate d-inline-block" style="max-width: 280px;">
                                            <?= e($p['description']) ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <code class="bg-light px-2 py-1 rounded text-primary fw-bold"><?= e($p['sku']) ?></code>
                                </td>
                                <td>
                                    <span class="badge bg-warning-subtle text-dark border px-2 py-1">
                                        <i class="bi bi-coin me-1 text-warning"></i><?= (int)$p['points_per_box'] ?> pts
                                    </span>
                                </td>
                                <td>
                                    <?php if ((int)$p['is_active'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success border">
                                            <i class="bi bi-check-circle me-1"></i>Active
                                        </span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border">
                                            <i class="bi bi-dash-circle me-1"></i>Inactive
                                        </span>
                                    <?php endif; ?>
                                </td>
                                <td class="small text-muted">
                                    <?= date('M d, Y', strtotime($p['created_at'])) ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="d-inline-flex gap-2">
                                        <a href="<?= url('/admin/products/edit?id=' . (int)$p['id']) ?>" class="btn btn-sm btn-outline-secondary" title="Edit Product">
                                            <i class="bi bi-pencil-square"></i>
                                        </a>

                                        <form action="<?= url('/admin/products/toggle-status') ?>" method="POST" class="d-inline">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int)$p['id'] ?>">
                                            <button type="submit" class="btn btn-sm <?= (int)$p['is_active'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>" title="<?= (int)$p['is_active'] === 1 ? 'Deactivate Product' : 'Activate Product' ?>">
                                                <i class="bi <?= (int)$p['is_active'] === 1 ? 'bi-toggle-on' : 'bi-toggle-off' ?>"></i>
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>
</div>

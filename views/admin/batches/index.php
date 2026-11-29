<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h2 class="fw-bold text-dark mb-1">Code Batches & Packaging</h2>
        <p class="text-secondary mb-0">Generate, track, and export cryptographic product claim codes for box packaging.</p>
    </div>
    <a href="<?= url('/admin/batches/create') ?>" class="btn btn-primary">
        <i class="bi bi-qr-code-scan me-1"></i>Generate New Batch
    </a>
</div>

<div class="card border-0 shadow-sm rounded-3 bg-white">
    <div class="card-body p-0">
        <?php if (empty($batches)): ?>
            <div class="text-center py-5">
                <i class="bi bi-qr-code fs-1 text-muted"></i>
                <h5 class="fw-semibold text-dark mt-3">No Code Batches Generated Yet</h5>
                <p class="text-muted small">Select an active manufacturing product and generate a batch of unique claim codes.</p>
                <a href="<?= url('/admin/batches/create') ?>" class="btn btn-primary btn-sm mt-2">
                    <i class="bi bi-plus-lg me-1"></i>Generate First Batch
                </a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light text-uppercase small text-secondary">
                        <tr>
                            <th class="ps-4">Batch Lot #</th>
                            <th>Product Model</th>
                            <th>Quantity</th>
                            <th>Points / Code</th>
                            <th>Claimed Status</th>
                            <th>Created By</th>
                            <th>Date</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($batches as $b): 
                            $claimed = (int)$b['claimed_count'];
                            $total = (int)$b['quantity_generated'];
                            $pct = $total > 0 ? (int)round(($claimed / $total) * 100) : 0;
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <code class="fw-bold text-primary fs-6"><?= e($b['batch_number']) ?></code>
                                    <?php if (!empty($b['notes'])): ?>
                                        <small class="text-muted d-block"><?= e($b['notes']) ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= e($b['product_name']) ?></div>
                                    <small class="text-muted"><?= e($b['product_sku']) ?></small>
                                </td>
                                <td>
                                    <span class="fw-bold text-dark"><?= number_format($total) ?></span>
                                    <small class="text-muted">boxes</small>
                                </td>
                                <td>
                                    <span class="badge bg-warning-subtle text-dark border">
                                        <i class="bi bi-coin text-warning me-1"></i><?= (int)$b['points_per_code'] ?> pts
                                    </span>
                                </td>
                                <td style="min-width: 140px;">
                                    <div class="d-flex justify-content-between small text-muted mb-1">
                                        <span><?= $claimed ?> claimed</span>
                                        <span><?= $pct ?>%</span>
                                    </div>
                                    <div class="progress" style="height: 6px;">
                                        <div class="progress-bar bg-success" role="progressbar" style="width: <?= $pct ?>%"></div>
                                    </div>
                                </td>
                                <td class="small text-secondary">
                                    <i class="bi bi-person me-1"></i><?= e($b['creator_name']) ?>
                                </td>
                                <td class="small text-muted">
                                    <?= date('M d, Y', strtotime($b['created_at'])) ?>
                                </td>
                                <td class="text-end pe-4">
                                    <div class="btn-group btn-group-sm">
                                        <a href="<?= url('/admin/batches/view?id=' . (int)$b['id']) ?>" class="btn btn-outline-primary" title="View Batch & Codes">
                                            <i class="bi bi-eye me-1"></i>Details
                                        </a>
                                        <a href="<?= url('/admin/batches/export?id=' . (int)$b['id']) ?>" class="btn btn-outline-secondary" title="Export Packaging">
                                            <i class="bi bi-download"></i>
                                        </a>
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

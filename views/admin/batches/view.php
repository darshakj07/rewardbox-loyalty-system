<div class="container-fluid p-0">
    <div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="fw-bold text-dark mb-0"><?= e($batch['batch_number']) ?></h2>
                <span class="badge bg-primary-subtle text-primary border fs-6">Manufacturing Lot</span>
            </div>
            <p class="text-secondary mb-0">
                Product: <strong><?= e($batch['product_name']) ?></strong> (SKU: <code><?= e($batch['product_sku']) ?></code>) &bull; Created <?= date('M d, Y H:i', strtotime($batch['created_at'])) ?> by <?= e($batch['creator_name']) ?>
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= url('/admin/batches/export?id=' . (int)$batch['id']) ?>" class="btn btn-primary">
                <i class="bi bi-download me-1"></i>Packaging Export
            </a>
            <a href="<?= url('/admin/batches/print-packaging?id=' . (int)$batch['id']) ?>" target="_blank" class="btn btn-outline-secondary">
                <i class="bi bi-printer me-1"></i>Print Cards
            </a>
            <a href="<?= url('/admin/batches') ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i>
            </a>
        </div>
    </div>

    <!-- Metric Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3">
                <span class="text-muted small text-uppercase fw-semibold">Total Generated</span>
                <h3 class="fw-bold text-dark mb-0 mt-1"><?= number_format((int)$batch['quantity_generated']) ?></h3>
                <small class="text-secondary">Physical boxes in lot</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3">
                <span class="text-muted small text-uppercase fw-semibold">Points Per Code</span>
                <h3 class="fw-bold text-warning mb-0 mt-1"><?= (int)$batch['points_per_code'] ?> pts</h3>
                <small class="text-secondary">Loyalty credit per box</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3">
                <span class="text-muted small text-uppercase fw-semibold">Claimed Codes</span>
                <h3 class="fw-bold text-success mb-0 mt-1"><?= number_format((int)$batch['claimed_count']) ?></h3>
                <small class="text-secondary"><?= (int)$batch['quantity_generated'] > 0 ? round(((int)$batch['claimed_count'] / (int)$batch['quantity_generated']) * 100, 1) : 0 ?>% redemption rate</small>
            </div>
        </div>
        <div class="col-sm-6 col-lg-3">
            <div class="card border-0 shadow-sm rounded-3 bg-white p-3">
                <span class="text-muted small text-uppercase fw-semibold">Total Points Pool</span>
                <h3 class="fw-bold text-primary mb-0 mt-1"><?= number_format((int)$batch['quantity_generated'] * (int)$batch['points_per_code']) ?></h3>
                <small class="text-secondary">Max loyalty liability</small>
            </div>
        </div>
    </div>

    <!-- Security Info Banner -->
    <div class="alert alert-light border shadow-sm d-flex align-items-center mb-4 py-2 px-3 small text-secondary">
        <i class="bi bi-shield-lock-fill text-warning fs-4 me-3"></i>
        <div>
            <strong>Cryptographic Protection Active:</strong> For security against database compromise, the actual redeemable secret codes are stored as irreversible <code>SHA-256</code> hashes. Plain codes are only exposed during initial packaging export for factory printing.
        </div>
    </div>

    <!-- Codes Listing Table -->
    <div class="card border-0 shadow-sm rounded-3 bg-white">
        <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
            <h5 class="card-title fw-bold mb-0">
                <i class="bi bi-upc-scan text-primary me-2"></i>Generated Box Identifiers
            </h5>
            <small class="text-muted">Displaying first <?= count($codes) ?> box codes</small>
        </div>
        <div class="card-body p-0">
            <?php if (empty($codes)): ?>
                <div class="text-center py-5 text-muted">No codes found for this batch.</div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light text-uppercase small text-secondary">
                            <tr>
                                <th class="ps-4">#</th>
                                <th>Public Box UID (QR Identity)</th>
                                <th>Prefix Hint</th>
                                <th>Points</th>
                                <th>Status</th>
                                <th>Claim Date</th>
                                <th class="pe-4">Claimed From IP</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $i = 1; foreach ($codes as $c): ?>
                                <tr>
                                    <td class="ps-4 text-muted small"><?= $i++ ?></td>
                                    <td>
                                        <code class="text-primary fw-bold"><?= e($c['public_box_uid']) ?></code>
                                    </td>
                                    <td>
                                        <span class="badge bg-light text-dark border">RB-<?= e($c['secret_code_prefix']) ?>-****</span>
                                    </td>
                                    <td>
                                        <span class="badge bg-warning-subtle text-dark border">
                                            <?= (int)$c['points_value'] ?> pts
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($c['status'] === 'active'): ?>
                                            <span class="badge bg-success-subtle text-success border">
                                                <i class="bi bi-check-circle me-1"></i>Active (Unclaimed)
                                            </span>
                                        <?php elseif ($c['status'] === 'claimed'): ?>
                                            <span class="badge bg-secondary-subtle text-secondary border">
                                                <i class="bi bi-check2-all me-1"></i>Claimed
                                            </span>
                                        <?php else: ?>
                                            <span class="badge bg-danger-subtle text-danger border">
                                                <i class="bi bi-x-circle me-1"></i>Revoked
                                            </span>
                                        <?php endif; ?>
                                    </td>
                                    <td class="small text-muted">
                                        <?= $c['claimed_at'] ? date('M d, Y H:i', strtotime($c['claimed_at'])) : '&mdash;' ?>
                                    </td>
                                    <td class="pe-4 small text-muted">
                                        <?= $c['claim_ip'] ? e($c['claim_ip']) : '&mdash;' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

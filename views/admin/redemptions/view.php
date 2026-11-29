<div class="row justify-content-center">
    <div class="col-lg-9 col-xl-8">
        <!-- Header -->
        <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
            <div>
                <h2 class="fw-bold mb-1">
                    <i class="bi bi-ticket-perforated text-primary me-2"></i>Redemption Details
                </h2>
                <div class="text-muted">
                    Voucher Code: <code class="fw-bold text-primary fs-6"><?= e($redemption['redemption_code']) ?></code>
                </div>
            </div>
            <div>
                <a href="<?= url('/admin/redemptions') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back to Redemptions
                </a>
            </div>
        </div>

        <!-- Main Details Card -->
        <div class="card border-0 shadow-sm bg-white mb-4">
            <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
                <span class="fw-bold text-dark">Order Information</span>
                <div>
                    <?php if ($redemption['status'] === 'pending'): ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-2">
                            <i class="bi bi-hourglass-split me-1"></i>Pending Review
                        </span>
                    <?php elseif ($redemption['status'] === 'approved'): ?>
                        <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle px-3 py-2">
                            <i class="bi bi-check-circle me-1"></i>Approved
                        </span>
                    <?php elseif ($redemption['status'] === 'fulfilled'): ?>
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2">
                            <i class="bi bi-patch-check me-1"></i>Fulfilled
                        </span>
                    <?php else: ?>
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-2">
                            <i class="bi bi-x-circle me-1"></i>Rejected / Cancelled
                        </span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="card-body p-4">
                <div class="row g-4">
                    <!-- Reward Item Info -->
                    <div class="col-md-6 border-end-md">
                        <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Reward Item</small>
                        <h4 class="fw-bold text-dark mt-1 mb-2"><?= e($redemption['reward_name']) ?></h4>
                        <div class="mb-3">
                            <span class="badge bg-warning-subtle text-warning-emphasis fw-bold fs-6 px-3 py-1 rounded-pill">
                                <i class="bi bi-coin me-1"></i><?= (int)$redemption['points_spent'] ?> Points Deducted
                            </span>
                        </div>
                        <div class="small text-muted mb-2">
                            <strong>Date Submitted:</strong> <?= date('F j, Y \a\t h:i A', strtotime($redemption['created_at'])) ?>
                        </div>
                        <?php if (!empty($redemption['processed_at'])): ?>
                            <div class="small text-muted">
                                <strong>Last Processed:</strong> <?= date('F j, Y \a\t h:i A', strtotime($redemption['processed_at'])) ?>
                                <?php if (!empty($redemption['admin_name'])): ?>
                                    by <?= e($redemption['admin_name']) ?>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Customer Info -->
                    <div class="col-md-6">
                        <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Customer Details</small>
                        <h5 class="fw-bold text-dark mt-1 mb-1"><?= e($redemption['user_name']) ?></h5>
                        <div class="small text-muted mb-1">
                            <i class="bi bi-envelope me-1"></i><?= e($redemption['user_email']) ?>
                        </div>
                        <div class="small text-muted mb-3">
                            <i class="bi bi-telephone me-1"></i><?= e($redemption['user_phone'] ?? 'Phone not provided') ?>
                        </div>

                        <div class="p-3 bg-light rounded-3 border">
                            <small class="text-muted text-uppercase fw-bold d-block mb-1" style="font-size: 0.7rem;">Delivery Address / Instructions</small>
                            <div class="small text-dark">
                                <?= !empty($redemption['shipping_address']) ? nl2br(e($redemption['shipping_address'])) : '<em class="text-muted">No shipping address specified.</em>' ?>
                            </div>
                        </div>

                        <?php if (!empty($redemption['notes'])): ?>
                            <div class="mt-2 small text-muted">
                                <strong>Customer Notes:</strong> <?= e($redemption['notes']) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <?php if (!empty($redemption['admin_notes'])): ?>
                    <div class="alert alert-secondary mt-4 mb-0">
                        <strong>Administrative Notes:</strong>
                        <div class="small mt-1"><?= nl2br(e($redemption['admin_notes'])) ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Status Management Action Card -->
        <div class="card border-0 shadow-sm bg-white mb-4">
            <div class="card-header bg-white py-3 border-bottom">
                <h5 class="card-title fw-bold mb-0">
                    <i class="bi bi-sliders text-primary me-2"></i>Update Order Status
                </h5>
            </div>
            <div class="card-body p-4">
                <form method="POST" action="<?= url('/admin/redemptions/update-status') ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int)$redemption['id'] ?>">

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="status" class="form-label fw-bold">Select New Status</label>
                            <select name="status" id="status" class="form-select" required>
                                <option value="pending" <?= $redemption['status'] === 'pending' ? 'selected' : '' ?>>Pending Review</option>
                                <option value="approved" <?= $redemption['status'] === 'approved' ? 'selected' : '' ?>>Approved (Prepare for delivery)</option>
                                <option value="fulfilled" <?= $redemption['status'] === 'fulfilled' ? 'selected' : '' ?>>Fulfilled (Dispatched / Delivered)</option>
                                <option value="rejected" <?= $redemption['status'] === 'rejected' ? 'selected' : '' ?>>Rejected (Cancel & Refund Points)</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="admin_notes" class="form-label fw-bold">Admin Internal Notes</label>
                            <input type="text" 
                                   name="admin_notes" 
                                   id="admin_notes" 
                                   class="form-control" 
                                   placeholder="e.g. Dispatched via courier tracking #123456"
                                   value="<?= e($redemption['admin_notes'] ?? '') ?>">
                        </div>
                    </div>

                    <div class="alert alert-info d-flex align-items-center mt-3 mb-4 p-3 rounded-3 small">
                        <i class="bi bi-info-circle-fill fs-5 me-3 text-info"></i>
                        <div>
                            <strong>Automatic Refund Policy:</strong> Changing status to <strong>Rejected</strong> will atomically restore 1 unit back to the reward inventory and immediately credit <?= (int)$redemption['points_spent'] ?> points back to the customer's ledger.
                        </div>
                    </div>

                    <div class="d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary px-4 fw-bold">
                            <i class="bi bi-check2-circle me-1"></i>Update Redemption Status
                        </button>
                    </div>
                </form>
            </div>
        </div>

    </div>
</div>

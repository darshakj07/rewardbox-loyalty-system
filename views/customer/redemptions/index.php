<?php
$redemptionSuccess = \RewardBox\Core\Session::getFlash('redemption_success');
?>

<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="bi bi-inbox text-primary me-2"></i>My Reward Redemptions
        </h2>
        <p class="text-muted mb-0">Track your submitted reward orders, voucher codes, and dispatch statuses.</p>
    </div>
    <div>
        <a href="<?= url('/rewards') ?>" class="btn btn-primary px-3 shadow-sm">
            <i class="bi bi-gift me-1"></i>Browse Rewards Store
        </a>
    </div>
</div>

<?php if ($redemptionSuccess): ?>
    <!-- Celebration / Voucher Card -->
    <div class="card border-0 shadow-sm mb-4 border-start border-success border-4 bg-white">
        <div class="card-body p-4 text-center">
            <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 64px; height: 64px;">
                <i class="bi bi-check-lg fs-1"></i>
            </div>
            <h4 class="fw-bold text-success mb-1">Redemption Order Placed!</h4>
            <p class="text-muted mb-3">Your voucher code has been registered and sent to factory fulfillment.</p>

            <div class="p-3 bg-light rounded-3 d-inline-block border mb-3 px-4">
                <small class="text-muted text-uppercase d-block fw-bold" style="font-size: 0.7rem;">Your Unique Voucher Code</small>
                <code class="fs-3 fw-bold text-primary"><?= e($redemptionSuccess['voucher_code']) ?></code>
            </div>

            <div class="small text-muted">
                Points Deducted: <strong class="text-danger">-<?= (int)$redemptionSuccess['points_spent'] ?> pts</strong> &bull; 
                Remaining Balance: <strong class="text-primary"><?= (int)$redemptionSuccess['new_balance'] ?> pts</strong>
            </div>
        </div>
    </div>
<?php endif; ?>

<!-- Redemptions History Table Card -->
<div class="card border-0 shadow-sm bg-white">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th scope="col" class="ps-4">Voucher Code</th>
                    <th scope="col">Reward Item</th>
                    <th scope="col" class="text-center">Points Spent</th>
                    <th scope="col" class="text-center">Status</th>
                    <th scope="col" class="text-end pe-4">Date Placed</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($redemptions)): ?>
                    <tr>
                        <td colspan="5" class="text-center py-5 text-muted">
                            <i class="bi bi-gift fs-1 d-block mb-2 text-secondary"></i>
                            You haven't redeemed any rewards yet.
                            <div class="mt-2">
                                <a href="<?= url('/rewards') ?>" class="btn btn-sm btn-primary">Browse the Rewards Store</a>
                            </div>
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($redemptions as $rdm): ?>
                        <tr>
                            <td class="ps-4">
                                <code class="fw-bold text-primary fs-6"><?= e($rdm['redemption_code']) ?></code>
                            </td>
                            <td>
                                <div class="fw-bold text-dark"><?= e($rdm['reward_name']) ?></div>
                                <?php if (!empty($rdm['shipping_address'])): ?>
                                    <small class="text-muted d-block text-truncate" style="max-width: 280px;" title="<?= e($rdm['shipping_address']) ?>">
                                        <i class="bi bi-geo-alt me-1"></i><?= e($rdm['shipping_address']) ?>
                                    </small>
                                <?php endif; ?>
                            </td>
                            <td class="text-center">
                                <span class="badge bg-warning-subtle text-warning-emphasis fw-bold">
                                    <i class="bi bi-coin me-1"></i><?= (int)$rdm['points_spent'] ?> pts
                                </span>
                            </td>
                            <td class="text-center">
                                <?php if ($rdm['status'] === 'pending'): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                                        <i class="bi bi-hourglass-split me-1"></i>Pending Review
                                    </span>
                                <?php elseif ($rdm['status'] === 'approved'): ?>
                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle">
                                        <i class="bi bi-check-circle me-1"></i>Approved (Packing)
                                    </span>
                                <?php elseif ($rdm['status'] === 'fulfilled'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle">
                                        <i class="bi bi-patch-check me-1"></i>Fulfilled (Delivered)
                                    </span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle">
                                        <i class="bi bi-x-circle me-1"></i>Rejected (Refunded)
                                    </span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4 small text-muted">
                                <div><?= date('M d, Y', strtotime($rdm['created_at'])) ?></div>
                                <div><?= date('h:i A', strtotime($rdm['created_at'])) ?></div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

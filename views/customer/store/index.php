<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="bi bi-gift text-primary me-2"></i>Rewards Store
        </h2>
        <p class="text-muted mb-0">Redeem your accumulated loyalty points for physical factory tools, merchandise, and gear.</p>
    </div>
    <div class="d-flex align-items-center gap-3">
        <div class="points-badge px-3 py-2 rounded-pill shadow-sm d-flex align-items-center fs-6">
            <i class="bi bi-coin fs-5 me-2"></i>
            <span>Your Balance: <strong><?= (int)$userBalance ?> Points</strong></span>
        </div>
        <a href="<?= url('/customer/redemptions') ?>" class="btn btn-outline-primary">
            <i class="bi bi-inbox me-1"></i>My Redemptions
        </a>
    </div>
</div>

<!-- Filters & Search Toolbar -->
<div class="card border-0 shadow-sm bg-white mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= url('/rewards') ?>" class="row g-2 align-items-center">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control" placeholder="Search reward items..." value="<?= e($search ?? '') ?>">
                </div>
            </div>
            <div class="col-sm-6 col-md-3">
                <select name="max_points" class="form-select" onchange="this.form.submit()">
                    <option value="">Any Points Cost</option>
                    <option value="50" <?= ($maxPoints === 50) ? 'selected' : '' ?>>Up to 50 pts</option>
                    <option value="100" <?= ($maxPoints === 100) ? 'selected' : '' ?>>Up to 100 pts</option>
                    <option value="250" <?= ($maxPoints === 250) ? 'selected' : '' ?>>Up to 250 pts</option>
                    <option value="500" <?= ($maxPoints === 500) ? 'selected' : '' ?>>Up to 500 pts</option>
                </select>
            </div>
            <div class="col-sm-6 col-md-3">
                <select name="sort" class="form-select" onchange="this.form.submit()">
                    <option value="points_asc" <?= ($sort === 'points_asc') ? 'selected' : '' ?>>Points: Low to High</option>
                    <option value="points_desc" <?= ($sort === 'points_desc') ? 'selected' : '' ?>>Points: High to Low</option>
                    <option value="name_asc" <?= ($sort === 'name_asc') ? 'selected' : '' ?>>Item Name: A to Z</option>
                </select>
            </div>
            <div class="col-md-2 text-md-end">
                <button type="submit" class="btn btn-secondary w-100">Apply</button>
            </div>
        </form>
    </div>
</div>

<!-- Rewards Grid -->
<div class="row g-4">
    <?php if (empty($rewards)): ?>
        <div class="col-12">
            <div class="card border-0 shadow-sm bg-white text-center py-5">
                <div class="card-body">
                    <i class="bi bi-inbox fs-1 d-block mb-3 text-secondary"></i>
                    <h5 class="fw-bold text-dark">No rewards match your filter</h5>
                    <p class="text-muted small">Try broadening your search or resetting points filters.</p>
                    <a href="<?= url('/rewards') ?>" class="btn btn-outline-primary btn-sm">Reset Filters</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <?php foreach ($rewards as $item): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card border-0 shadow-sm h-100 bg-white d-flex flex-column transition-hover">
                    <!-- Reward Card Header / Image Placeholder -->
                    <div class="bg-light p-4 text-center rounded-top border-bottom position-relative" style="min-height: 140px;">
                        <span class="position-absolute top-0 end-0 m-3 badge <?= $item['in_stock'] ? 'bg-success-subtle text-success border' : 'bg-danger-subtle text-danger border' ?>">
                            <?= $item['in_stock'] ? (int)$item['stock_quantity'] . ' in stock' : 'Out of Stock' ?>
                        </span>
                        <div class="rounded-circle bg-white shadow-sm d-inline-flex align-items-center justify-content-center p-3 text-primary mt-2" style="width: 68px; height: 68px;">
                            <i class="bi bi-gift fs-2"></i>
                        </div>
                    </div>

                    <!-- Card Body -->
                    <div class="card-body p-4 d-flex flex-column justify-content-between flex-grow-1">
                        <div>
                            <div class="d-flex justify-content-between align-items-start mb-2">
                                <h5 class="fw-bold text-dark mb-0"><?= e($item['name']) ?></h5>
                            </div>
                            <div class="mb-3">
                                <span class="badge bg-warning-subtle text-warning-emphasis fs-6 fw-bold px-3 py-1 rounded-pill">
                                    <i class="bi bi-coin me-1"></i><?= (int)$item['points_required'] ?> Points
                                </span>
                            </div>
                            <p class="small text-muted mb-4" style="min-height: 40px;">
                                <?= e($item['description'] ?? 'Exclusive loyalty reward available for verified customers.') ?>
                            </p>
                        </div>

                        <!-- Action / Affordability Area -->
                        <div class="border-top pt-3">
                            <?php if (!$item['in_stock']): ?>
                                <button type="button" class="btn btn-light text-muted w-100 fw-bold" disabled>
                                    <i class="bi bi-x-circle me-1"></i>Out of Stock
                                </button>
                            <?php elseif ($item['can_afford']): ?>
                                <button type="button" 
                                        class="btn btn-primary w-100 fw-bold shadow-sm btn-open-redeem"
                                        data-bs-toggle="modal" 
                                        data-bs-target="#redeemModal"
                                        data-reward-id="<?= (int)$item['id'] ?>"
                                        data-reward-name="<?= e($item['name']) ?>"
                                        data-reward-points="<?= (int)$item['points_required'] ?>">
                                    <i class="bi bi-bag-check me-1"></i>Redeem Reward
                                </button>
                            <?php else: ?>
                                <button type="button" class="btn btn-outline-secondary w-100" disabled>
                                    <i class="bi bi-lock me-1"></i>Need <?= (int)$item['points_needed'] ?> more pts
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<!-- Modal: Confirm Reward Redemption -->
<div class="modal fade" id="redeemModal" tabindex="-1" aria-labelledby="redeemModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="redeemModalLabel">
                    <i class="bi bi-gift text-primary me-2"></i>Confirm Reward Redemption
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="POST" action="<?= url('/rewards/redeem') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="reward_id" id="modalRewardId" value="">

                <div class="modal-body p-4">
                    <div class="p-3 bg-light rounded-3 border mb-3 text-center">
                        <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.72rem;">Selected Item</small>
                        <h5 class="fw-bold text-dark mt-1 mb-1" id="modalRewardName">Item Name</h5>
                        <div>
                            <span class="badge bg-warning-subtle text-warning-emphasis fw-bold fs-6 px-3 py-1 rounded-pill">
                                <i class="bi bi-coin me-1"></i><span id="modalRewardPoints">0</span> Points
                            </span>
                        </div>
                    </div>

                    <!-- Shipping Address Input -->
                    <div class="mb-3">
                        <label for="shipping_address" class="form-label fw-bold">
                            Delivery Shipping Address <span class="text-danger">*</span>
                        </label>
                        <textarea name="shipping_address" 
                                  id="shipping_address" 
                                  class="form-control" 
                                  rows="3" 
                                  placeholder="Enter complete shipping street address, city, state, and postal code..." 
                                  required></textarea>
                    </div>

                    <!-- Notes Input -->
                    <div class="mb-3">
                        <label for="notes" class="form-label fw-bold">Special Delivery Instructions <span class="text-muted fw-normal small">(Optional)</span></label>
                        <input type="text" 
                               name="notes" 
                               id="notes" 
                               class="form-control" 
                               placeholder="e.g. Leave at gate or call upon arrival">
                    </div>

                    <div class="alert alert-warning d-flex align-items-center mb-0 p-3 rounded-3 small">
                        <i class="bi bi-exclamation-triangle-fill text-warning fs-5 me-3"></i>
                        <div>
                            Points will be held immediately and a unique voucher code will be issued.
                        </div>
                    </div>
                </div>

                <div class="modal-footer bg-light">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary fw-bold px-4">
                        <i class="bi bi-check2-circle me-1"></i>Confirm & Place Order
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const redeemButtons = document.querySelectorAll('.btn-open-redeem');
    const modalRewardId = document.getElementById('modalRewardId');
    const modalRewardName = document.getElementById('modalRewardName');
    const modalRewardPoints = document.getElementById('modalRewardPoints');

    redeemButtons.forEach(button => {
        button.addEventListener('click', function () {
            const rewardId = this.getAttribute('data-reward-id');
            const rewardName = this.getAttribute('data-reward-name');
            const rewardPoints = this.getAttribute('data-reward-points');

            if (modalRewardId) modalRewardId.value = rewardId;
            if (modalRewardName) modalRewardName.textContent = rewardName;
            if (modalRewardPoints) modalRewardPoints.textContent = rewardPoints;
        });
    });
});
</script>

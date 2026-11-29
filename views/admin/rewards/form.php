<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h2 class="fw-bold mb-1">
                    <i class="bi bi-gift text-primary me-2"></i><?= $isEdit ? 'Edit Reward Item' : 'Add New Reward Item' ?>
                </h2>
                <p class="text-muted mb-0">Specify reward details, required loyalty points, and inventory stock level.</p>
            </div>
            <div>
                <a href="<?= url('/admin/rewards') ?>" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i>Back to Catalog
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm bg-white">
            <div class="card-body p-4 p-md-5">
                <form method="POST" action="<?= $isEdit ? url('/admin/rewards/edit') : url('/admin/rewards/create') ?>">
                    <?= csrf_field() ?>
                    <?php if ($isEdit): ?>
                        <input type="hidden" name="id" value="<?= (int)$reward['id'] ?>">
                    <?php endif; ?>

                    <!-- Reward Name -->
                    <div class="mb-3">
                        <label for="name" class="form-label fw-bold">Reward Item Name <span class="text-danger">*</span></label>
                        <input type="text" 
                               name="name" 
                               id="name" 
                               class="form-control" 
                               placeholder="e.g. Factory Branded Heavy-Duty Tool Bag"
                               value="<?= e(old('name', $reward['name'] ?? '')) ?>" 
                               required>
                        <div class="form-text">Visible to customers in the rewards redemption catalog.</div>
                    </div>

                    <!-- Points Required & Stock Quantity -->
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="points_required" class="form-label fw-bold">Points Cost <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-warning-emphasis"><i class="bi bi-coin"></i></span>
                                <input type="number" 
                                       name="points_required" 
                                       id="points_required" 
                                       class="form-control" 
                                       placeholder="e.g. 100" 
                                       min="1"
                                       value="<?= (int)old('points_required', $reward['points_required'] ?? 100) ?>" 
                                       required>
                            </div>
                            <div class="form-text">Points deducted from customer's ledger upon redemption.</div>
                        </div>

                        <div class="col-md-6">
                            <label for="stock_quantity" class="form-label fw-bold">Stock Quantity <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted"><i class="bi bi-boxes"></i></span>
                                <input type="number" 
                                       name="stock_quantity" 
                                       id="stock_quantity" 
                                       class="form-control" 
                                       placeholder="e.g. 50" 
                                       min="0"
                                       value="<?= (int)old('stock_quantity', $reward['stock_quantity'] ?? 10) ?>" 
                                       required>
                            </div>
                            <div class="form-text">Available physical units. Decrements atomically on claim.</div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div class="mb-3">
                        <label for="description" class="form-label fw-bold">Item Description</label>
                        <textarea name="description" 
                                  id="description" 
                                  class="form-control" 
                                  rows="3" 
                                  placeholder="Describe the reward item specifications, dimensions, or redemption details..."><?= e(old('description', $reward['description'] ?? '')) ?></textarea>
                    </div>

                    <!-- Image URL / Asset Path -->
                    <div class="mb-4">
                        <label for="image_url" class="form-label fw-bold">Image URL or Icon Path <span class="text-muted fw-normal small">(Optional)</span></label>
                        <input type="text" 
                               name="image_url" 
                               id="image_url" 
                               class="form-control" 
                               placeholder="e.g. https://... or /assets/rewards/toolbag.jpg"
                               value="<?= e(old('image_url', $reward['image_url'] ?? '')) ?>">
                    </div>

                    <!-- Active Status Checkbox -->
                    <div class="mb-4 form-check form-switch">
                        <input class="form-check-input" 
                               type="checkbox" 
                               role="switch" 
                               id="is_active" 
                               name="is_active" 
                               value="1" 
                               <?= !isset($reward) || (int)($reward['is_active'] ?? 1) === 1 ? 'checked' : '' ?>>
                        <label class="form-check-label fw-bold" for="is_active">
                            Active in Customer Rewards Store
                        </label>
                        <div class="form-text">When enabled, customers can view and redeem this item.</div>
                    </div>

                    <!-- Form Actions -->
                    <div class="d-flex justify-content-end gap-2 border-top pt-4">
                        <a href="<?= url('/admin/rewards') ?>" class="btn btn-outline-secondary px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary px-4 fw-bold">
                            <i class="bi bi-check-circle me-1"></i><?= $isEdit ? 'Save Changes' : 'Create Reward Item' ?>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

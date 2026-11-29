<?php
$errors = RewardBox\Core\Session::getFlash('errors') ?? [];
$isEditMode = $isEdit && !empty($product);
?>
<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">
                <?= $isEditMode ? 'Edit Product' : 'Add New Product' ?>
            </h2>
            <p class="text-secondary mb-0">Configure manufacturing product details and loyalty points per box.</p>
        </div>
        <a href="<?= url('/admin/products') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to Products
        </a>
    </div>

    <div class="row">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body p-4 p-sm-5">
                    <?php if (!empty($errors)): ?>
                        <div class="alert alert-danger mb-4" role="alert">
                            <div class="fw-bold small mb-1"><i class="bi bi-exclamation-triangle-fill me-1"></i> Please correct the validation errors:</div>
                            <ul class="mb-0 small ps-3">
                                <?php foreach ($errors as $field => $errMsg): ?>
                                    <li><?= e($errMsg) ?></li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>

                    <form action="<?= $isEditMode ? url('/admin/products/edit') : url('/admin/products/create') ?>" method="POST">
                        <?= csrf_field() ?>

                        <?php if ($isEditMode): ?>
                            <input type="hidden" name="id" value="<?= (int)$product['id'] ?>">
                        <?php endif; ?>

                        <div class="mb-3">
                            <label for="name" class="form-label fw-semibold small text-secondary">Product Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>" id="name" name="name" value="<?= e(old('name', $product['name'] ?? '')) ?>" placeholder="e.g. Industrial Titanium Drill Bit Set (10-pc)" required autofocus>
                            <small class="text-muted">Descriptive commercial name printed on packaging.</small>
                            <?php if (isset($errors['name'])): ?>
                                <div class="invalid-feedback d-block small"><?= e($errors['name']) ?></div>
                            <?php endif; ?>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-sm-6">
                                <label for="sku" class="form-label fw-semibold small text-secondary">Product SKU / Code <span class="text-danger">*</span></label>
                                <input type="text" class="form-control text-uppercase <?= isset($errors['sku']) ? 'is-invalid' : '' ?>" id="sku" name="sku" value="<?= e(old('sku', $product['sku'] ?? '')) ?>" placeholder="e.g. PRD-DRL-01" required>
                                <small class="text-muted">Unique inventory stock keeping unit.</small>
                                <?php if (isset($errors['sku'])): ?>
                                    <div class="invalid-feedback d-block small"><?= e($errors['sku']) ?></div>
                                <?php endif; ?>
                            </div>
                            <div class="col-sm-6">
                                <label for="points_per_box" class="form-label fw-semibold small text-secondary">Points Awarded Per Box <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-warning"><i class="bi bi-coin"></i></span>
                                    <input type="number" class="form-control <?= isset($errors['points_per_box']) ? 'is-invalid' : '' ?>" id="points_per_box" name="points_per_box" min="1" max="100000" value="<?= e(old('points_per_box', $product['points_per_box'] ?? 10)) ?>" required>
                                </div>
                                <small class="text-muted">Whole points credited to customer upon claiming.</small>
                                <?php if (isset($errors['points_per_box'])): ?>
                                    <div class="invalid-feedback d-block small"><?= e($errors['points_per_box']) ?></div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="description" class="form-label fw-semibold small text-secondary">Description <span class="text-muted">(Optional)</span></label>
                            <textarea class="form-control" id="description" name="description" rows="3" placeholder="Technical specifications, packaging notes, or factory manufacturing lot details..."><?= e(old('description', $product['description'] ?? '')) ?></textarea>
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4 fw-semibold">
                                <i class="bi bi-check2-circle me-1"></i><?= $isEditMode ? 'Update Product' : 'Save Product' ?>
                            </button>
                            <a href="<?= url('/admin/products') ?>" class="btn btn-outline-secondary px-4">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title fw-bold mb-0">
                        <i class="bi bi-info-circle text-primary me-2"></i>Product Loyalty Rules
                    </h5>
                </div>
                <div class="card-body p-4 small text-muted">
                    <p class="mb-2"><strong>Points Allocation:</strong> Every unique claim code generated for this product will credit exactly the specified points upon validation.</p>
                    <p class="mb-2"><strong>SKU Uniqueness:</strong> SKUs must be unique across the catalog to maintain packaging and reporting traceability.</p>
                    <p class="mb-0"><strong>Status Control:</strong> Inactive products cannot be selected when generating new packaging code batches, but existing batches remain valid for customer claims.</p>
                </div>
            </div>
        </div>
    </div>
</div>

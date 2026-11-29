<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="fw-bold text-dark mb-1">Generate Code Batch</h2>
            <p class="text-secondary mb-0">Create a new manufacturing lot of cryptographic product claim codes.</p>
        </div>
        <a href="<?= url('/admin/batches') ?>" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Back to Batches
        </a>
    </div>

    <div class="row">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-3 bg-white">
                <div class="card-body p-4 p-sm-5">
                    <?php if (empty($products)): ?>
                        <div class="alert alert-warning" role="alert">
                            <i class="bi bi-exclamation-triangle-fill me-2"></i>
                            <strong>No active products available.</strong> You must have at least one active product before generating code batches.
                            <div class="mt-2">
                                <a href="<?= url('/admin/products/create') ?>" class="btn btn-warning btn-sm">Create Product First</a>
                            </div>
                        </div>
                    <?php else: ?>
                        <form action="<?= url('/admin/batches/create') ?>" method="POST">
                            <?= csrf_field() ?>

                            <div class="mb-3">
                                <label for="product_id" class="form-label fw-semibold small text-secondary">Select Product Model <span class="text-danger">*</span></label>
                                <select class="form-select" id="product_id" name="product_id" required autofocus>
                                    <option value="">-- Choose active manufacturing item --</option>
                                    <?php foreach ($products as $p): ?>
                                        <option value="<?= (int)$p['id'] ?>">
                                            <?= e($p['name']) ?> (SKU: <?= e($p['sku']) ?> &ndash; <?= (int)$p['points_per_box'] ?> pts/box)
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>

                            <div class="mb-3">
                                <label for="quantity" class="form-label fw-semibold small text-secondary">Batch Size (Quantity of Boxes) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light"><i class="bi bi-123"></i></span>
                                    <input type="number" class="form-control" id="quantity" name="quantity" min="1" max="500" value="50" required>
                                </div>
                                <small class="text-muted">Generate between 1 and 500 unique codes per lot run.</small>
                            </div>

                            <div class="mb-4">
                                <label for="notes" class="form-label fw-semibold small text-secondary">Manufacturing Notes / Line Identifier <span class="text-muted">(Optional)</span></label>
                                <textarea class="form-control" id="notes" name="notes" rows="2" placeholder="e.g. Production Run Line 4, Packaging Shift B, Carton Lot #721"></textarea>
                            </div>

                            <button type="submit" class="btn btn-primary px-4 py-2 fw-semibold">
                                <i class="bi bi-gear-wide-connected me-1"></i>Generate Cryptographic Codes
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-3 bg-white mb-4">
                <div class="card-header bg-white py-3 border-bottom">
                    <h5 class="card-title fw-bold mb-0">
                        <i class="bi bi-shield-lock-fill text-warning me-2"></i>Cryptographic Code Architecture
                    </h5>
                </div>
                <div class="card-body p-4 small text-secondary">
                    <div class="d-flex mb-3">
                        <div class="fs-4 text-primary me-3"><i class="bi bi-cpu"></i></div>
                        <div>
                            <strong class="text-dark d-block">CSPRNG Entropy</strong>
                            Codes are generated using PHP's cryptographically secure pseudo-random bytes (48 bits of entropy per code), making brute-force guessing mathematically infeasible.
                        </div>
                    </div>
                    <div class="d-flex mb-3">
                        <div class="fs-4 text-success me-3"><i class="bi bi-hash"></i></div>
                        <div>
                            <strong class="text-dark d-block">SHA-256 Hashed Storage</strong>
                            The database <em>never</em> stores plaintext secret codes. Only irreversible SHA-256 hashes are persisted, protecting unredeemed codes even in the event of a database dump.
                        </div>
                    </div>
                    <div class="d-flex">
                        <div class="fs-4 text-warning me-3"><i class="bi bi-qr-code"></i></div>
                        <div>
                            <strong class="text-dark d-block">Two-Factor Packaging Separation</strong>
                            The exterior QR code contains only a public box UUID. The redeemable secret code is kept strictly separate for printing inside the concealed packaging.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

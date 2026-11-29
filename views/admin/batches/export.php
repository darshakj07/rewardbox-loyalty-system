<div class="container-fluid p-0">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-1">
                <h2 class="fw-bold text-dark mb-0">Packaging & Manufacturing Export</h2>
                <span class="badge bg-success-subtle text-success border fs-6">Production Ready</span>
            </div>
            <p class="text-secondary mb-0">
                Batch: <strong><?= e($batch['batch_number']) ?></strong> &bull; Product: <?= e($batch['product_name']) ?> (<?= e($batch['product_sku']) ?>)
            </p>
        </div>
        <div class="d-flex gap-2">
            <a href="<?= url('/admin/batches/view?id=' . (int)$batch['id']) ?>" class="btn btn-outline-secondary">
                <i class="bi bi-eye me-1"></i>View Batch Details
            </a>
            <a href="<?= url('/admin/batches') ?>" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i>
            </a>
        </div>
    </div>

    <!-- Export Action Cards -->
    <div class="row g-4 mb-4">
        <!-- Option 1: CSV Export -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-4 p-lg-5 d-flex flex-column">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-success-subtle text-success p-3 rounded-circle me-3">
                            <i class="bi bi-file-earmark-spreadsheet fs-2"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold text-dark mb-0">Manufacturing CSV Export</h4>
                            <small class="text-muted">For industrial packaging printers & laser etchers</small>
                        </div>
                    </div>
                    <p class="text-secondary small mb-4 flex-grow-1">
                        Generates a standardized RFC 4180 CSV file containing paired public QR identifiers (for box exteriors) and concealed secret claim codes (for interior scratch-off labels).
                    </p>
                    <div class="border rounded p-3 bg-light mb-4 small">
                        <div class="fw-semibold text-dark mb-1">CSV Header Specification:</div>
                        <code>Box UID, QR Claim URL, Concealed Secret Code, Prefix, SKU, Product, Points</code>
                    </div>
                    <a href="<?= url('/admin/batches/download-csv?id=' . (int)$batch['id']) ?>" class="btn btn-success py-2 fw-semibold">
                        <i class="bi bi-file-earmark-arrow-down me-2"></i>Download Packaging CSV (<?= $itemCount ?> rows)
                    </a>
                </div>
            </div>
        </div>

        <!-- Option 2: Printable Packaging Cards -->
        <div class="col-md-6">
            <div class="card border-0 shadow-sm rounded-3 h-100 bg-white">
                <div class="card-body p-4 p-lg-5 d-flex flex-column">
                    <div class="d-flex align-items-center mb-3">
                        <div class="bg-primary-subtle text-primary p-3 rounded-circle me-3">
                            <i class="bi bi-printer fs-2"></i>
                        </div>
                        <div>
                            <h4 class="fw-bold text-dark mb-0">Printable Packaging Inserts</h4>
                            <small class="text-muted">Printable sheet with high-resolution vector QR codes</small>
                        </div>
                    </div>
                    <p class="text-secondary small mb-4 flex-grow-1">
                        Renders a printable layout of box insert cards formatted with vector SVG QR codes, public box identifiers, and concealed scratch-off panels.
                    </p>
                    <div class="border rounded p-3 bg-light mb-4 small">
                        <div class="fw-semibold text-dark mb-1">Print Layout Features:</div>
                        <span class="text-muted">Vector SVG QR codes (no pixelation) &bull; Print stylesheet &bull; Ready for laser/inkjet label sheets</span>
                    </div>
                    <a href="<?= url('/admin/batches/print-packaging?id=' . (int)$batch['id']) ?>" target="_blank" class="btn btn-primary py-2 fw-semibold">
                        <i class="bi bi-printer me-2"></i>Open Printable Card Sheet
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Factory Packaging Workflow Explanation -->
    <div class="card border-0 shadow-sm rounded-3 bg-white">
        <div class="card-header bg-white py-3 border-bottom">
            <h5 class="card-title fw-bold mb-0">
                <i class="bi bi-diagram-3 text-primary me-2"></i>Manufacturing & Customer Claim Workflow
            </h5>
        </div>
        <div class="card-body p-4">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="p-3 border rounded h-100 bg-light">
                        <div class="fw-bold text-primary mb-2">
                            <span class="badge bg-primary rounded-circle me-1">1</span> Exterior Box Packaging
                        </div>
                        <p class="small text-muted mb-0">
                            The factory prints the <strong>Public QR Code</strong> on the outside of the carton or carton sticker. It encodes:
                            <br><code>https://domain/claim?box_uid=...</code>
                            <br><strong class="text-danger">Crucial:</strong> This QR never exposes the secret claim code.
                        </p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="p-3 border rounded h-100 bg-light">
                        <div class="fw-bold text-success mb-2">
                            <span class="badge bg-success rounded-circle me-1">2</span> Concealed Inner Code
                        </div>
                        <p class="small text-muted mb-0">
                            The <strong>Concealed Secret Code</strong> (e.g. <code>RB-984F-21A7-67D2</code>) is printed inside the physical box under a scratch-off layer or tear seal. Customers must physically open the box to view it.
                        </p>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="p-3 border rounded h-100 bg-light">
                        <div class="fw-bold text-warning mb-2">
                            <span class="badge bg-warning text-dark rounded-circle me-1">3</span> Two-Factor Point Claim
                        </div>
                        <p class="small text-muted mb-0">
                            The customer scans the exterior QR code, which opens RewardBox and validates the box. The customer scratches the inner label and enters the secret code to earn points.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

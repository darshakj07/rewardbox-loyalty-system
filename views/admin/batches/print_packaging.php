<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? 'Print Packaging Sheet – RewardBox') ?></title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <style>
        body {
            background-color: #f1f5f9;
            color: #1e293b;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .packaging-card {
            background: #ffffff;
            border: 2px dashed #cbd5e1;
            border-radius: 8px;
            page-break-inside: avoid;
            margin-bottom: 20px;
        }
        .scratch-panel {
            background: #f8fafc;
            border: 2px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px;
            text-align: center;
        }
        .scratch-layer {
            background: repeating-linear-gradient(
                45deg,
                #94a3b8,
                #94a3b8 10px,
                #cbd5e1 10px,
                #cbd5e1 20px
            );
            color: #ffffff;
            font-weight: bold;
            padding: 8px;
            border-radius: 4px;
            letter-spacing: 2px;
            text-shadow: 0 1px 2px rgba(0,0,0,0.4);
        }
        @media print {
            body {
                background: #ffffff;
            }
            .no-print {
                display: none !important;
            }
            .packaging-card {
                border: 1px dashed #94a3b8;
                box-shadow: none !important;
            }
        }
    </style>
</head>
<body class="p-4">
    <!-- Floating Action Bar (Hidden on print) -->
    <div class="no-print bg-white shadow-sm p-3 rounded-3 mb-4 d-flex justify-content-between align-items-center border">
        <div>
            <h5 class="fw-bold mb-0 text-dark">
                <i class="bi bi-printer me-2 text-primary"></i>Packaging Print Preview &ndash; <?= e($batch['batch_number']) ?>
            </h5>
            <small class="text-muted">Product: <?= e($batch['product_name']) ?> (<?= e($batch['product_sku']) ?>) &bull; <?= count($items) ?> Box Insert Cards</small>
        </div>
        <div class="d-flex gap-2">
            <button onclick="window.print()" class="btn btn-primary px-4 fw-semibold">
                <i class="bi bi-printer-fill me-1"></i>Print Packaging Sheet
            </button>
            <button onclick="window.close()" class="btn btn-outline-secondary px-3">
                Close Preview
            </button>
        </div>
    </div>

    <!-- Cards Grid -->
    <div class="container-fluid p-0">
        <div class="row g-4">
            <?php foreach ($items as $item): ?>
                <div class="col-md-6 col-lg-6">
                    <div class="packaging-card p-4 shadow-sm h-100">
                        <div class="d-flex justify-content-between align-items-center border-bottom pb-2 mb-3">
                            <div class="fw-bold fs-5 text-primary">
                                <i class="bi bi-box-seam me-1"></i>Reward<span class="text-warning">Box</span>
                            </div>
                            <span class="badge bg-warning text-dark fs-6 px-3 py-1">
                                <i class="bi bi-coin me-1"></i><?= (int)$item['points_value'] ?> Points
                            </span>
                        </div>

                        <div class="row align-items-center">
                            <!-- Left: Public Box QR Code (Printed on exterior carton) -->
                            <div class="col-5 text-center border-end pe-3">
                                <div class="p-1 bg-white border rounded d-inline-block shadow-sm mb-2">
                                    <?= RewardBox\Services\QrCodeService::renderSvg($item['qr_claim_url'], 120) ?>
                                </div>
                                <div class="small fw-bold text-dark text-uppercase">1. Scan to Claim</div>
                                <code class="small text-muted d-block mt-1" style="font-size: 0.7rem;"><?= e($item['box_uid']) ?></code>
                            </div>

                            <!-- Right: Concealed Secret Code (Printed inside packaging) -->
                            <div class="col-7 ps-3">
                                <div class="mb-2">
                                    <small class="text-muted text-uppercase d-block fw-semibold" style="font-size: 0.7rem;">Product Box Insert</small>
                                    <div class="fw-bold text-dark small text-truncate"><?= e($item['product_name']) ?></div>
                                    <code class="text-secondary small"><?= e($item['product_sku']) ?></code>
                                </div>

                                <div class="scratch-panel mt-3">
                                    <small class="text-muted d-block fw-semibold mb-1" style="font-size: 0.7rem;">
                                        <i class="bi bi-shield-lock me-1"></i>2. CONCEALED INNER CODE
                                    </small>
                                    <div class="scratch-layer">
                                        <?= e($item['concealed_secret_code']) ?>
                                    </div>
                                    <small class="text-muted d-block mt-1" style="font-size: 0.65rem;">Scratch off or peel seal to enter on claim page</small>
                                </div>
                            </div>
                        </div>

                        <div class="text-center border-top pt-2 mt-3 text-muted" style="font-size: 0.65rem;">
                            Lot: <code><?= e($batch['batch_number']) ?></code> &bull; Valid for 1 claim per customer account &bull; Scan exterior QR then enter inner code.
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</body>
</html>

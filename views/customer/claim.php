<?php
$claimSuccess = \RewardBox\Core\Session::getFlash('claim_success');
?>

<div class="row justify-content-center">
    <div class="col-lg-8 col-xl-7">

        <!-- Page Header -->
        <div class="d-flex align-items-center justify-content-between mb-4">
            <div>
                <h2 class="fw-bold mb-1">
                    <i class="bi bi-box2-heart text-primary me-2"></i>Claim Product Points
                </h2>
                <p class="text-muted mb-0">Enter the secret code found inside your manufactured product box to earn points.</p>
            </div>
            <div class="d-none d-md-block text-end">
                <span class="text-muted small d-block">Current Balance</span>
                <span class="badge bg-warning text-dark fs-6 fw-bold px-3 py-2 rounded-pill shadow-sm">
                    <i class="bi bi-coin me-1"></i><?= (int)$currentBalance ?> Points
                </span>
            </div>
        </div>

        <?php if ($claimSuccess): ?>
            <!-- Celebration Card on Successful Claim -->
            <div class="card border-0 shadow-sm mb-4 border-start border-success border-4 bg-white overflow-hidden">
                <div class="card-body p-4 text-center">
                    <div class="rounded-circle bg-success-subtle text-success d-inline-flex align-items-center justify-content-center mb-3" style="width: 72px; height: 72px;">
                        <i class="bi bi-trophy-fill fs-1"></i>
                    </div>
                    <h3 class="fw-bold text-success mb-2">Points Claimed Successfully!</h3>
                    <p class="text-muted mb-4"><?= e($claimSuccess['message'] ?? 'Your points have been credited to your account.') ?></p>

                    <div class="row g-3 justify-content-center mb-4">
                        <div class="col-sm-5">
                            <div class="p-3 bg-light rounded-3 text-center border">
                                <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.75rem;">Points Earned</small>
                                <span class="fs-2 fw-bold text-success">+<?= (int)$claimSuccess['points_earned'] ?></span>
                            </div>
                        </div>
                        <div class="col-sm-5">
                            <div class="p-3 bg-light rounded-3 text-center border">
                                <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 0.75rem;">New Total Balance</small>
                                <span class="fs-2 fw-bold text-primary"><?= (int)$claimSuccess['new_balance'] ?></span>
                            </div>
                        </div>
                    </div>

                    <?php if (!empty($claimSuccess['product_name'])): ?>
                        <div class="small text-muted mb-4">
                            Product: <strong><?= e($claimSuccess['product_name']) ?></strong>
                            <?php if (!empty($claimSuccess['box_uid'])): ?>
                                &bull; Box ID: <code class="text-dark fw-bold"><?= e($claimSuccess['box_uid']) ?></code>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>

                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <a href="<?= url('/claim') ?>" class="btn btn-outline-primary px-4">
                            <i class="bi bi-plus-circle me-1"></i>Claim Another Box
                        </a>
                        <a href="<?= url('/customer/history') ?>" class="btn btn-primary px-4">
                            <i class="bi bi-clock-history me-1"></i>View Points Ledger
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Box Verification Preview (If arriving via QR Code URL) -->
        <?php if (!empty($boxPreview)): ?>
            <div class="card border-0 shadow-sm mb-4 border-start border-primary border-4 bg-white">
                <div class="card-body p-3 p-md-4">
                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                        <div class="d-flex align-items-center">
                            <div class="bg-primary-subtle text-primary p-3 rounded-3 me-3">
                                <i class="bi bi-qr-code fs-3"></i>
                            </div>
                            <div>
                                <small class="text-muted text-uppercase fw-semibold" style="font-size: 0.75rem;">Exterior Box Verified</small>
                                <h5 class="fw-bold mb-0 text-dark"><?= e($boxPreview['product_name']) ?></h5>
                                <div class="small text-muted">
                                    Box UID: <code><?= e($boxPreview['public_box_uid']) ?></code> &bull; Value: <span class="badge bg-success-subtle text-success fw-bold">+<?= (int)$boxPreview['points_value'] ?> pts</span>
                                </div>
                            </div>
                        </div>
                        <div>
                            <?php if ($boxPreview['status'] === 'claimed'): ?>
                                <span class="badge bg-danger-subtle text-danger px-3 py-2 rounded-pill">
                                    <i class="bi bi-exclamation-octagon me-1"></i>Already Claimed
                                </span>
                            <?php else: ?>
                                <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
                                    <i class="bi bi-check-circle me-1"></i>Ready to Claim
                                </span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Main Claim Form Card -->
        <div class="card border-0 shadow-sm bg-white mb-4">
            <div class="card-body p-4 p-md-5">

                <!-- Two-Factor Packaging Instructions -->
                <div class="alert alert-light border d-flex align-items-start mb-4 p-3 rounded-3">
                    <i class="bi bi-shield-check text-primary fs-3 me-3 mt-1"></i>
                    <div class="small text-secondary">
                        <strong class="text-dark d-block mb-1">Two-Factor Packaging Security:</strong>
                        The QR code on the box exterior verifies the product. To claim your points, scratch or peel the 
                        <strong>concealed scratch panel inside the box</strong> to reveal your 12-character secret claim code.
                    </div>
                </div>

                <form method="POST" action="<?= url('/claim') ?>" id="claimForm">
                    <?= csrf_field() ?>

                    <!-- Exterior Box Identifier (Optional / Auto-filled from QR) -->
                    <div class="mb-4">
                        <label for="box_uid" class="form-label fw-bold d-flex justify-content-between align-items-center">
                            <span>1. Box Identifier (QR Code) <span class="text-muted fw-normal small">(Optional)</span></span>
                            <button type="button" class="btn btn-sm btn-outline-secondary py-0 px-2" id="btnScanCamera" data-bs-toggle="modal" data-bs-target="#qrScannerModal">
                                <i class="bi bi-camera me-1"></i>Scan QR
                            </button>
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted"><i class="bi bi-upc-scan"></i></span>
                            <input type="text" 
                                   name="box_uid" 
                                   id="box_uid" 
                                   class="form-control font-monospace" 
                                   placeholder="e.g. BOX-4A633F0F-4B8263"
                                   value="<?= e(old('box_uid', $boxUid)) ?>"
                                   autocomplete="off">
                            <?php if (!empty($boxUid)): ?>
                                <a href="<?= url('/claim') ?>" class="btn btn-outline-secondary" title="Clear Box UID">
                                    <i class="bi bi-x-lg"></i>
                                </a>
                            <?php endif; ?>
                        </div>
                        <div class="form-text">
                            Encoded on the exterior packaging QR code. Pre-filled automatically when you scan the QR code.
                        </div>
                    </div>

                    <!-- Concealed Inner Secret Code -->
                    <div class="mb-4">
                        <label for="secret_code" class="form-label fw-bold">
                            2. Concealed Secret Code <span class="text-danger">*</span>
                        </label>
                        <div class="input-group input-group-lg">
                            <span class="input-group-text bg-light text-primary"><i class="bi bi-key-fill"></i></span>
                            <input type="text" 
                                   name="secret_code" 
                                   id="secret_code" 
                                   class="form-control font-monospace fw-bold text-primary fs-4" 
                                   placeholder="RB-XXXX-XXXX-XXXX"
                                   value="<?= e(old('secret_code')) ?>"
                                   required 
                                   autofocus 
                                   autocomplete="off"
                                   maxlength="20"
                                   style="letter-spacing: 2px;">
                        </div>
                        <div class="form-text">
                            Found printed inside your box scratch-off panel. Format: <code>RB-XXXX-XXXX-XXXX</code> (hyphens optional).
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary btn-lg fw-bold py-3 shadow-sm" id="btnSubmitClaim">
                            <i class="bi bi-gift-fill me-2"></i>Claim Points Instantly
                        </button>
                    </div>
                </form>

            </div>
        </div>

        <!-- Security & Help Notice -->
        <div class="card border-0 bg-transparent text-center">
            <div class="card-body p-2 text-muted small">
                <i class="bi bi-lock me-1"></i>
                Protected by anti-brute-force rate limiting and SHA-256 cryptographic verification.
                Each code is unique and valid for a single redemption.
            </div>
        </div>

    </div>
</div>

<!-- Camera QR Scanner Modal -->
<div class="modal fade" id="qrScannerModal" tabindex="-1" aria-labelledby="qrScannerModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="qrScannerModalLabel">
                    <i class="bi bi-camera me-2 text-primary"></i>Scan Packaging QR Code
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close" id="btnCloseScanner"></button>
            </div>
            <div class="modal-body p-4 text-center">
                <div id="scannerContainer" class="position-relative bg-dark rounded-3 overflow-hidden d-flex align-items-center justify-content-center" style="min-height: 260px;">
                    <video id="qrVideo" playsinline class="w-100" style="max-height: 320px; object-fit: cover; display: none;"></video>
                    <div id="scannerPlaceholder" class="p-4 text-white">
                        <i class="bi bi-qr-code-scan display-3 text-warning mb-3 d-block"></i>
                        <p class="mb-3 small">Point your device camera at the QR code printed on the outside of your product box.</p>
                        <button type="button" class="btn btn-warning fw-bold px-4" id="btnStartCamera">
                            <i class="bi bi-camera-video me-1"></i>Start Camera
                        </button>
                    </div>
                </div>
                <div id="scannerFeedback" class="small text-muted mt-3">
                    Allow camera access when prompted by your browser.
                </div>
            </div>
            <div class="modal-footer bg-light">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const codeInput = document.getElementById('secret_code');
    const boxInput = document.getElementById('box_uid');
    const claimForm = document.getElementById('claimForm');
    const submitBtn = document.getElementById('btnSubmitClaim');

    // Auto-uppercase code input and format guidance
    if (codeInput) {
        codeInput.addEventListener('input', function (e) {
            this.value = this.value.toUpperCase();
        });
    }

    // Submit button loading state
    if (claimForm && submitBtn) {
        claimForm.addEventListener('submit', function () {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Verifying Code...';
        });
    }

    // Camera QR Scanner using BarcodeDetector API if available, or manual URL parser fallback
    const btnStartCamera = document.getElementById('btnStartCamera');
    const qrVideo = document.getElementById('qrVideo');
    const scannerPlaceholder = document.getElementById('scannerPlaceholder');
    const scannerFeedback = document.getElementById('scannerFeedback');
    const btnCloseScanner = document.getElementById('btnCloseScanner');
    let videoStream = null;
    let detector = null;
    let scanInterval = null;

    if ('BarcodeDetector' in window) {
        try {
            detector = new BarcodeDetector({ formats: ['qr_code'] });
        } catch (e) {
            detector = null;
        }
    }

    async function startCamera() {
        try {
            scannerFeedback.textContent = 'Requesting camera access...';
            videoStream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'environment' }
            });
            qrVideo.srcObject = videoStream;
            qrVideo.style.display = 'block';
            scannerPlaceholder.style.display = 'none';
            await qrVideo.play();
            scannerFeedback.innerHTML = '<span class="text-success"><i class="bi bi-record-circle me-1"></i>Camera active. Align QR code inside view.</span>';

            if (detector) {
                scanInterval = setInterval(async () => {
                    try {
                        const barcodes = await detector.detect(qrVideo);
                        if (barcodes.length > 0) {
                            handleQrDetected(barcodes[0].rawValue);
                        }
                    } catch (err) {}
                }, 300);
            } else {
                scannerFeedback.innerHTML = '<span class="text-info">Camera feed active. Please enter code manually if automatic scanning is not supported on this browser.</span>';
            }
        } catch (err) {
            scannerFeedback.innerHTML = '<span class="text-danger"><i class="bi bi-exclamation-triangle me-1"></i>Camera permission denied or camera not found.</span>';
        }
    }

    function stopCamera() {
        if (scanInterval) {
            clearInterval(scanInterval);
            scanInterval = null;
        }
        if (videoStream) {
            videoStream.getTracks().forEach(track => track.stop());
            videoStream = null;
        }
        if (qrVideo) {
            qrVideo.style.display = 'none';
        }
        if (scannerPlaceholder) {
            scannerPlaceholder.style.display = 'block';
        }
    }

    function handleQrDetected(rawValue) {
        stopCamera();
        const modalEl = document.getElementById('qrScannerModal');
        const modal = bootstrap.Modal.getInstance(modalEl);
        if (modal) {
            modal.hide();
        }

        // Try extracting box_uid from URL or direct code
        let detectedUid = rawValue;
        try {
            const urlObj = new URL(rawValue);
            const param = urlObj.searchParams.get('box_uid');
            if (param) {
                detectedUid = param;
            }
        } catch (e) {}

        if (boxInput) {
            boxInput.value = detectedUid;
        }
        if (codeInput) {
            codeInput.focus();
        }
    }

    if (btnStartCamera) {
        btnStartCamera.addEventListener('click', startCamera);
    }

    const qrModalEl = document.getElementById('qrScannerModal');
    if (qrModalEl) {
        qrModalEl.addEventListener('hidden.bs.modal', stopCamera);
    }
});
</script>

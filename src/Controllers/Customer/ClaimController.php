<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Customer;

use PDO;
use RewardBox\Core\Database;
use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;
use RewardBox\Core\View;
use RewardBox\Services\CodeClaimService;
use RewardBox\Services\PointsLedgerService;

/**
 * Class ClaimController
 * Handles customer box code claiming workflows, including:
 * - Direct manual code entry
 * - QR code deep-links with pre-filled box UID (?box_uid=BOX-...)
 * - Real-time client-side QR scanner integration
 */
class ClaimController
{
    private CodeClaimService $claimService;

    public function __construct(?CodeClaimService $claimService = null)
    {
        $this->claimService = $claimService ?? new CodeClaimService();
    }

    /**
     * Display the code claim interface.
     */
    public function showClaim(Request $request): Response
    {
        $userId = (int)auth('id');
        $boxUid = trim((string)$request->get('box_uid', ''));

        // If old form input exists, prefer that
        $oldInputs = Session::getFlash('old_inputs');
        if (is_array($oldInputs) && !empty($oldInputs['box_uid'])) {
            $boxUid = trim((string)$oldInputs['box_uid']);
        }

        $boxPreview = null;
        if ($boxUid !== '') {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare('
                SELECT pc.public_box_uid, pc.points_value, pc.status, p.name AS product_name, p.sku AS product_sku
                FROM product_codes pc
                JOIN products p ON pc.product_id = p.id
                WHERE pc.public_box_uid = :box_uid
                LIMIT 1
            ');
            $stmt->execute([':box_uid' => $boxUid]);
            $boxPreview = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        }

        $currentBalance = PointsLedgerService::getUserBalance($userId);

        $html = View::render('customer/claim', [
            'title'          => 'Claim Product Code – RewardBox',
            'activeNav'      => 'claim',
            'boxUid'         => $boxUid,
            'boxPreview'     => $boxPreview,
            'currentBalance' => $currentBalance,
        ], 'customer');

        return Response::html($html);
    }

    /**
     * Process a code claim submission.
     */
    public function processClaim(Request $request): Response
    {
        $userId = (int)auth('id');
        $secretCode = (string)$request->post('secret_code', '');
        $boxUid = (string)$request->post('box_uid', '');
        $clientIp = $request->getIp();

        $result = $this->claimService->claimCode($userId, $secretCode, $boxUid, $clientIp);

        // Check if JSON request (e.g. from camera QR scanner AJAX)
        $accept = (string)$request->header('Accept');
        if (str_contains($accept, 'application/json')) {
            return Response::json($result, $result['success'] ? 200 : 422);
        }

        if (!$result['success']) {
            Session::flash('error', $result['error']);
            Session::flash('old_inputs', [
                'box_uid'     => $boxUid,
                'secret_code' => $secretCode,
            ]);

            $redirectUrl = url('/claim');
            if ($boxUid !== '') {
                $redirectUrl .= '?box_uid=' . urlencode($boxUid);
            }
            return Response::redirect($redirectUrl);
        }

        Session::flash('claim_success', $result);
        Session::flash('success', $result['message']);

        return Response::redirect(url('/claim'));
    }
}

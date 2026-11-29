<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Admin;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;
use RewardBox\Core\View;
use RewardBox\Services\FraudMonitoringService;

/**
 * Class FraudController (Admin)
 * Manages fraud monitoring, rate limit logs, blocked IPs, and suspicious velocity alerts.
 */
class FraudController
{
    private FraudMonitoringService $fraudService;

    public function __construct(?FraudMonitoringService $fraudService = null)
    {
        $this->fraudService = $fraudService ?? new FraudMonitoringService();
    }

    /**
     * Display fraud monitoring dashboard.
     */
    public function index(Request $request): Response
    {
        $incidents = $this->fraudService->getRateLimitIncidents(50, 0);
        $blocked = $this->fraudService->getBlockedEntries();
        $velocityAlerts = $this->fraudService->getVelocityAlerts();

        $html = View::render('admin/fraud/index', [
            'title'          => 'Fraud & Security Monitor – RewardBox Admin',
            'activeNav'      => 'fraud',
            'incidents'      => $incidents,
            'blocked'        => $blocked,
            'velocityAlerts' => $velocityAlerts,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Unblock an identifier or IP manually.
     */
    public function unblock(Request $request): Response
    {
        $id = (int)$request->post('id', 0);
        $adminId = (int)auth('id');

        $success = $this->fraudService->unblock($id, $adminId);

        if ($success) {
            Session::flash('success', 'Identifier or IP unblocked successfully.');
        } else {
            Session::flash('error', 'Failed to unblock identifier. Record not found.');
        }

        return Response::redirect(url('/admin/fraud'));
    }
}

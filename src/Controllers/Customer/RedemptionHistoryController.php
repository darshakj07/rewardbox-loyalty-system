<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Customer;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\View;
use RewardBox\Services\PointsLedgerService;
use RewardBox\Services\RedemptionService;

/**
 * Class RedemptionHistoryController (Customer)
 * Allows customers to track their redemption orders, vouchers, and fulfillment status.
 */
class RedemptionHistoryController
{
    private RedemptionService $redemptionService;

    public function __construct(?RedemptionService $redemptionService = null)
    {
        $this->redemptionService = $redemptionService ?? new RedemptionService();
    }

    /**
     * Display customer redemptions list.
     */
    public function index(Request $request): Response
    {
        $userId = (int)auth('id');
        $userBalance = PointsLedgerService::getUserBalance($userId);
        $redemptions = $this->redemptionService->getUserRedemptions($userId, 50, 0);

        $html = View::render('customer/redemptions/index', [
            'title'       => 'My Reward Redemptions – RewardBox',
            'activeNav'   => 'redemptions',
            'redemptions' => $redemptions,
            'userBalance' => $userBalance,
        ], 'customer');

        return Response::html($html);
    }
}

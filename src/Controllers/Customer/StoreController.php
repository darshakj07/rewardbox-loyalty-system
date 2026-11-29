<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Customer;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;
use RewardBox\Core\View;
use RewardBox\Services\PointsLedgerService;
use RewardBox\Services\RedemptionService;
use RewardBox\Services\RewardService;

/**
 * Class StoreController (Customer)
 * Renders the customer rewards catalog, point affordability indicators, and handles redemptions.
 */
class StoreController
{
    private RewardService $rewardService;
    private RedemptionService $redemptionService;

    public function __construct(
        ?RewardService $rewardService = null,
        ?RedemptionService $redemptionService = null
    ) {
        $this->rewardService = $rewardService ?? new RewardService();
        $this->redemptionService = $redemptionService ?? new RedemptionService();
    }

    /**
     * Display the rewards store catalog.
     */
    public function index(Request $request): Response
    {
        $userId = (int)auth('id');
        $userBalance = PointsLedgerService::getUserBalance($userId);

        $search = $request->get('search');
        $maxPoints = filter_var($request->get('max_points'), FILTER_VALIDATE_INT) ?: null;
        $sort = (string)$request->get('sort', 'points_asc');

        $rewards = $this->rewardService->getCustomerCatalog($userBalance, $search, $maxPoints, $sort);

        $html = View::render('customer/store/index', [
            'title'       => 'Rewards Store – RewardBox',
            'activeNav'   => 'store',
            'rewards'     => $rewards,
            'userBalance' => $userBalance,
            'search'      => $search,
            'maxPoints'   => $maxPoints,
            'sort'        => $sort,
        ], 'customer');

        return Response::html($html);
    }

    /**
     * Process a reward redemption request submission.
     */
    public function redeem(Request $request): Response
    {
        $userId = (int)auth('id');
        $rewardId = (int)$request->post('reward_id', 0);
        $shippingAddress = (string)$request->post('shipping_address', '');
        $notes = (string)$request->post('notes', '');

        $result = $this->redemptionService->createRedemption($userId, $rewardId, $shippingAddress, $notes);

        if (!$result['success']) {
            Session::flash('error', $result['error']);
            return Response::redirect(url('/rewards'));
        }

        Session::flash('redemption_success', $result);
        Session::flash('success', "Congratulations! Your redemption request for voucher {$result['voucher_code']} was placed successfully.");

        return Response::redirect(url('/customer/redemptions'));
    }
}

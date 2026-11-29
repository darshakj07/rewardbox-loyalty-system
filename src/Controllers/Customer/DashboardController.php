<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Customer;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\View;
use RewardBox\Services\PointsLedgerService;

/**
 * Class DashboardController (Customer)
 * Renders the customer loyalty dashboard with live points balance and earning metrics.
 */
class DashboardController
{
    public function index(Request $request): Response
    {
        $user = auth();
        $userId = (int)($user['id'] ?? 0);

        // Fetch live stats and points balance
        $stats = PointsLedgerService::getUserStats($userId);

        $html = View::render('customer/dashboard', [
            'title'     => 'Customer Dashboard – RewardBox',
            'activeNav' => 'dashboard',
            'user'      => $user,
            'stats'     => $stats,
        ], 'customer');

        return Response::html($html);
    }
}

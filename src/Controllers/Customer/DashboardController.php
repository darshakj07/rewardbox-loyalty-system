<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Customer;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\View;

/**
 * Class DashboardController (Customer)
 * Renders the customer loyalty dashboard.
 */
class DashboardController
{
    public function index(Request $request): Response
    {
        $user = auth();

        $html = View::render('customer/dashboard', [
            'title'     => 'Customer Dashboard – RewardBox',
            'activeNav' => 'dashboard',
            'user'      => $user,
        ], 'customer');

        return Response::html($html);
    }
}

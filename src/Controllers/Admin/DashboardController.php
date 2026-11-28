<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Admin;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\View;

/**
 * Class DashboardController (Admin)
 * Renders the factory owner / administrator executive dashboard.
 */
class DashboardController
{
    public function index(Request $request): Response
    {
        $user = auth();

        $html = View::render('admin/dashboard', [
            'title'     => 'Admin Console – RewardBox',
            'activeNav' => 'dashboard',
            'user'      => $user,
        ], 'admin');

        return Response::html($html);
    }
}

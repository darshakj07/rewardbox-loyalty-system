<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Admin;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\View;
use RewardBox\Services\AnalyticsService;

/**
 * Class DashboardController (Admin)
 * Powers the executive factory loyalty dashboard with operational KPIs and Chart.js trend charts.
 */
class DashboardController
{
    private AnalyticsService $analyticsService;

    public function __construct(?AnalyticsService $analyticsService = null)
    {
        $this->analyticsService = $analyticsService ?? new AnalyticsService();
    }

    public function index(Request $request): Response
    {
        $user = auth();

        // 1. Operational KPIs
        $kpis = $this->analyticsService->getKpiSummary();

        // 2. 7-Day Chart.js Trend Data
        $trends = $this->analyticsService->getTrends(7);

        // 3. Top Claimed Products
        $topProducts = $this->analyticsService->getTopProducts(5);

        $html = View::render('admin/dashboard', [
            'title'       => 'Executive Dashboard – RewardBox Admin',
            'activeNav'   => 'dashboard',
            'user'        => $user,
            'kpis'        => $kpis,
            'trends'      => $trends,
            'topProducts' => $topProducts,
        ], 'admin');

        return Response::html($html);
    }
}

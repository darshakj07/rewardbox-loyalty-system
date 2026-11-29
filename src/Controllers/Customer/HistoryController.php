<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Customer;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\View;
use RewardBox\Services\PointsLedgerService;

/**
 * Class HistoryController
 * Renders the customer's immutable points ledger history and earning statements.
 */
class HistoryController
{
    /**
     * Display points transaction ledger.
     */
    public function index(Request $request): Response
    {
        $userId = (int)auth('id');
        $page = max(1, (int)$request->get('page', 1));
        $limit = 20;
        $offset = ($page - 1) * $limit;
        $typeFilter = $request->get('type');
        if ($typeFilter === '') {
            $typeFilter = null;
        }

        $historyData = PointsLedgerService::getUserHistory($userId, $limit, $offset, $typeFilter);
        $stats = PointsLedgerService::getUserStats($userId);

        $totalPages = max(1, (int)ceil($historyData['total'] / $limit));

        $html = View::render('customer/history', [
            'title'        => 'Points History & Ledger – RewardBox',
            'activeNav'    => 'history',
            'transactions' => $historyData['transactions'],
            'total'        => $historyData['total'],
            'page'         => $page,
            'totalPages'   => $totalPages,
            'typeFilter'   => $typeFilter,
            'stats'        => $stats,
        ], 'customer');

        return Response::html($html);
    }
}

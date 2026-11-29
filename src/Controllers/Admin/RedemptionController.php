<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Admin;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;
use RewardBox\Core\View;
use RewardBox\Services\RedemptionService;

/**
 * Class RedemptionController (Admin)
 * Manages customer reward redemptions, status approval workflows, fulfillment, and rejections.
 */
class RedemptionController
{
    private RedemptionService $redemptionService;

    public function __construct(?RedemptionService $redemptionService = null)
    {
        $this->redemptionService = $redemptionService ?? new RedemptionService();
    }

    /**
     * Display redemptions list with status filtering.
     */
    public function index(Request $request): Response
    {
        $status = $request->get('status');
        $search = $request->get('search');

        $filters = [];
        if (!empty($status)) {
            $filters['status'] = $status;
        }
        if (!empty($search)) {
            $filters['search'] = $search;
        }

        $redemptions = $this->redemptionService->getAll($filters, 100, 0);

        $html = View::render('admin/redemptions/index', [
            'title'       => 'Customer Redemptions – RewardBox Admin',
            'activeNav'   => 'redemptions',
            'redemptions' => $redemptions,
            'status'      => $status,
            'search'      => $search,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * View detailed redemption request and order information.
     */
    public function view(Request $request): Response
    {
        $id = (int)$request->get('id', 0);
        $redemption = $this->redemptionService->getById($id);

        if (!$redemption) {
            Session::flash('error', 'Redemption record not found.');
            return Response::redirect(url('/admin/redemptions'));
        }

        $html = View::render('admin/redemptions/view', [
            'title'      => "Redemption #{$redemption['redemption_code']} – RewardBox Admin",
            'activeNav'  => 'redemptions',
            'redemption' => $redemption,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Update redemption request status.
     */
    public function updateStatus(Request $request): Response
    {
        $id = (int)$request->post('id', 0);
        $newStatus = (string)$request->post('status', '');
        $adminNotes = (string)$request->post('admin_notes', '');
        $adminId = (int)auth('id');

        $result = $this->redemptionService->updateStatus($id, $newStatus, $adminId, $adminNotes);

        if (!$result['success']) {
            Session::flash('error', $result['error']);
        } else {
            Session::flash('success', $result['message']);
        }

        return Response::redirect(url("/admin/redemptions/view?id={$id}"));
    }
}

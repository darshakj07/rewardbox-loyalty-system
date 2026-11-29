<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Admin;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;
use RewardBox\Core\View;
use RewardBox\Services\RewardService;

/**
 * Class RewardController (Admin)
 * Handles administrative reward catalog management (CRUD, stock, point costs).
 */
class RewardController
{
    private RewardService $rewardService;

    public function __construct(?RewardService $rewardService = null)
    {
        $this->rewardService = $rewardService ?? new RewardService();
    }

    /**
     * Display reward catalog list.
     */
    public function index(Request $request): Response
    {
        $search = $request->get('search');
        $filters = [];
        if (!empty($search)) {
            $filters['search'] = $search;
        }

        $rewards = $this->rewardService->getAll($filters, 100, 0);

        $html = View::render('admin/rewards/index', [
            'title'     => 'Rewards Catalog Management – RewardBox Admin',
            'activeNav' => 'rewards',
            'rewards'   => $rewards,
            'search'    => $search,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Show form to create a new reward.
     */
    public function create(Request $request): Response
    {
        $html = View::render('admin/rewards/form', [
            'title'     => 'Add New Reward – RewardBox Admin',
            'activeNav' => 'rewards',
            'reward'    => null,
            'isEdit'    => false,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Store a newly created reward.
     */
    public function store(Request $request): Response
    {
        $adminId = (int)auth('id');
        $result = $this->rewardService->create($request->all(), $adminId);

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
            Session::flash('old_inputs', $request->all());
            return Response::redirect(url('/admin/rewards/create'));
        }

        Session::flash('success', "Reward '{$result['reward']['name']}' created successfully.");
        return Response::redirect(url('/admin/rewards'));
    }

    /**
     * Show form to edit an existing reward.
     */
    public function edit(Request $request): Response
    {
        $id = (int)$request->get('id', 0);
        $reward = $this->rewardService->getById($id);

        if (!$reward) {
            Session::flash('error', 'Reward item not found.');
            return Response::redirect(url('/admin/rewards'));
        }

        $html = View::render('admin/rewards/form', [
            'title'     => 'Edit Reward – RewardBox Admin',
            'activeNav' => 'rewards',
            'reward'    => $reward,
            'isEdit'    => true,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Update an existing reward.
     */
    public function update(Request $request): Response
    {
        $id = (int)$request->post('id', 0);
        $adminId = (int)auth('id');
        $result = $this->rewardService->update($id, $request->all(), $adminId);

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
            Session::flash('old_inputs', $request->all());
            return Response::redirect(url("/admin/rewards/edit?id={$id}"));
        }

        Session::flash('success', "Reward '{$result['reward']['name']}' updated successfully.");
        return Response::redirect(url('/admin/rewards'));
    }

    /**
     * Toggle active status.
     */
    public function toggleStatus(Request $request): Response
    {
        $id = (int)$request->post('id', 0);
        $adminId = (int)auth('id');
        $result = $this->rewardService->toggleStatus($id, $adminId);

        if (!$result['success']) {
            Session::flash('error', $result['error']);
        } else {
            Session::flash('success', $result['message']);
        }

        return Response::redirect(url('/admin/rewards'));
    }
}

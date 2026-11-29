<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Admin;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\View;
use RewardBox\Services\AuditService;

/**
 * Class AuditLogController (Admin)
 * Displays searchable, immutable audit trails for administrative and security accountability.
 */
class AuditLogController
{
    /**
     * Display audit logs list with search and filtering.
     */
    public function index(Request $request): Response
    {
        $page = max(1, (int)$request->get('page', 1));
        $limit = 50;
        $offset = ($page - 1) * $limit;

        $action = $request->get('action');
        $entityType = $request->get('entity_type');
        $search = $request->get('search');

        $filters = [];
        if (!empty($action)) $filters['action'] = $action;
        if (!empty($entityType)) $filters['entity_type'] = $entityType;
        if (!empty($search)) $filters['search'] = $search;

        $result = AuditService::getLogs($filters, $limit, $offset);

        $totalPages = max(1, (int)ceil($result['total'] / $limit));

        $html = View::render('admin/audit/index', [
            'title'       => 'Audit Logs & Security Trail – RewardBox Admin',
            'activeNav'   => 'audit',
            'logs'        => $result['logs'],
            'total'       => $result['total'],
            'page'        => $page,
            'totalPages'  => $totalPages,
            'action'      => $action,
            'entityType'  => $entityType,
            'search'      => $search,
        ], 'admin');

        return Response::html($html);
    }
}

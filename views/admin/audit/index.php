<div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-2">
    <div>
        <h2 class="fw-bold mb-1">
            <i class="bi bi-journal-text text-primary me-2"></i>System Audit Trail
        </h2>
        <p class="text-muted mb-0">Immutable record of administrative operations, security actions, and catalog mutations.</p>
    </div>
</div>

<!-- Search & Filter Card -->
<div class="card border-0 shadow-sm bg-white mb-4">
    <div class="card-body p-3">
        <form method="GET" action="<?= url('/admin/audit-logs') ?>" class="row g-2 align-items-center">
            <div class="col-md-3">
                <input type="text" name="action" class="form-control form-control-sm" placeholder="Action (e.g. code_claimed)" value="<?= e($action ?? '') ?>">
            </div>
            <div class="col-md-3">
                <input type="text" name="entity_type" class="form-control form-control-sm" placeholder="Entity (e.g. products)" value="<?= e($entityType ?? '') ?>">
            </div>
            <div class="col-md-4">
                <input type="text" name="search" class="form-control form-control-sm" placeholder="Search IP, user name, or keyword..." value="<?= e($search ?? '') ?>">
            </div>
            <div class="col-md-2 text-end">
                <button type="submit" class="btn btn-sm btn-secondary w-100">Filter</button>
            </div>
        </form>
    </div>
</div>

<!-- Logs Table Card -->
<div class="card border-0 shadow-sm bg-white">
    <div class="card-header bg-white py-3 border-bottom d-flex justify-content-between align-items-center">
        <span class="fw-bold text-dark">Audit Events (<?= (int)$total ?> recorded)</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light small text-uppercase text-secondary">
                <tr>
                    <th scope="col" class="ps-4">ID</th>
                    <th scope="col">Timestamp</th>
                    <th scope="col">Action</th>
                    <th scope="col">Entity</th>
                    <th scope="col">User</th>
                    <th scope="col">IP Address</th>
                    <th scope="col" class="text-end pe-4">Payload</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($logs)): ?>
                    <tr>
                        <td colspan="7" class="text-center py-5 text-muted">
                            <i class="bi bi-journal-x fs-1 d-block mb-2 text-secondary"></i>
                            No audit log events found matching criteria.
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($logs as $log): ?>
                        <tr>
                            <td class="ps-4 text-muted small">#<?= (int)$log['id'] ?></td>
                            <td class="small text-muted">
                                <div><?= date('M d, Y', strtotime($log['created_at'])) ?></div>
                                <div><?= date('h:i:s A', strtotime($log['created_at'])) ?></div>
                            </td>
                            <td>
                                <span class="badge bg-primary-subtle text-primary border font-monospace">
                                    <?= e($log['action']) ?>
                                </span>
                            </td>
                            <td>
                                <span class="text-dark small fw-medium"><?= e($log['entity_type']) ?></span>
                                <?php if (!empty($log['entity_id'])): ?>
                                    <small class="text-muted">(#<?= (int)$log['entity_id'] ?>)</small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if (!empty($log['user_name'])): ?>
                                    <span class="fw-medium text-dark"><?= e($log['user_name']) ?></span>
                                    <span class="badge bg-light text-muted border ms-1" style="font-size: 0.65rem;"><?= e($log['user_role'] ?? '') ?></span>
                                <?php else: ?>
                                    <span class="text-muted small"><em>System / Guest</em></span>
                                <?php endif; ?>
                            </td>
                            <td class="small font-monospace text-secondary">
                                <?= e($log['ip_address'] ?? 'N/A') ?>
                            </td>
                            <td class="text-end pe-4">
                                <?php if (!empty($log['new_values'])): ?>
                                    <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2" data-bs-toggle="collapse" data-bs-target="#logJson<?= (int)$log['id'] ?>">
                                        <i class="bi bi-code-slash"></i> JSON
                                    </button>
                                <?php else: ?>
                                    <span class="text-muted small">&mdash;</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php if (!empty($log['new_values'])): ?>
                            <tr class="collapse" id="logJson<?= (int)$log['id'] ?>">
                                <td colspan="7" class="bg-light p-3 ps-4">
                                    <div class="small text-secondary mb-1 fw-bold">Payload Details:</div>
                                    <pre class="bg-white p-2 rounded border small mb-0 font-monospace"><code><?= e(json_encode(json_decode($log['new_values']), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) ?></code></pre>
                                </td>
                            </tr>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Pagination -->
    <?php if ($totalPages > 1): ?>
        <div class="card-footer bg-white border-top py-3 d-flex justify-content-between align-items-center">
            <span class="small text-muted">Showing page <?= $page ?> of <?= $totalPages ?></span>
            <nav aria-label="Audit pagination">
                <ul class="pagination pagination-sm mb-0">
                    <li class="page-item <?= $page <= 1 ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= url('/admin/audit-logs?page=' . ($page - 1) . ($action ? '&action=' . urlencode($action) : '')) ?>">Previous</a>
                    </li>
                    <?php for ($p = 1; $p <= min(10, $totalPages); $p++): ?>
                        <li class="page-item <?= $p === $page ? 'active' : '' ?>">
                            <a class="page-link" href="<?= url('/admin/audit-logs?page=' . $p . ($action ? '&action=' . urlencode($action) : '')) ?>"><?= $p ?></a>
                        </li>
                    <?php endfor; ?>
                    <li class="page-item <?= $page >= $totalPages ? 'disabled' : '' ?>">
                        <a class="page-link" href="<?= url('/admin/audit-logs?page=' . ($page + 1) . ($action ? '&action=' . urlencode($action) : '')) ?>">Next</a>
                    </li>
                </ul>
            </nav>
        </div>
    <?php endif; ?>
</div>

<?php

declare(strict_types=1);

namespace RewardBox\Services;

use RewardBox\Core\Database;

/**
 * Class AuditService
 * Records security and administrative events into the audit_logs table.
 */
class AuditService
{
    /**
     * Log an administrative or security event.
     */
    public static function log(
        string $action,
        string $entityType,
        ?int $entityId = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            $user = auth();
            $userId = $user && isset($user['id']) ? (int)$user['id'] : null;

            $ip = (string)($_SERVER['REMOTE_ADDR'] ?? '127.0.0.1');
            $ua = mb_substr((string)($_SERVER['HTTP_USER_AGENT'] ?? 'CLI/Internal'), 0, 255);

            $oldJson = $oldValues !== null ? json_encode($oldValues, JSON_UNESCAPED_SLASHES) : null;
            $newJson = $newValues !== null ? json_encode($newValues, JSON_UNESCAPED_SLASHES) : null;

            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare('
                INSERT INTO audit_logs (user_id, action, entity_type, entity_id, old_values, new_values, ip_address, user_agent, created_at)
                VALUES (:user_id, :action, :entity_type, :entity_id, :old_values, :new_values, :ip_address, :user_agent, NOW())
            ');
            $stmt->execute([
                ':user_id'     => $userId,
                ':action'      => $action,
                ':entity_type' => $entityType,
                ':entity_id'   => $entityId,
                ':old_values'  => $oldJson,
                ':new_values'  => $newJson,
                ':ip_address'  => $ip,
                ':user_agent'  => $ua,
            ]);
        } catch (\Throwable $e) {
            // Fail silently on audit write to avoid failing primary user transactions
        }
    }

    /**
     * Retrieve audit logs with flexible filtering for the admin console.
     *
     * @param array{action?: string, entity_type?: string, search?: string} $filters
     * @return array{logs: array<int, array>, total: int}
     */
    public static function getLogs(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $db = Database::getInstance()->getConnection();
        $where = [];
        $params = [];

        if (!empty($filters['action'])) {
            $where[] = 'a.action = :action';
            $params[':action'] = $filters['action'];
        }

        if (!empty($filters['entity_type'])) {
            $where[] = 'a.entity_type = :entity_type';
            $params[':entity_type'] = $filters['entity_type'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(a.action LIKE :search OR a.entity_type LIKE :search OR a.ip_address LIKE :search OR u.name LIKE :search OR u.email LIKE :search)';
            $params[':search'] = '%' . trim((string)$filters['search']) . '%';
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Total count
        $countStmt = $db->prepare("
            SELECT COUNT(*) 
            FROM audit_logs a 
            LEFT JOIN users u ON a.user_id = u.id 
            {$whereSql}
        ");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Paginated rows
        $sql = "
            SELECT a.*, u.name AS user_name, u.email AS user_email, u.role AS user_role
            FROM audit_logs a
            LEFT JOIN users u ON a.user_id = u.id
            {$whereSql}
            ORDER BY a.id DESC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', max(1, $limit), \PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), \PDO::PARAM_INT);
        $stmt->execute();

        return [
            'logs'  => $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [],
            'total' => $total,
        ];
    }
}

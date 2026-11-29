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
}

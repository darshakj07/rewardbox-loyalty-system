<?php

declare(strict_types=1);

namespace RewardBox\Services;

use PDO;
use RewardBox\Core\Database;

/**
 * Class FraudMonitoringService
 * Monitors rate limit violations, blocked IP addresses, and suspicious velocity patterns.
 */
class FraudMonitoringService
{
    /**
     * Retrieve all logged rate limit incidents with status (blocked or active threshold).
     */
    public function getRateLimitIncidents(int $limit = 50, int $offset = 0): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = "
            SELECT id, action_key, identifier, attempt_count, first_attempt_at, last_attempt_at, is_blocked, blocked_until
            FROM rate_limit_logs
            ORDER BY last_attempt_at DESC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Get currently blocked identifiers.
     */
    public function getBlockedEntries(): array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query("
            SELECT * FROM rate_limit_logs 
            WHERE is_blocked = 1 AND (blocked_until IS NULL OR blocked_until > NOW())
            ORDER BY blocked_until DESC
        ");
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Unblock an identifier or IP manually.
     */
    public function unblock(int $id, int $adminId): bool
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare("SELECT action_key, identifier FROM rate_limit_logs WHERE id = :id LIMIT 1");
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return false;
        }

        RateLimiterService::clear($row['action_key'], $row['identifier']);

        AuditService::log('fraud_identifier_unblocked', 'rate_limit_logs', $id, null, [
            'action_key' => $row['action_key'],
            'identifier' => $row['identifier'],
            'admin_id'   => $adminId,
        ]);

        return true;
    }

    /**
     * Detect suspicious claim velocity (e.g. IPs with >= 5 claims within 10 minutes).
     */
    public function getVelocityAlerts(): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = "
            SELECT claim_ip, COUNT(*) AS recent_claims, MIN(claimed_at) AS first_claim, MAX(claimed_at) AS last_claim
            FROM product_codes
            WHERE status = 'claimed' 
              AND claim_ip IS NOT NULL 
              AND claimed_at >= DATE_SUB(NOW(), INTERVAL 30 MINUTE)
            GROUP BY claim_ip
            HAVING recent_claims >= 3
            ORDER BY recent_claims DESC
        ";
        $stmt = $db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}

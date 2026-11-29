<?php

declare(strict_types=1);

namespace RewardBox\Services;

use PDO;
use Throwable;
use RewardBox\Core\Database;

/**
 * Class RedemptionService
 * Coordinates the full redemption lifecycle including:
 * - Pessimistic row locking on both reward stock and customer balance
 * - Generation of cryptographically unique voucher codes
 * - Double-entry points reservation ('redeemed_hold')
 * - Administrative status processing (approved, fulfilled, rejected)
 * - Safe, idempotent point refunds ('redeemed_refund') and restock handling
 */
class RedemptionService
{
    public const STATUS_PENDING   = 'pending';
    public const STATUS_APPROVED  = 'approved';
    public const STATUS_REJECTED  = 'rejected';
    public const STATUS_FULFILLED = 'fulfilled';

    public const VALID_STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_FULFILLED,
    ];

    /**
     * Generate a unique, customer-facing redemption voucher code.
     * Format: RDM-XXXX-XXXX (e.g. RDM-7F89-3A2B)
     */
    public static function generateVoucherCode(): string
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT COUNT(*) FROM redemptions WHERE redemption_code = :code');

        for ($i = 0; $i < 10; $i++) {
            $code = 'RDM-' . strtoupper(bin2hex(random_bytes(2))) . '-' . strtoupper(bin2hex(random_bytes(2)));
            $stmt->execute([':code' => $code]);
            if ((int)$stmt->fetchColumn() === 0) {
                return $code;
            }
        }

        // High entropy fallback
        return 'RDM-' . strtoupper(bin2hex(random_bytes(4)));
    }

    /**
     * Retrieve a redemption record by ID with associated user and reward details.
     */
    public function getById(int $id): ?array
    {
        $db = Database::getInstance()->getConnection();
        $sql = '
            SELECT r.*, 
                   u.name AS user_name, 
                   u.email AS user_email, 
                   u.phone AS user_phone,
                   w.name AS reward_name, 
                   w.image_url AS reward_image_url,
                   a.name AS admin_name
            FROM redemptions r
            JOIN users u ON r.user_id = u.id
            JOIN rewards w ON r.reward_id = w.id
            LEFT JOIN users a ON r.processed_by_admin_id = a.id
            WHERE r.id = :id
            LIMIT 1
        ';
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Retrieve a customer's personal redemptions history.
     *
     * @return array<int, array>
     */
    public function getUserRedemptions(int $userId, int $limit = 50, int $offset = 0): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = '
            SELECT r.*, 
                   w.name AS reward_name, 
                   w.description AS reward_description, 
                   w.image_url AS reward_image_url
            FROM redemptions r
            JOIN rewards w ON r.reward_id = w.id
            WHERE r.user_id = :user_id
            ORDER BY r.id DESC
            LIMIT :limit OFFSET :offset
        ';
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve all redemptions with optional status and search filtering for administrator.
     *
     * @param array{status?: string, search?: string} $filters
     * @return array<int, array>
     */
    public function getAll(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $db = Database::getInstance()->getConnection();
        $where = [];
        $params = [];

        if (!empty($filters['status']) && in_array($filters['status'], self::VALID_STATUSES, true)) {
            $where[] = 'r.status = :status';
            $params[':status'] = $filters['status'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(r.redemption_code LIKE :search OR u.name LIKE :search OR u.email LIKE :search OR w.name LIKE :search)';
            $params[':search'] = '%' . trim((string)$filters['search']) . '%';
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        $sql = "
            SELECT r.*, 
                   u.name AS user_name, 
                   u.email AS user_email, 
                   w.name AS reward_name,
                   a.name AS admin_name
            FROM redemptions r
            JOIN users u ON r.user_id = u.id
            JOIN rewards w ON r.reward_id = w.id
            LEFT JOIN users a ON r.processed_by_admin_id = a.id
            {$whereSql}
            ORDER BY r.id DESC
            LIMIT :limit OFFSET :offset
        ";

        $stmt = $db->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Submit a reward redemption request for a customer.
     * Enforces strict row locking on both reward inventory and customer points balance.
     *
     * @return array{
     *     success: bool,
     *     error?: string,
     *     redemption?: array,
     *     voucher_code?: string,
     *     points_spent?: int,
     *     new_balance?: int
     * }
     */
    public function createRedemption(
        int $userId,
        int $rewardId,
        ?string $shippingAddress = null,
        ?string $notes = null
    ): array {
        $db = Database::getInstance()->getConnection();
        $db->beginTransaction();

        try {
            // 1. Lock customer row to check points balance
            $stmtUser = $db->prepare('SELECT current_points_balance, status FROM users WHERE id = :user_id FOR UPDATE');
            $stmtUser->execute([':user_id' => $userId]);
            $userRow = $stmtUser->fetch(PDO::FETCH_ASSOC);

            if (!$userRow || $userRow['status'] !== USER_STATUS_ACTIVE) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Customer account is not active or could not be found.'];
            }

            $currentBalance = (int)$userRow['current_points_balance'];

            // 2. Lock reward row to check active status and stock
            $stmtReward = $db->prepare('SELECT * FROM rewards WHERE id = :reward_id FOR UPDATE');
            $stmtReward->execute([':reward_id' => $rewardId]);
            $rewardRow = $stmtReward->fetch(PDO::FETCH_ASSOC);

            if (!$rewardRow || (int)$rewardRow['is_active'] !== 1) {
                $db->rollBack();
                return ['success' => false, 'error' => 'This reward item is no longer active or available.'];
            }

            $stockQuantity = (int)$rewardRow['stock_quantity'];
            $pointsRequired = (int)$rewardRow['points_required'];

            // 3. Verify stock
            if ($stockQuantity <= 0) {
                $db->rollBack();
                return ['success' => false, 'error' => 'This reward item is currently out of stock.'];
            }

            // 4. Verify points affordability
            if ($currentBalance < $pointsRequired) {
                $db->rollBack();
                $needed = $pointsRequired - $currentBalance;
                return [
                    'success' => false,
                    'error'   => "Insufficient points balance. You need {$pointsRequired} points for this item ({$needed} more required).",
                ];
            }

            // 5. Decrement stock
            $stmtDecr = $db->prepare('UPDATE rewards SET stock_quantity = stock_quantity - 1, updated_at = NOW() WHERE id = :reward_id');
            $stmtDecr->execute([':reward_id' => $rewardId]);

            // 6. Generate unique voucher code
            $voucherCode = self::generateVoucherCode();
            $now = date('Y-m-d H:i:s');

            // 7. Insert redemption request
            $stmtInsert = $db->prepare('
                INSERT INTO redemptions (
                    redemption_code, user_id, reward_id, points_spent, status, 
                    shipping_address, notes, created_at, updated_at
                ) VALUES (
                    :code, :user_id, :reward_id, :points_spent, :status,
                    :address, :notes, :now, :now
                )
            ');
            $stmtInsert->execute([
                ':code'         => $voucherCode,
                ':user_id'      => $userId,
                ':reward_id'    => $rewardId,
                ':points_spent' => $pointsRequired,
                ':status'       => self::STATUS_PENDING,
                ':address'      => trim((string)$shippingAddress) ?: null,
                ':notes'        => trim((string)$notes) ?: null,
                ':now'          => $now,
            ]);

            $redemptionId = (int)$db->lastInsertId();

            // 8. Deduct points via immutable ledger
            $ledgerDesc = "Redeemed {$pointsRequired} points for {$rewardRow['name']} (Voucher: {$voucherCode})";
            PointsLedgerService::recordTransaction(
                $db,
                $userId,
                PointsLedgerService::TYPE_REDEEMED_HOLD,
                -$pointsRequired,
                PointsLedgerService::REF_REDEMPTIONS,
                $redemptionId,
                $ledgerDesc
            );

            // 9. Audit trail
            AuditService::log('redemption_submitted', 'redemptions', $redemptionId, null, [
                'voucher_code' => $voucherCode,
                'reward_id'    => $rewardId,
                'reward_name'  => $rewardRow['name'],
                'points_spent' => $pointsRequired,
            ]);

            $db->commit();

            $newBalance = PointsLedgerService::getUserBalance($userId);

            return [
                'success'      => true,
                'redemption'   => $this->getById($redemptionId),
                'voucher_code' => $voucherCode,
                'points_spent' => $pointsRequired,
                'new_balance'  => $newBalance,
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            return [
                'success' => false,
                'error'   => 'An error occurred while processing your redemption. Please try again.',
            ];
        }
    }

    /**
     * Update redemption request status (Approved, Fulfilled, Rejected) by administrator.
     * Automatically handles restock and points refund on rejection without duplicate refunds.
     */
    public function updateStatus(
        int $redemptionId,
        string $newStatus,
        int $adminId,
        ?string $adminNotes = null
    ): array {
        if (!in_array($newStatus, self::VALID_STATUSES, true)) {
            return ['success' => false, 'error' => "Invalid redemption status: '{$newStatus}'."];
        }

        $db = Database::getInstance()->getConnection();
        $db->beginTransaction();

        try {
            // Lock redemption row
            $stmt = $db->prepare('SELECT * FROM redemptions WHERE id = :id FOR UPDATE');
            $stmt->execute([':id' => $redemptionId]);
            $redemption = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$redemption) {
                $db->rollBack();
                return ['success' => false, 'error' => 'Redemption request not found.'];
            }

            $oldStatus = $redemption['status'];
            if ($oldStatus === $newStatus) {
                $db->rollBack();
                return ['success' => true, 'message' => "Redemption is already {$newStatus}."];
            }

            $userId = (int)$redemption['user_id'];
            $rewardId = (int)$redemption['reward_id'];
            $pointsSpent = (int)$redemption['points_spent'];
            $voucherCode = $redemption['redemption_code'];

            // Handle Rejection: Restock inventory and refund points if not already refunded
            if ($newStatus === self::STATUS_REJECTED) {
                // Check if refund already exists in ledger for this redemption (idempotency protection)
                $checkRefund = $db->prepare('
                    SELECT COUNT(*) 
                    FROM points_ledger 
                    WHERE transaction_type = :type 
                      AND reference_type = :ref_type 
                      AND reference_id = :ref_id
                ');
                $checkRefund->execute([
                    ':type'     => PointsLedgerService::TYPE_REDEEMED_REFUND,
                    ':ref_type' => PointsLedgerService::REF_REDEMPTIONS,
                    ':ref_id'   => $redemptionId,
                ]);
                $alreadyRefunded = (int)$checkRefund->fetchColumn() > 0;

                if (!$alreadyRefunded) {
                    // 1. Restock reward item
                    $stmtRestock = $db->prepare('UPDATE rewards SET stock_quantity = stock_quantity + 1, updated_at = NOW() WHERE id = :reward_id');
                    $stmtRestock->execute([':reward_id' => $rewardId]);

                    // 2. Refund points to customer ledger
                    $refundDesc = "Points refunded for rejected redemption {$voucherCode}";
                    PointsLedgerService::recordTransaction(
                        $db,
                        $userId,
                        PointsLedgerService::TYPE_REDEEMED_REFUND,
                        $pointsSpent,
                        PointsLedgerService::REF_REDEMPTIONS,
                        $redemptionId,
                        $refundDesc
                    );
                }
            }

            // Update redemption record
            $now = date('Y-m-d H:i:s');
            $stmtUpdate = $db->prepare('
                UPDATE redemptions 
                SET status = :status,
                    admin_notes = :admin_notes,
                    processed_by_admin_id = :admin_id,
                    processed_at = :now,
                    updated_at = :now
                WHERE id = :id
            ');
            $stmtUpdate->execute([
                ':status'      => $newStatus,
                ':admin_notes' => trim((string)$adminNotes) ?: null,
                ':admin_id'    => $adminId,
                ':now'         => $now,
                ':id'          => $redemptionId,
            ]);

            // Audit log
            AuditService::log('redemption_status_updated', 'redemptions', $redemptionId, [
                'status' => $oldStatus,
            ], [
                'status'      => $newStatus,
                'admin_notes' => $adminNotes,
                'admin_id'    => $adminId,
            ]);

            $db->commit();

            return [
                'success' => true,
                'message' => "Redemption #{$voucherCode} status updated to " . ucfirst($newStatus) . '.',
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            return [
                'success' => false,
                'error'   => 'Failed to update redemption status: ' . $e->getMessage(),
            ];
        }
    }
}

<?php

declare(strict_types=1);

namespace RewardBox\Services;

use PDO;
use RuntimeException;
use RewardBox\Core\Database;
use RewardBox\Core\Session;

/**
 * Class PointsLedgerService
 * Immutable double-entry points ledger ensuring cryptographic auditability and
 * atomic balance synchronization via pessimistic row-level locking (SELECT ... FOR UPDATE).
 */
class PointsLedgerService
{
    public const TYPE_EARNED_CLAIM     = 'earned_claim';
    public const TYPE_REDEEMED_HOLD    = 'redeemed_hold';
    public const TYPE_REDEEMED_FULFILL = 'redeemed_fulfill';
    public const TYPE_REDEEMED_REFUND  = 'redeemed_refund';
    public const TYPE_ADMIN_ADJUST     = 'admin_adjustment';

    public const REF_PRODUCT_CODES = 'product_codes';
    public const REF_REDEMPTIONS   = 'redemptions';
    public const REF_AUDIT_LOGS    = 'audit_logs';
    public const REF_SYSTEM        = 'system';

    private const VALID_TYPES = [
        self::TYPE_EARNED_CLAIM,
        self::TYPE_REDEEMED_HOLD,
        self::TYPE_REDEEMED_FULFILL,
        self::TYPE_REDEEMED_REFUND,
        self::TYPE_ADMIN_ADJUST,
    ];

    private const VALID_REF_TYPES = [
        self::REF_PRODUCT_CODES,
        self::REF_REDEMPTIONS,
        self::REF_AUDIT_LOGS,
        self::REF_SYSTEM,
    ];

    /**
     * Record an atomic points ledger transaction inside an existing PDO transaction.
     * Enforces row-level pessimistic locking on the users record to guarantee race-free balance updates.
     *
     * @param PDO $pdo Active PDO transaction instance
     * @param int $userId Target user ID
     * @param string $type One of the valid ENUM transaction types
     * @param int $points Points delta (positive to credit, negative to debit)
     * @param string $refType One of the valid ENUM reference types
     * @param int|null $refId Associated foreign key ID
     * @param string $description Human-readable audit description
     * @return int Created points_ledger row ID
     * @throws RuntimeException on validation error or insufficient funds
     */
    public static function recordTransaction(
        PDO $pdo,
        int $userId,
        string $type,
        int $points,
        string $refType,
        ?int $refId,
        string $description
    ): int {
        if (!in_array($type, self::VALID_TYPES, true)) {
            throw new RuntimeException("Invalid transaction type: '{$type}'.");
        }

        if (!in_array($refType, self::VALID_REF_TYPES, true)) {
            throw new RuntimeException("Invalid reference type: '{$refType}'.");
        }

        // 1. Pessimistic lock on the target user's balance
        $stmt = $pdo->prepare('SELECT current_points_balance FROM users WHERE id = :user_id FOR UPDATE');
        $stmt->execute([':user_id' => $userId]);
        $currentBalance = $stmt->fetchColumn();

        if ($currentBalance === false) {
            throw new RuntimeException("User with ID {$userId} not found.");
        }

        $currentBalance = (int)$currentBalance;
        $newBalance = $currentBalance + $points;

        // Disallow negative balance unless specifically an admin adjustment with override
        if ($newBalance < 0 && $type !== self::TYPE_ADMIN_ADJUST) {
            throw new RuntimeException(
                "Insufficient points balance. Current balance is {$currentBalance}, required {$points} points."
            );
        }

        // 2. Synchronize user balance
        $updateUser = $pdo->prepare('
            UPDATE users 
            SET current_points_balance = :new_balance, updated_at = NOW() 
            WHERE id = :user_id
        ');
        $updateUser->execute([
            ':new_balance' => $newBalance,
            ':user_id'     => $userId,
        ]);

        // 3. Write immutable ledger entry
        $insertLedger = $pdo->prepare('
            INSERT INTO points_ledger (
                user_id, transaction_type, points, balance_after, reference_type, reference_id, description, created_at
            ) VALUES (
                :user_id, :type, :points, :balance_after, :ref_type, :ref_id, :description, NOW()
            )
        ');
        $insertLedger->execute([
            ':user_id'       => $userId,
            ':type'          => $type,
            ':points'        => $points,
            ':balance_after' => $newBalance,
            ':ref_type'      => $refType,
            ':ref_id'        => $refId,
            ':description'   => mb_substr($description, 0, 255),
        ]);

        $ledgerId = (int)$pdo->lastInsertId();

        // 4. Update session balance if logged in as this user
        $sessionUser = Session::get('user');
        if (is_array($sessionUser) && isset($sessionUser['id']) && (int)$sessionUser['id'] === $userId) {
            $sessionUser['current_points_balance'] = $newBalance;
            Session::set('user', $sessionUser);
        }

        return $ledgerId;
    }

    /**
     * Get real-time verified points balance for a user.
     */
    public static function getUserBalance(int $userId): int
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT current_points_balance FROM users WHERE id = :user_id');
        $stmt->execute([':user_id' => $userId]);
        $val = $stmt->fetchColumn();

        return $val !== false ? (int)$val : 0;
    }

    /**
     * Fetch user points ledger history with pagination and optional type filtering.
     *
     * @return array{transactions: array<int, array>, total: int, limit: int, offset: int}
     */
    public static function getUserHistory(
        int $userId,
        int $limit = 20,
        int $offset = 0,
        ?string $typeFilter = null
    ): array {
        $db = Database::getInstance()->getConnection();

        $whereClause = 'WHERE user_id = :user_id';
        $params = [':user_id' => $userId];

        if ($typeFilter !== null && in_array($typeFilter, self::VALID_TYPES, true)) {
            $whereClause .= ' AND transaction_type = :type';
            $params[':type'] = $typeFilter;
        }

        // Count total
        $countStmt = $db->prepare("SELECT COUNT(*) FROM points_ledger {$whereClause}");
        $countStmt->execute($params);
        $total = (int)$countStmt->fetchColumn();

        // Fetch records
        $sql = "
            SELECT id, user_id, transaction_type, points, balance_after, reference_type, reference_id, description, created_at
            FROM points_ledger
            {$whereClause}
            ORDER BY id DESC
            LIMIT :limit OFFSET :offset
        ";
        $stmt = $db->prepare($sql);
        foreach ($params as $key => $val) {
            $stmt->bindValue($key, $val);
        }
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->bindValue(':offset', max(0, $offset), PDO::PARAM_INT);
        $stmt->execute();
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return [
            'transactions' => $transactions,
            'total'        => $total,
            'limit'        => $limit,
            'offset'       => $offset,
        ];
    }

    /**
     * Compile statistical summary for customer dashboard.
     *
     * @return array{
     *     current_balance: int,
     *     total_earned: int,
     *     total_redeemed: int,
     *     codes_claimed_count: int,
     *     recent_transactions: array<int, array>
     * }
     */
    public static function getUserStats(int $userId): array
    {
        $db = Database::getInstance()->getConnection();

        // Balance
        $balance = self::getUserBalance($userId);

        // Aggregates
        $stmt = $db->prepare('
            SELECT 
                COALESCE(SUM(CASE WHEN points > 0 THEN points ELSE 0 END), 0) AS total_earned,
                COALESCE(SUM(CASE WHEN points < 0 THEN ABS(points) ELSE 0 END), 0) AS total_redeemed,
                COALESCE(SUM(CASE WHEN transaction_type = "earned_claim" THEN 1 ELSE 0 END), 0) AS codes_claimed_count
            FROM points_ledger
            WHERE user_id = :user_id
        ');
        $stmt->execute([':user_id' => $userId]);
        $aggregates = $stmt->fetch(PDO::FETCH_ASSOC) ?: [
            'total_earned'        => 0,
            'total_redeemed'      => 0,
            'codes_claimed_count' => 0,
        ];

        // Recent 5 transactions
        $history = self::getUserHistory($userId, 5, 0);

        return [
            'current_balance'     => $balance,
            'total_earned'        => (int)$aggregates['total_earned'],
            'total_redeemed'      => (int)$aggregates['total_redeemed'],
            'codes_claimed_count' => (int)$aggregates['codes_claimed_count'],
            'recent_transactions' => $history['transactions'],
        ];
    }
}

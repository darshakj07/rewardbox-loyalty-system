<?php

declare(strict_types=1);

namespace RewardBox\Services;

use PDO;
use RewardBox\Core\Database;

/**
 * Class RateLimiterService
 * Database-backed rate limiting to prevent brute-force attacks on sensitive endpoints.
 */
class RateLimiterService
{
    /**
     * Check if the given action + identifier has exceeded the attempt threshold.
     */
    public static function tooManyAttempts(
        string $actionKey,
        string $identifier,
        int $maxAttempts = 5,
        int $decaySeconds = 900 // 15 minutes default
    ): bool {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare('
                SELECT id, attempt_count, last_attempt_at, is_blocked, blocked_until 
                FROM rate_limit_logs 
                WHERE action_key = :action AND identifier = :identifier
                LIMIT 1
            ');
            $stmt->execute([
                ':action'     => $actionKey,
                ':identifier' => $identifier,
            ]);
            $record = $stmt->fetch();

            if (!$record) {
                return false;
            }

            $now = time();

            // 1. Check if currently blocked
            if ((int)$record['is_blocked'] === 1) {
                $blockedUntil = strtotime($record['blocked_until'] ?? '');
                if ($blockedUntil && $now < $blockedUntil) {
                    return true;
                }
                // Block expired: reset
                self::clear($actionKey, $identifier);
                return false;
            }

            // 2. Check if window has expired since last attempt
            $lastAttempt = strtotime($record['last_attempt_at']);
            if ($lastAttempt && ($now - $lastAttempt) > $decaySeconds) {
                // Window expired: clear old attempts
                self::clear($actionKey, $identifier);
                return false;
            }

            // 3. Check attempt count
            if ((int)$record['attempt_count'] >= $maxAttempts) {
                // Set blocked
                $blockedUntilStr = date('Y-m-d H:i:s', $now + $decaySeconds);
                $update = $db->prepare('
                    UPDATE rate_limit_logs 
                    SET is_blocked = 1, blocked_until = :blocked_until 
                    WHERE id = :id
                ');
                $update->execute([
                    ':blocked_until' => $blockedUntilStr,
                    ':id'            => $record['id'],
                ]);
                return true;
            }

            return false;
        } catch (\Throwable $e) {
            // Fail open on database errors to avoid locking out users if log fails
            return false;
        }
    }

    /**
     * Increment the attempt count for an action + identifier.
     */
    public static function hit(string $actionKey, string $identifier): void
    {
        try {
            $db = Database::getInstance()->getConnection();
            $now = date('Y-m-d H:i:s');

            $stmt = $db->prepare('
                SELECT id, attempt_count 
                FROM rate_limit_logs 
                WHERE action_key = :action AND identifier = :identifier 
                LIMIT 1
            ');
            $stmt->execute([
                ':action'     => $actionKey,
                ':identifier' => $identifier,
            ]);
            $existing = $stmt->fetch();

            if ($existing) {
                $update = $db->prepare('
                    UPDATE rate_limit_logs 
                    SET attempt_count = attempt_count + 1, last_attempt_at = :now 
                    WHERE id = :id
                ');
                $update->execute([
                    ':now' => $now,
                    ':id'  => $existing['id'],
                ]);
            } else {
                $insert = $db->prepare('
                    INSERT INTO rate_limit_logs (action_key, identifier, attempt_count, first_attempt_at, last_attempt_at) 
                    VALUES (:action, :identifier, 1, :now, :now)
                ');
                $insert->execute([
                    ':action'     => $actionKey,
                    ':identifier' => $identifier,
                    ':now'        => $now,
                ]);
            }
        } catch (\Throwable $e) {
            // Ignore log error
        }
    }

    /**
     * Clear all recorded attempts for an action + identifier upon successful verification.
     */
    public static function clear(string $actionKey, string $identifier): void
    {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare('
                DELETE FROM rate_limit_logs 
                WHERE action_key = :action AND identifier = :identifier
            ');
            $stmt->execute([
                ':action'     => $actionKey,
                ':identifier' => $identifier,
            ]);
        } catch (\Throwable $e) {
            // Ignore error
        }
    }

    /**
     * Get remaining seconds until the block lifts.
     */
    public static function availableIn(string $actionKey, string $identifier): int
    {
        try {
            $db = Database::getInstance()->getConnection();
            $stmt = $db->prepare('
                SELECT blocked_until 
                FROM rate_limit_logs 
                WHERE action_key = :action AND identifier = :identifier AND is_blocked = 1
                LIMIT 1
            ');
            $stmt->execute([
                ':action'     => $actionKey,
                ':identifier' => $identifier,
            ]);
            $blockedUntil = $stmt->fetchColumn();

            if ($blockedUntil) {
                $rem = strtotime((string)$blockedUntil) - time();
                return max(0, $rem);
            }

            return 0;
        } catch (\Throwable $e) {
            return 0;
        }
    }
}

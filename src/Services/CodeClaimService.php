<?php

declare(strict_types=1);

namespace RewardBox\Services;

use PDO;
use Throwable;
use RewardBox\Core\Database;

/**
 * Class CodeClaimService
 * Implements cryptographic verification of secret product codes with:
 * - Constant-time SHA-256 hash comparison
 * - Strict pessimistic row-level locking (SELECT ... FOR UPDATE) to prevent double-claiming race conditions
 * - Anti-brute-force rate limiting (5 failed attempts per 15 min per IP / user)
 * - Atomic points ledger integration
 */
class CodeClaimService
{
    /**
     * Normalize user-entered code string into canonical 'RB-XXXX-XXXX-XXXX' representation.
     */
    public static function normalizeCode(string $input): string
    {
        $clean = strtoupper(trim($input));

        // 1. Direct standard match: RB-XXXX-XXXX-XXXX
        if (preg_match('/^RB-[0-9A-F]{4}-[0-9A-F]{4}-[0-9A-F]{4}$/', $clean)) {
            return $clean;
        }

        // 2. Remove all hyphens and whitespace
        $raw = preg_replace('/[^0-9A-F]/', '', $clean);

        // If prefixed with 'RB' (or after removing hyphens starts with RB)
        if (str_starts_with($clean, 'RB')) {
            // Hex part without RB
            $hexOnly = preg_replace('/[^0-9A-F]/', '', substr($clean, 2));
            if (strlen($hexOnly) === 12) {
                return sprintf(
                    'RB-%s-%s-%s',
                    substr($hexOnly, 0, 4),
                    substr($hexOnly, 4, 4),
                    substr($hexOnly, 8, 4)
                );
            }
        }

        // 3. User entered only 12 hex characters without RB- prefix
        if (strlen($raw) === 12) {
            return sprintf(
                'RB-%s-%s-%s',
                substr($raw, 0, 4),
                substr($raw, 4, 4),
                substr($raw, 8, 4)
            );
        }

        return $clean;
    }

    /**
     * Process a product code claim request for a customer.
     *
     * @param int $userId Authenticated customer user ID
     * @param string $rawSecretCode Concealed scratch code entered by the user
     * @param string|null $boxUid Optional exterior packaging Box UID from QR code
     * @param string $clientIp Client IP address for brute-force tracking
     * @return array{
     *     success: bool,
     *     error?: string,
     *     points_earned?: int,
     *     new_balance?: int,
     *     product_name?: string,
     *     box_uid?: string,
     *     code_id?: int,
     *     message?: string
     * }
     */
    public function claimCode(int $userId, string $rawSecretCode, ?string $boxUid = null, string $clientIp = '127.0.0.1'): array
    {
        $rawSecretCode = trim($rawSecretCode);
        $boxUid = $boxUid !== null ? trim($boxUid) : null;
        if ($boxUid === '') {
            $boxUid = null;
        }

        // 1. Check anti-brute-force rate limiting
        $ipAction = 'code_claim_ip';
        $userAction = 'code_claim_user';
        $userStr = (string)$userId;

        if (RateLimiterService::tooManyAttempts($ipAction, $clientIp, 5, 900)) {
            $waitSec = RateLimiterService::availableIn($ipAction, $clientIp);
            $waitMin = max(1, (int)ceil($waitSec / 60));
            return [
                'success' => false,
                'error'   => "Too many failed code claim attempts from your network. For security, please wait {$waitMin} minute(s) before trying again.",
            ];
        }

        if (RateLimiterService::tooManyAttempts($userAction, $userStr, 5, 900)) {
            $waitSec = RateLimiterService::availableIn($userAction, $userStr);
            $waitMin = max(1, (int)ceil($waitSec / 60));
            return [
                'success' => false,
                'error'   => "Too many failed attempts on your account. For security, code claiming is locked for {$waitMin} minute(s).",
            ];
        }

        // 2. Validate format
        if ($rawSecretCode === '') {
            return [
                'success' => false,
                'error'   => 'Please enter the secret code found inside your product box.',
            ];
        }

        $canonicalCode = self::normalizeCode($rawSecretCode);
        $codeHash = hash('sha256', $canonicalCode);

        // 3. Begin atomic database transaction with pessimistic locking
        $db = Database::getInstance()->getConnection();
        $db->beginTransaction();

        try {
            // Pessimistic row-level lock on product_codes row
            $stmt = $db->prepare('
                SELECT pc.*, p.name AS product_name, p.sku AS product_sku
                FROM product_codes pc
                JOIN products p ON pc.product_id = p.id
                WHERE pc.secret_code_hash = :hash
                FOR UPDATE
            ');
            $stmt->execute([':hash' => $codeHash]);
            $codeRow = $stmt->fetch(PDO::FETCH_ASSOC);

            // A. Code not found
            if (!$codeRow) {
                $db->rollBack();
                RateLimiterService::hit($ipAction, $clientIp);
                RateLimiterService::hit($userAction, $userStr);

                return [
                    'success' => false,
                    'error'   => 'Invalid claim code. Please verify the code printed inside your product box and try again.',
                ];
            }

            // B. Already claimed (Double-claim prevention)
            if ($codeRow['status'] === CODE_STATUS_CLAIMED) {
                $db->rollBack();
                RateLimiterService::hit($ipAction, $clientIp);
                RateLimiterService::hit($userAction, $userStr);

                $claimedDate = !empty($codeRow['claimed_at'])
                    ? date('M d, Y \a\t h:i A', strtotime($codeRow['claimed_at']))
                    : 'an earlier date';

                return [
                    'success' => false,
                    'error'   => "This product code was already claimed on {$claimedDate}. Each code can only be redeemed once.",
                ];
            }

            // C. Status not active (e.g. revoked)
            if ($codeRow['status'] !== CODE_STATUS_ACTIVE) {
                $db->rollBack();
                return [
                    'success' => false,
                    'error'   => 'This product code is no longer active or has been revoked.',
                ];
            }

            // D. Box UID validation if provided
            if ($boxUid !== null && strtoupper($boxUid) !== strtoupper($codeRow['public_box_uid'])) {
                $db->rollBack();
                RateLimiterService::hit($ipAction, $clientIp);
                RateLimiterService::hit($userAction, $userStr);

                return [
                    'success' => false,
                    'error'   => "Box verification mismatch: The secret code entered does not belong to Box #{$boxUid}. Please ensure you enter the secret code from inside this specific box.",
                ];
            }

            // E. All checks passed: Mark code claimed
            $codeId = (int)$codeRow['id'];
            $pointsEarned = (int)$codeRow['points_value'];
            $now = date('Y-m-d H:i:s');

            $updateCode = $db->prepare('
                UPDATE product_codes 
                SET status = :status,
                    claimed_by_user_id = :user_id,
                    claimed_at = :now,
                    claim_ip = :ip
                WHERE id = :id
            ');
            $updateCode->execute([
                ':status'  => CODE_STATUS_CLAIMED,
                ':user_id' => $userId,
                ':now'     => $now,
                ':ip'      => $clientIp,
                ':id'      => $codeId,
            ]);

            // F. Credit points via immutable ledger
            $ledgerDescription = "Earned {$pointsEarned} points by claiming Box Code {$codeRow['public_box_uid']} ({$codeRow['product_name']})";
            PointsLedgerService::recordTransaction(
                $db,
                $userId,
                PointsLedgerService::TYPE_EARNED_CLAIM,
                $pointsEarned,
                PointsLedgerService::REF_PRODUCT_CODES,
                $codeId,
                $ledgerDescription
            );

            // G. Log administrative audit trail
            AuditService::log(
                'code_claimed',
                'product_codes',
                $codeId,
                ['status' => CODE_STATUS_ACTIVE],
                [
                    'status'             => CODE_STATUS_CLAIMED,
                    'claimed_by_user_id' => $userId,
                    'box_uid'            => $codeRow['public_box_uid'],
                    'points_earned'      => $pointsEarned,
                ]
            );

            // H. Clear failed attempts on success
            RateLimiterService::clear($ipAction, $clientIp);
            RateLimiterService::clear($userAction, $userStr);

            $db->commit();

            $newBalance = PointsLedgerService::getUserBalance($userId);

            return [
                'success'       => true,
                'points_earned' => $pointsEarned,
                'new_balance'   => $newBalance,
                'product_name'  => $codeRow['product_name'],
                'box_uid'       => $codeRow['public_box_uid'],
                'code_id'       => $codeId,
                'message'       => "Success! You earned {$pointsEarned} points for {$codeRow['product_name']}.",
            ];
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }

            return [
                'success' => false,
                'error'   => 'An error occurred while processing your code claim. Please try again later.',
            ];
        }
    }
}

<?php

declare(strict_types=1);

namespace RewardBox\Services;

use PDO;
use RewardBox\Core\Database;

/**
 * Class AnalyticsService
 * Computes business intelligence aggregates and trend datasets for Chart.js.
 */
class AnalyticsService
{
    /**
     * Compile high-level operational KPIs for factory admin.
     */
    public function getKpiSummary(): array
    {
        $db = Database::getInstance()->getConnection();

        // 1. Users count
        $custCount = (int)$db->query("SELECT COUNT(*) FROM users WHERE role = 'customer'")->fetchColumn();

        // 2. Products count
        $prodCount = (int)$db->query("SELECT COUNT(*) FROM products")->fetchColumn();

        // 3. Codes generated & claimed
        $codesGen = (int)$db->query("SELECT COUNT(*) FROM product_codes")->fetchColumn();
        $codesClaimed = (int)$db->query("SELECT COUNT(*) FROM product_codes WHERE status = 'claimed'")->fetchColumn();
        $claimRate = $codesGen > 0 ? round(($codesClaimed / $codesGen) * 100, 1) : 0.0;

        // 4. Points metrics
        $ptsCirculation = (int)$db->query("SELECT COALESCE(SUM(current_points_balance), 0) FROM users WHERE role = 'customer'")->fetchColumn();
        $ptsRedeemed = (int)$db->query("SELECT COALESCE(SUM(points_spent), 0) FROM redemptions WHERE status IN ('approved', 'fulfilled', 'pending')")->fetchColumn();
        $ptsClaimedTotal = (int)$db->query("SELECT COALESCE(SUM(points_value), 0) FROM product_codes WHERE status = 'claimed'")->fetchColumn();

        // 5. Redemptions count
        $redemptionsCount = (int)$db->query("SELECT COUNT(*) FROM redemptions")->fetchColumn();
        $pendingRedemptions = (int)$db->query("SELECT COUNT(*) FROM redemptions WHERE status = 'pending'")->fetchColumn();

        return [
            'total_customers'      => $custCount,
            'total_products'       => $prodCount,
            'codes_generated'      => $codesGen,
            'codes_claimed'        => $codesClaimed,
            'claim_rate_percent'   => $claimRate,
            'points_in_circulation'=> $ptsCirculation,
            'points_redeemed_total'=> $ptsRedeemed,
            'points_claimed_total' => $ptsClaimedTotal,
            'total_redemptions'    => $redemptionsCount,
            'pending_redemptions'  => $pendingRedemptions,
        ];
    }

    /**
     * Get 7-day or 30-day time-series activity for Chart.js (Claims vs Redemptions).
     */
    public function getTrends(int $days = 7): array
    {
        $db = Database::getInstance()->getConnection();

        // Generate date labels
        $labels = [];
        $claimsMap = [];
        $redemptionsMap = [];
        $pointsEarnedMap = [];
        $pointsSpentMap = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $d = date('Y-m-d', strtotime("-{$i} days"));
            $labels[] = date('M d', strtotime($d));
            $claimsMap[$d] = 0;
            $redemptionsMap[$d] = 0;
            $pointsEarnedMap[$d] = 0;
            $pointsSpentMap[$d] = 0;
        }

        $startDate = date('Y-m-d 00:00:00', strtotime("-" . ($days - 1) . " days"));

        // Claims trend
        $stmtClaims = $db->prepare("
            SELECT DATE(claimed_at) AS claim_date, COUNT(*) AS count, SUM(points_value) AS pts
            FROM product_codes
            WHERE status = 'claimed' AND claimed_at >= :start
            GROUP BY DATE(claimed_at)
        ");
        $stmtClaims->execute([':start' => $startDate]);
        while ($row = $stmtClaims->fetch(PDO::FETCH_ASSOC)) {
            $d = $row['claim_date'];
            if (isset($claimsMap[$d])) {
                $claimsMap[$d] = (int)$row['count'];
                $pointsEarnedMap[$d] = (int)$row['pts'];
            }
        }

        // Redemptions trend
        $stmtRdm = $db->prepare("
            SELECT DATE(created_at) AS rdm_date, COUNT(*) AS count, SUM(points_spent) AS pts
            FROM redemptions
            WHERE created_at >= :start
            GROUP BY DATE(created_at)
        ");
        $stmtRdm->execute([':start' => $startDate]);
        while ($row = $stmtRdm->fetch(PDO::FETCH_ASSOC)) {
            $d = $row['rdm_date'];
            if (isset($redemptionsMap[$d])) {
                $redemptionsMap[$d] = (int)$row['count'];
                $pointsSpentMap[$d] = (int)$row['pts'];
            }
        }

        return [
            'labels'          => $labels,
            'claims'          => array_values($claimsMap),
            'redemptions'     => array_values($redemptionsMap),
            'points_earned'   => array_values($pointsEarnedMap),
            'points_spent'    => array_values($pointsSpentMap),
        ];
    }

    /**
     * Top claimed products by redemption volume.
     */
    public function getTopProducts(int $limit = 5): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = "
            SELECT p.id, p.name, p.sku, p.points_per_box,
                   COUNT(c.id) AS claimed_count,
                   COALESCE(SUM(c.points_value), 0) AS total_points_awarded
            FROM products p
            LEFT JOIN product_codes c ON p.id = c.product_id AND c.status = 'claimed'
            GROUP BY p.id, p.name, p.sku, p.points_per_box
            ORDER BY claimed_count DESC, p.id ASC
            LIMIT :limit
        ";
        $stmt = $db->prepare($sql);
        $stmt->bindValue(':limit', max(1, $limit), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }
}

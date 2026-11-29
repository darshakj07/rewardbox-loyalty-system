<?php

declare(strict_types=1);

namespace RewardBox\Services;

use PDO;
use RewardBox\Core\Database;

/**
 * Class RewardService
 * Handles rewards catalog CRUD, stock level modifications, and customer store querying.
 */
class RewardService
{
    /**
     * Retrieve a reward by its primary ID.
     */
    public function getById(int $id): ?array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT * FROM rewards WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ?: null;
    }

    /**
     * Retrieve all rewards with optional filtering for admin console or catalog.
     *
     * @param array{is_active?: int, search?: string, sort?: string} $filters
     * @return array<int, array>
     */
    public function getAll(array $filters = [], int $limit = 100, int $offset = 0): array
    {
        $db = Database::getInstance()->getConnection();
        $where = [];
        $params = [];

        if (isset($filters['is_active'])) {
            $where[] = 'is_active = :is_active';
            $params[':is_active'] = (int)$filters['is_active'];
        }

        if (!empty($filters['search'])) {
            $where[] = '(name LIKE :search OR description LIKE :search)';
            $params[':search'] = '%' . trim((string)$filters['search']) . '%';
        }

        $whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

        // Sorting
        $orderBy = match ($filters['sort'] ?? '') {
            'points_desc' => 'points_required DESC, id DESC',
            'stock_desc'  => 'stock_quantity DESC, id DESC',
            'name_asc'    => 'name ASC',
            default       => 'points_required ASC, id DESC',
        };

        $sql = "
            SELECT * FROM rewards
            {$whereSql}
            ORDER BY {$orderBy}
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
     * Retrieve active rewards with customer affordability checks.
     *
     * @return array<int, array>
     */
    public function getCustomerCatalog(int $customerPointsBalance, ?string $search = null, ?int $maxPoints = null, string $sort = 'points_asc'): array
    {
        $filters = ['is_active' => 1];
        if (!empty($search)) {
            $filters['search'] = $search;
        }
        $filters['sort'] = $sort;

        $rewards = $this->getAll($filters, 100, 0);

        return array_map(function (array $reward) use ($customerPointsBalance, $maxPoints) {
            $ptsRequired = (int)$reward['points_required'];
            $stock = (int)$reward['stock_quantity'];

            $reward['can_afford'] = $customerPointsBalance >= $ptsRequired;
            $reward['in_stock']   = $stock > 0;
            $reward['points_needed'] = max(0, $ptsRequired - $customerPointsBalance);

            return $reward;
        }, array_filter($rewards, function (array $reward) use ($maxPoints) {
            if ($maxPoints !== null && $maxPoints > 0) {
                return (int)$reward['points_required'] <= $maxPoints;
            }
            return true;
        }));
    }

    /**
     * Validate reward input data.
     *
     * @return array{valid: bool, errors: array<string, string>}
     */
    public function validate(array $data): array
    {
        $errors = [];

        $name = trim((string)($data['name'] ?? ''));
        if ($name === '') {
            $errors['name'] = 'Reward item name is required.';
        } elseif (mb_strlen($name) > 150) {
            $errors['name'] = 'Reward name cannot exceed 150 characters.';
        }

        $points = filter_var($data['points_required'] ?? null, FILTER_VALIDATE_INT);
        if ($points === false || $points < 1) {
            $errors['points_required'] = 'Points required must be a positive integer (minimum 1 point).';
        }

        $stock = filter_var($data['stock_quantity'] ?? 0, FILTER_VALIDATE_INT);
        if ($stock === false || $stock < 0) {
            $errors['stock_quantity'] = 'Stock quantity must be zero or a positive integer.';
        }

        if (!empty($data['image_url']) && mb_strlen((string)$data['image_url']) > 255) {
            $errors['image_url'] = 'Image URL or path cannot exceed 255 characters.';
        }

        return [
            'valid'  => empty($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Create a new reward item in the catalog.
     */
    public function create(array $data, int $adminId): array
    {
        $val = $this->validate($data);
        if (!$val['valid']) {
            return ['success' => false, 'errors' => $val['errors']];
        }

        $db = Database::getInstance()->getConnection();
        $name = trim((string)$data['name']);
        $description = trim((string)($data['description'] ?? '')) ?: null;
        $pointsRequired = (int)$data['points_required'];
        $stockQuantity = (int)($data['stock_quantity'] ?? 0);
        $imageUrl = trim((string)($data['image_url'] ?? '')) ?: null;
        $isActive = !empty($data['is_active']) ? 1 : 0;
        $now = date('Y-m-d H:i:s');

        $stmt = $db->prepare('
            INSERT INTO rewards (name, description, points_required, stock_quantity, image_url, is_active, created_at, updated_at)
            VALUES (:name, :description, :points, :stock, :image_url, :is_active, :now, :now)
        ');
        $stmt->execute([
            ':name'        => $name,
            ':description' => $description,
            ':points'      => $pointsRequired,
            ':stock'       => $stockQuantity,
            ':image_url'   => $imageUrl,
            ':is_active'   => $isActive,
            ':now'         => $now,
        ]);

        $rewardId = (int)$db->lastInsertId();

        AuditService::log('reward_created', 'rewards', $rewardId, null, [
            'name'            => $name,
            'points_required' => $pointsRequired,
            'stock_quantity'  => $stockQuantity,
            'is_active'       => $isActive,
            'admin_id'        => $adminId,
        ]);

        return [
            'success' => true,
            'reward'  => $this->getById($rewardId),
            'errors'  => [],
        ];
    }

    /**
     * Update an existing reward item.
     */
    public function update(int $id, array $data, int $adminId): array
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return ['success' => false, 'errors' => ['general' => 'Reward item not found.']];
        }

        $val = $this->validate($data);
        if (!$val['valid']) {
            return ['success' => false, 'errors' => $val['errors']];
        }

        $db = Database::getInstance()->getConnection();
        $name = trim((string)$data['name']);
        $description = trim((string)($data['description'] ?? '')) ?: null;
        $pointsRequired = (int)$data['points_required'];
        $stockQuantity = (int)($data['stock_quantity'] ?? 0);
        $imageUrl = trim((string)($data['image_url'] ?? '')) ?: null;
        $isActive = isset($data['is_active']) ? (!empty($data['is_active']) ? 1 : 0) : (int)$existing['is_active'];
        $now = date('Y-m-d H:i:s');

        $stmt = $db->prepare('
            UPDATE rewards 
            SET name = :name,
                description = :description,
                points_required = :points,
                stock_quantity = :stock,
                image_url = :image_url,
                is_active = :is_active,
                updated_at = :now
            WHERE id = :id
        ');
        $stmt->execute([
            ':name'        => $name,
            ':description' => $description,
            ':points'      => $pointsRequired,
            ':stock'       => $stockQuantity,
            ':image_url'   => $imageUrl,
            ':is_active'   => $isActive,
            ':now'         => $now,
            ':id'          => $id,
        ]);

        AuditService::log('reward_updated', 'rewards', $id, [
            'name'            => $existing['name'],
            'points_required' => $existing['points_required'],
            'stock_quantity'  => $existing['stock_quantity'],
            'is_active'       => $existing['is_active'],
        ], [
            'name'            => $name,
            'points_required' => $pointsRequired,
            'stock_quantity'  => $stockQuantity,
            'is_active'       => $isActive,
            'admin_id'        => $adminId,
        ]);

        return [
            'success' => true,
            'reward'  => $this->getById($id),
            'errors'  => [],
        ];
    }

    /**
     * Toggle active/inactive status of a reward.
     */
    public function toggleStatus(int $id, int $adminId): array
    {
        $existing = $this->getById($id);
        if (!$existing) {
            return ['success' => false, 'error' => 'Reward item not found.'];
        }

        $newStatus = (int)$existing['is_active'] === 1 ? 0 : 1;
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('UPDATE rewards SET is_active = :status, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':status' => $newStatus, ':id' => $id]);

        AuditService::log('reward_status_toggled', 'rewards', $id, [
            'is_active' => $existing['is_active'],
        ], [
            'is_active' => $newStatus,
            'admin_id'  => $adminId,
        ]);

        return [
            'success'    => true,
            'new_status' => $newStatus,
            'message'    => 'Reward item ' . ($newStatus === 1 ? 'activated' : 'deactivated') . ' successfully.',
        ];
    }
}

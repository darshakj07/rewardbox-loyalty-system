<?php

declare(strict_types=1);

namespace RewardBox\Services;

use PDO;
use RewardBox\Core\Database;

/**
 * Class ProductService
 * Manages manufacturing product models, SKUs, and points-per-box allocations.
 */
class ProductService
{
    /**
     * Retrieve all products ordered by creation date descending.
     */
    public function getAll(): array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query('SELECT * FROM products ORDER BY id DESC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve only active products eligible for code batch generation.
     */
    public function getActive(): array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->query('SELECT * FROM products WHERE is_active = 1 ORDER BY name ASC');
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Find a single product by ID.
     */
    public function getById(int $id): ?array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('SELECT * FROM products WHERE id = :id LIMIT 1');
        $stmt->execute([':id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Create a new product.
     *
     * @param array $data [name, sku, description, points_per_box]
     * @return array ['success' => bool, 'product' => ?array, 'errors' => array]
     */
    public function create(array $data): array
    {
        $name        = trim((string)($data['name'] ?? ''));
        $sku         = strtoupper(trim((string)($data['sku'] ?? '')));
        $description = trim((string)($data['description'] ?? ''));
        $points      = filter_var($data['points_per_box'] ?? null, FILTER_VALIDATE_INT);

        $errors = $this->validateProductData($name, $sku, $points);

        if (!empty($errors)) {
            return ['success' => false, 'product' => null, 'errors' => $errors];
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('
            INSERT INTO products (name, sku, description, points_per_box, is_active, created_at, updated_at)
            VALUES (:name, :sku, :description, :points, 1, NOW(), NOW())
        ');
        $stmt->execute([
            ':name'        => $name,
            ':sku'         => $sku,
            ':description' => $description ?: null,
            ':points'      => $points,
        ]);

        $productId = (int)$db->lastInsertId();
        $product = $this->getById($productId);

        AuditService::log('product_created', 'products', $productId, null, [
            'name'           => $name,
            'sku'            => $sku,
            'points_per_box' => $points,
        ]);

        return ['success' => true, 'product' => $product, 'errors' => []];
    }

    /**
     * Update an existing product.
     */
    public function update(int $id, array $data): array
    {
        $oldProduct = $this->getById($id);
        if (!$oldProduct) {
            return ['success' => false, 'product' => null, 'errors' => ['general' => 'Product not found.']];
        }

        $name        = trim((string)($data['name'] ?? ''));
        $sku         = strtoupper(trim((string)($data['sku'] ?? '')));
        $description = trim((string)($data['description'] ?? ''));
        $points      = filter_var($data['points_per_box'] ?? null, FILTER_VALIDATE_INT);

        $errors = $this->validateProductData($name, $sku, $points, $id);

        if (!empty($errors)) {
            return ['success' => false, 'product' => null, 'errors' => $errors];
        }

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('
            UPDATE products 
            SET name = :name, sku = :sku, description = :description, points_per_box = :points, updated_at = NOW()
            WHERE id = :id
        ');
        $stmt->execute([
            ':name'        => $name,
            ':sku'         => $sku,
            ':description' => $description ?: null,
            ':points'      => $points,
            ':id'          => $id,
        ]);

        $updatedProduct = $this->getById($id);

        AuditService::log('product_updated', 'products', $id, $oldProduct, [
            'name'           => $name,
            'sku'            => $sku,
            'points_per_box' => $points,
        ]);

        return ['success' => true, 'product' => $updatedProduct, 'errors' => []];
    }

    /**
     * Toggle a product's active status.
     */
    public function toggleStatus(int $id): bool
    {
        $product = $this->getById($id);
        if (!$product) {
            return false;
        }

        $newStatus = (int)$product['is_active'] === 1 ? 0 : 1;

        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('UPDATE products SET is_active = :status, updated_at = NOW() WHERE id = :id');
        $stmt->execute([':status' => $newStatus, ':id' => $id]);

        AuditService::log('product_status_toggled', 'products', $id, ['is_active' => $product['is_active']], ['is_active' => $newStatus]);

        return true;
    }

    /**
     * Check if a SKU exists, optionally excluding a specific product ID.
     */
    public function skuExists(string $sku, ?int $excludeId = null): bool
    {
        $db = Database::getInstance()->getConnection();
        $sql = 'SELECT id FROM products WHERE sku = :sku';
        $params = [':sku' => strtoupper(trim($sku))];

        if ($excludeId !== null) {
            $sql .= ' AND id != :excludeId';
            $params[':excludeId'] = $excludeId;
        }

        $sql .= ' LIMIT 1';
        $stmt = $db->prepare($sql);
        $stmt->execute($params);

        return (bool)$stmt->fetchColumn();
    }

    /**
     * Common product input validation.
     */
    private function validateProductData(string $name, string $sku, mixed $points, ?int $currentId = null): array
    {
        $errors = [];

        if ($name === '' || mb_strlen($name) < 2) {
            $errors['name'] = 'Product name is required (at least 2 characters).';
        } elseif (mb_strlen($name) > 150) {
            $errors['name'] = 'Product name must not exceed 150 characters.';
        }

        if ($sku === '' || mb_strlen($sku) < 2) {
            $errors['sku'] = 'Product SKU is required (at least 2 characters).';
        } elseif (mb_strlen($sku) > 50) {
            $errors['sku'] = 'Product SKU must not exceed 50 characters.';
        } elseif (!preg_match('/^[A-Z0-9\-_]+$/i', $sku)) {
            $errors['sku'] = 'SKU may only contain letters, numbers, hyphens, and underscores.';
        } elseif ($this->skuExists($sku, $currentId)) {
            $errors['sku'] = 'This SKU is already assigned to another product.';
        }

        if ($points === false || $points < 1) {
            $errors['points_per_box'] = 'Points per box must be a whole positive integer (at least 1 point).';
        } elseif ($points > 100000) {
            $errors['points_per_box'] = 'Points per box cannot exceed 100,000.';
        }

        return $errors;
    }
}

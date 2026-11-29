<?php

declare(strict_types=1);

namespace RewardBox\Services;

use PDO;
use RewardBox\Core\Database;
use RuntimeException;

/**
 * Class CodeGeneratorService
 * Generates cryptographically secure box identifiers and concealed claim codes.
 * Stores only SHA-256 hashes in the database.
 */
class CodeGeneratorService
{
    /**
     * Generate a code batch for a product and persist hashes into product_codes.
     *
     * @param int $productId
     * @param int $quantity (1 to 500)
     * @param int $adminId
     * @param string|null $notes
     * @return array ['success' => bool, 'batch' => ?array, 'export_items' => array, 'errors' => array]
     */
    public function generateBatch(
        int $productId,
        int $quantity,
        int $adminId,
        ?string $notes = null
    ): array {
        // 1. Validate inputs
        if ($quantity < 1 || $quantity > 500) {
            return [
                'success'      => false,
                'batch'        => null,
                'export_items' => [],
                'errors'       => ['quantity' => 'Batch quantity must be between 1 and 500 codes.'],
            ];
        }

        $productService = new ProductService();
        $product = $productService->getById($productId);

        if (!$product || (int)$product['is_active'] !== 1) {
            return [
                'success'      => false,
                'batch'        => null,
                'export_items' => [],
                'errors'       => ['product_id' => 'Selected product is invalid or inactive.'],
            ];
        }

        $pointsPerBox = (int)$product['points_per_box'];
        $batchNumber = $this->generateUniqueBatchNumber();

        // 2. Prepare codes in memory using CSPRNG
        $exportItems = [];
        $rowsToInsert = [];
        $now = date('Y-m-d H:i:s');

        for ($i = 0; $i < $quantity; $i++) {
            // Public box identifier for exterior packaging & QR code
            $boxUid = 'BOX-' . strtoupper(bin2hex(random_bytes(8))); // 16 hex chars

            // Concealed scratch-off secret code for inner packaging
            // Format: RB-XXXX-XXXX-XXXX (e.g. RB-984F-21A7-67D2)
            $rawSecret = 'RB-' . strtoupper(bin2hex(random_bytes(2))) . '-'
                               . strtoupper(bin2hex(random_bytes(2))) . '-'
                               . strtoupper(bin2hex(random_bytes(2)));

            // Extract prefix (first 4 characters after RB-) for human reference
            $prefix = substr($rawSecret, 3, 4);

            // Hash the secret code with SHA-256 for database storage
            $hash = hash('sha256', $rawSecret);

            // Canonical public QR URL (contains public box UID, NEVER the secret code)
            $qrClaimUrl = QrCodeService::getClaimUrl($boxUid);

            // Export payload for manufacturing packaging
            $exportItems[] = [
                'box_uid'               => $boxUid,
                'qr_claim_url'          => $qrClaimUrl,
                'concealed_secret_code' => $rawSecret,
                'secret_code_prefix'    => $prefix,
                'points_value'          => $pointsPerBox,
                'product_sku'           => $product['sku'],
                'product_name'          => $product['name'],
            ];

            // Row for database insertion (only hash is stored!)
            $rowsToInsert[] = [
                'product_id'         => $productId,
                'public_box_uid'     => $boxUid,
                'secret_code_hash'   => $hash,
                'secret_code_prefix' => $prefix,
                'points_value'       => $pointsPerBox,
                'status'             => CODE_STATUS_ACTIVE,
                'created_at'         => $now,
            ];
        }

        // 3. Persist in database inside an atomic transaction
        $db = Database::getInstance()->getConnection();
        $db->beginTransaction();

        try {
            // Insert batch header
            $stmtBatch = $db->prepare('
                INSERT INTO code_batches (batch_number, product_id, quantity_generated, points_per_code, created_by_admin_id, notes, created_at)
                VALUES (:batch_number, :product_id, :quantity, :points, :admin_id, :notes, :created_at)
            ');
            $stmtBatch->execute([
                ':batch_number' => $batchNumber,
                ':product_id'   => $productId,
                ':quantity'     => $quantity,
                ':points'       => $pointsPerBox,
                ':admin_id'     => $adminId,
                ':notes'        => $notes ?: null,
                ':created_at'   => $now,
            ]);

            $batchId = (int)$db->lastInsertId();

            // Insert product codes in chunks of 50 for database efficiency
            $chunks = array_chunk($rowsToInsert, 50);
            foreach ($chunks as $chunk) {
                $values = [];
                $params = [];
                $idx = 0;

                foreach ($chunk as $row) {
                    $values[] = "(:b_id_{$idx}, :p_id_{$idx}, :box_{$idx}, :hash_{$idx}, :pfx_{$idx}, :pts_{$idx}, :st_{$idx}, :cat_{$idx})";
                    $params[":b_id_{$idx}"] = $batchId;
                    $params[":p_id_{$idx}"] = $row['product_id'];
                    $params[":box_{$idx}"]  = $row['public_box_uid'];
                    $params[":hash_{$idx}"] = $row['secret_code_hash'];
                    $params[":pfx_{$idx}"]  = $row['secret_code_prefix'];
                    $params[":pts_{$idx}"]  = $row['points_value'];
                    $params[":st_{$idx}"]   = $row['status'];
                    $params[":cat_{$idx}"]  = $row['created_at'];
                    $idx++;
                }

                $sql = 'INSERT INTO product_codes (batch_id, product_id, public_box_uid, secret_code_hash, secret_code_prefix, points_value, status, created_at) VALUES ' . implode(', ', $values);
                $stmtCodes = $db->prepare($sql);
                $stmtCodes->execute($params);
            }

            // Log administrative audit event
            AuditService::log('code_batch_generated', 'code_batches', $batchId, null, [
                'batch_number' => $batchNumber,
                'product_id'   => $productId,
                'quantity'     => $quantity,
                'points_each'  => $pointsPerBox,
            ]);

            $db->commit();

            $batch = $this->getBatchById($batchId);

            return [
                'success'      => true,
                'batch'        => $batch,
                'export_items' => $exportItems,
                'errors'       => [],
            ];
        } catch (\Throwable $e) {
            $db->rollBack();
            return [
                'success'      => false,
                'batch'        => null,
                'export_items' => [],
                'errors'       => ['database' => 'Code generation failed: ' . $e->getMessage()],
            ];
        }
    }

    /**
     * Retrieve all batches with joined product and admin details.
     */
    public function getAllBatches(): array
    {
        $db = Database::getInstance()->getConnection();
        $sql = '
            SELECT b.*, 
                   p.name AS product_name, 
                   p.sku AS product_sku, 
                   u.name AS creator_name,
                   (SELECT COUNT(*) FROM product_codes c WHERE c.batch_id = b.id AND c.status = "claimed") AS claimed_count
            FROM code_batches b
            JOIN products p ON b.product_id = p.id
            JOIN users u ON b.created_by_admin_id = u.id
            ORDER BY b.id DESC
        ';
        $stmt = $db->query($sql);
        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Retrieve single batch details by ID.
     */
    public function getBatchById(int $batchId): ?array
    {
        $db = Database::getInstance()->getConnection();
        $sql = '
            SELECT b.*, 
                   p.name AS product_name, 
                   p.sku AS product_sku, 
                   u.name AS creator_name,
                   (SELECT COUNT(*) FROM product_codes c WHERE c.batch_id = b.id AND c.status = "claimed") AS claimed_count
            FROM code_batches b
            JOIN products p ON b.product_id = p.id
            JOIN users u ON b.created_by_admin_id = u.id
            WHERE b.id = :id
            LIMIT 1
        ';
        $stmt = $db->prepare($sql);
        $stmt->execute([':id' => $batchId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row ?: null;
    }

    /**
     * Retrieve public codes for a batch (never reveals secret claim codes).
     */
    public function getBatchCodes(int $batchId, int $limit = 100, int $offset = 0): array
    {
        $db = Database::getInstance()->getConnection();
        $stmt = $db->prepare('
            SELECT id, batch_id, product_id, public_box_uid, secret_code_prefix, points_value, status, claimed_at, claim_ip, created_at
            FROM product_codes
            WHERE batch_id = :batch_id
            ORDER BY id ASC
            LIMIT :limit OFFSET :offset
        ');
        $stmt->bindValue(':batch_id', $batchId, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    /**
     * Generate an unpredictable, unique batch lot number.
     */
    private function generateUniqueBatchNumber(): string
    {
        return 'LOT-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
    }
}

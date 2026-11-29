<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Admin;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;
use RewardBox\Core\View;
use RewardBox\Services\CodeGeneratorService;
use RewardBox\Services\ProductService;
use RewardBox\Services\QrCodeService;

/**
 * Class BatchController (Admin)
 * Manages manufacturing code batches, cryptographic code generation, and QR packaging exports.
 */
class BatchController
{
    private CodeGeneratorService $codeService;
    private ProductService $productService;

    public function __construct()
    {
        $this->codeService = new CodeGeneratorService();
        $this->productService = new ProductService();
    }

    /**
     * List all generated code batches.
     */
    public function index(Request $request): Response
    {
        $batches = $this->codeService->getAllBatches();

        $html = View::render('admin/batches/index', [
            'title'     => 'Code Batches & Packaging – Admin Console',
            'activeNav' => 'batches',
            'batches'   => $batches,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Show form to generate a new code batch.
     */
    public function create(Request $request): Response
    {
        $products = $this->productService->getActive();

        $html = View::render('admin/batches/create', [
            'title'     => 'Generate Code Batch – Admin Console',
            'activeNav' => 'batches',
            'products'  => $products,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Process generation of a new code batch.
     */
    public function store(Request $request): Response
    {
        $productId = filter_var($request->post('product_id'), FILTER_VALIDATE_INT);
        $quantity  = filter_var($request->post('quantity'), FILTER_VALIDATE_INT);
        $notes     = trim((string)$request->post('notes', ''));

        $admin = auth();
        $adminId = $admin && isset($admin['id']) ? (int)$admin['id'] : 1;

        if (!$productId || !$quantity) {
            Session::flash('error', 'Please select a valid product and enter a generation quantity.');
            return Response::redirect(url('/admin/batches/create'));
        }

        $result = $this->codeService->generateBatch((int)$productId, (int)$quantity, $adminId, $notes);

        if (!$result['success']) {
            Session::flash('error', $result['errors']['quantity'] ?? $result['errors']['product_id'] ?? $result['errors']['database'] ?? 'Generation failed.');
            return Response::redirect(url('/admin/batches/create'));
        }

        $batch = $result['batch'];
        $batchId = (int)$batch['id'];

        // Store one-time export payload in session for immediate manufacturing download
        Session::set("batch_export_{$batchId}", $result['export_items']);

        Session::flash('success', "Batch {$batch['batch_number']} successfully generated with {$quantity} unique codes.");
        return Response::redirect(url("/admin/batches/export?id={$batchId}"));
    }

    /**
     * View batch details, statistics, and public code table.
     */
    public function view(Request $request): Response
    {
        $batchId = filter_var($request->get('id'), FILTER_VALIDATE_INT);
        $batch = $batchId ? $this->codeService->getBatchById((int)$batchId) : null;

        if (!$batch) {
            Session::flash('error', 'Batch not found.');
            return Response::redirect(url('/admin/batches'));
        }

        $codes = $this->codeService->getBatchCodes((int)$batchId, 250);

        $html = View::render('admin/batches/view', [
            'title'     => "Batch {$batch['batch_number']} – Details",
            'activeNav' => 'batches',
            'batch'     => $batch,
            'codes'     => $codes,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Manufacturing packaging export screen.
     */
    public function export(Request $request): Response
    {
        $batchId = filter_var($request->get('id'), FILTER_VALIDATE_INT);
        $batch = $batchId ? $this->codeService->getBatchById((int)$batchId) : null;

        if (!$batch) {
            Session::flash('error', 'Batch not found.');
            return Response::redirect(url('/admin/batches'));
        }

        $exportItems = Session::get("batch_export_{$batchId}");
        $hasSecretExport = !empty($exportItems);

        $html = View::render('admin/batches/export', [
            'title'           => "Packaging Export – {$batch['batch_number']}",
            'activeNav'       => 'batches',
            'batch'           => $batch,
            'hasSecretExport' => $hasSecretExport,
            'itemCount'       => $hasSecretExport ? count($exportItems) : (int)$batch['quantity_generated'],
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Download manufacturing packaging CSV.
     */
    public function downloadCsv(Request $request): Response
    {
        $batchId = filter_var($request->get('id'), FILTER_VALIDATE_INT);
        $batch = $batchId ? $this->codeService->getBatchById((int)$batchId) : null;

        if (!$batch) {
            return Response::html('Batch not found.', 404);
        }

        $exportItems = Session::get("batch_export_{$batchId}");
        $filename = "RewardBox-Packaging-{$batch['batch_number']}.csv";

        $output = fopen('php://temp', 'r+');

        if (!empty($exportItems)) {
            // Full manufacturing export containing plaintext codes for printing packaging
            fputcsv($output, [
                'Box UID (Exterior Packaging)',
                'Public QR Claim URL',
                'Concealed Secret Claim Code (Inside Packaging)',
                'Code Prefix Hint',
                'Product SKU',
                'Product Name',
                'Points Value',
            ]);

            foreach ($exportItems as $item) {
                fputcsv($output, [
                    $item['box_uid'],
                    $item['qr_claim_url'],
                    $item['concealed_secret_code'],
                    $item['secret_code_prefix'],
                    $item['product_sku'],
                    $item['product_name'],
                    $item['points_value'],
                ]);
            }
        } else {
            // Public QR export fallback (secret codes are never stored in plain text)
            fputcsv($output, [
                'Box UID (Exterior Packaging)',
                'Public QR Claim URL',
                'Code Prefix Hint',
                'Points Value',
                'Status',
            ]);

            $codes = $this->codeService->getBatchCodes((int)$batchId, 1000);
            foreach ($codes as $code) {
                fputcsv($output, [
                    $code['public_box_uid'],
                    QrCodeService::getClaimUrl($code['public_box_uid']),
                    $code['secret_code_prefix'],
                    $code['points_value'],
                    $code['status'],
                ]);
            }
        }

        rewind($output);
        $csvContent = stream_get_contents($output);
        fclose($output);

        $response = new Response($csvContent ?: '', 200, [
            'Content-Type'        => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma'              => 'no-cache',
            'Expires'             => '0',
        ]);

        return $response;
    }

    /**
     * Printable packaging insert preview with rendered QR codes.
     */
    public function printPackaging(Request $request): Response
    {
        $batchId = filter_var($request->get('id'), FILTER_VALIDATE_INT);
        $batch = $batchId ? $this->codeService->getBatchById((int)$batchId) : null;

        if (!$batch) {
            Session::flash('error', 'Batch not found.');
            return Response::redirect(url('/admin/batches'));
        }

        $exportItems = Session::get("batch_export_{$batchId}");

        if (empty($exportItems)) {
            // Build cards from database public codes if export expired
            $codes = $this->codeService->getBatchCodes((int)$batchId, 100);
            $exportItems = [];
            foreach ($codes as $c) {
                $exportItems[] = [
                    'box_uid'               => $c['public_box_uid'],
                    'qr_claim_url'          => QrCodeService::getClaimUrl($c['public_box_uid']),
                    'concealed_secret_code' => '[CONCEALED IN INNER SEAL]',
                    'secret_code_prefix'    => $c['secret_code_prefix'],
                    'points_value'          => $c['points_value'],
                    'product_sku'           => $batch['product_sku'],
                    'product_name'          => $batch['product_name'],
                ];
            }
        }

        $html = View::render('admin/batches/print_packaging', [
            'title' => "Print Packaging Cards – {$batch['batch_number']}",
            'batch' => $batch,
            'items' => $exportItems,
        ], null); // Raw printable view without layout

        return Response::html($html);
    }
}

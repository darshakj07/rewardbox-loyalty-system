<?php

declare(strict_types=1);

namespace RewardBox\Controllers\Admin;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;
use RewardBox\Core\View;
use RewardBox\Services\ProductService;

/**
 * Class ProductController (Admin)
 * Manages product listings, creation, updates, and activation statuses.
 */
class ProductController
{
    private ProductService $productService;

    public function __construct()
    {
        $this->productService = new ProductService();
    }

    /**
     * Display all products.
     */
    public function index(Request $request): Response
    {
        $products = $this->productService->getAll();

        $html = View::render('admin/products/index', [
            'title'     => 'Products & SKUs – Admin Console',
            'activeNav' => 'products',
            'products'  => $products,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Display the product creation form.
     */
    public function create(Request $request): Response
    {
        $html = View::render('admin/products/form', [
            'title'     => 'Add New Product – Admin Console',
            'activeNav' => 'products',
            'product'   => null,
            'isEdit'    => false,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Process new product submission.
     */
    public function store(Request $request): Response
    {
        $result = $this->productService->create($request->all());

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
            Session::flash('old_inputs', $request->all());
            return Response::redirect(url('/admin/products/create'));
        }

        Session::flash('success', "Product '{$result['product']['name']}' created successfully.");
        return Response::redirect(url('/admin/products'));
    }

    /**
     * Display the product edit form.
     */
    public function edit(Request $request): Response
    {
        $id = filter_var($request->get('id'), FILTER_VALIDATE_INT);
        $product = $id ? $this->productService->getById((int)$id) : null;

        if (!$product) {
            Session::flash('error', 'Product not found.');
            return Response::redirect(url('/admin/products'));
        }

        $html = View::render('admin/products/form', [
            'title'     => "Edit Product – {$product['name']}",
            'activeNav' => 'products',
            'product'   => $product,
            'isEdit'    => true,
        ], 'admin');

        return Response::html($html);
    }

    /**
     * Process product update submission.
     */
    public function update(Request $request): Response
    {
        $id = filter_var($request->post('id'), FILTER_VALIDATE_INT);
        if (!$id) {
            Session::flash('error', 'Invalid product ID.');
            return Response::redirect(url('/admin/products'));
        }

        $result = $this->productService->update((int)$id, $request->all());

        if (!$result['success']) {
            Session::flash('errors', $result['errors']);
            Session::flash('old_inputs', $request->all());
            return Response::redirect(url("/admin/products/edit?id={$id}"));
        }

        Session::flash('success', "Product '{$result['product']['name']}' updated successfully.");
        return Response::redirect(url('/admin/products'));
    }

    /**
     * Toggle active/inactive status of a product.
     */
    public function toggleStatus(Request $request): Response
    {
        $id = filter_var($request->post('id'), FILTER_VALIDATE_INT);
        if ($id && $this->productService->toggleStatus((int)$id)) {
            Session::flash('success', 'Product availability status updated.');
        } else {
            Session::flash('error', 'Unable to toggle product status.');
        }

        return Response::redirect(url('/admin/products'));
    }
}

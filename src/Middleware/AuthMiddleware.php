<?php

declare(strict_types=1);

namespace RewardBox\Middleware;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;

/**
 * Class AuthMiddleware
 * Enforces authentication and role-based access control (RBAC).
 */
class AuthMiddleware
{
    private ?string $requiredRole;

    public function __construct(?string $requiredRole = null)
    {
        $this->requiredRole = $requiredRole;
    }

    /**
     * Factory: Require any authenticated user.
     */
    public static function authenticated(): self
    {
        return new self(null);
    }

    /**
     * Factory: Require administrator role.
     */
    public static function admin(): self
    {
        return new self(ROLE_ADMIN);
    }

    /**
     * Factory: Require customer role.
     */
    public static function customer(): self
    {
        return new self(ROLE_CUSTOMER);
    }

    /**
     * Process request and enforce role constraints.
     */
    public function handle(Request $request): ?Response
    {
        $user = Session::get('user');

        // 1. Check if authenticated
        if (!$user || !is_array($user)) {
            Session::flash('error', 'Please log in to access this page.');
            Session::set('intended_url', $request->getUri());

            $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
            if (str_contains($accept, 'application/json')) {
                return Response::json(['success' => false, 'error' => 'Unauthenticated.'], 401);
            }

            return Response::redirect(url('/login'));
        }

        // 2. Check if account is suspended
        if (($user['status'] ?? '') === USER_STATUS_SUSPENDED) {
            Session::destroy();
            Session::flash('error', 'Your account has been suspended. Please contact administrator.');
            return Response::redirect(url('/login'));
        }

        // 3. Check role requirement
        if ($this->requiredRole !== null && ($user['role'] ?? '') !== $this->requiredRole) {
            $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
            if (str_contains($accept, 'application/json')) {
                return Response::json(['success' => false, 'error' => 'Access denied: Unauthorized role.'], 403);
            }

            // Customer trying to access admin
            if ($this->requiredRole === ROLE_ADMIN) {
                Session::flash('error', 'Access denied: Administrator privileges required.');
                return Response::redirect(url('/customer/dashboard'));
            }

            // Admin trying to access customer
            if ($this->requiredRole === ROLE_CUSTOMER) {
                return Response::redirect(url('/admin/dashboard'));
            }

            return Response::html(
                '<!DOCTYPE html><html><head><title>403 - Forbidden</title>' .
                '<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">' .
                '</head><body class="bg-light d-flex align-items-center min-vh-100"><div class="container text-center py-5">' .
                '<h1 class="display-1 text-danger fw-bold">403</h1>' .
                '<h3 class="mb-3">Access Denied</h3>' .
                '<p class="text-muted">You do not have permission to view this resource.</p>' .
                '<a href="' . url('/') . '" class="btn btn-primary mt-2">Return Home</a>' .
                '</div></body></html>',
                403
            );
        }

        return null;
    }

    public function __invoke(Request $request): ?Response
    {
        return $this->handle($request);
    }
}

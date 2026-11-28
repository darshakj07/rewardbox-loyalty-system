<?php

declare(strict_types=1);

namespace RewardBox\Middleware;

use RewardBox\Core\Csrf;
use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;

/**
 * Class CsrfMiddleware
 * Enforces CSRF token verification on state-changing HTTP requests.
 */
class CsrfMiddleware
{
    /**
     * Handle incoming request and verify CSRF token for POST requests.
     */
    public function handle(Request $request): ?Response
    {
        if ($request->isPost()) {
            $token = $request->post('csrf_token') ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;

            if (!Csrf::validate($token)) {
                Session::flash('error', 'Security check failed (CSRF token mismatch or session expired). Please try again.');

                $accept = $_SERVER['HTTP_ACCEPT'] ?? '';
                if (str_contains($accept, 'application/json')) {
                    return Response::json([
                        'success' => false,
                        'error'   => 'CSRF token mismatch or expired.',
                    ], 419);
                }

                // Redirect back to referring page or home
                $referer = $_SERVER['HTTP_REFERER'] ?? url('/login');
                return Response::redirect($referer);
            }
        }

        return null;
    }

    public function __invoke(Request $request): ?Response
    {
        return $this->handle($request);
    }
}

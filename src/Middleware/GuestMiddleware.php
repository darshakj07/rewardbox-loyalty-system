<?php

declare(strict_types=1);

namespace RewardBox\Middleware;

use RewardBox\Core\Request;
use RewardBox\Core\Response;
use RewardBox\Core\Session;

/**
 * Class GuestMiddleware
 * Redirects already authenticated users away from guest-only pages (login/register).
 */
class GuestMiddleware
{
    public function handle(Request $request): ?Response
    {
        $user = Session::get('user');

        if ($user && is_array($user)) {
            if (($user['role'] ?? '') === ROLE_ADMIN) {
                return Response::redirect(url('/admin/dashboard'));
            }
            return Response::redirect(url('/customer/dashboard'));
        }

        return null;
    }

    public function __invoke(Request $request): ?Response
    {
        return $this->handle($request);
    }
}

<?php

declare(strict_types=1);

use RewardBox\Core\Config;
use RewardBox\Core\Csrf;
use RewardBox\Core\Session;

/**
 * Global Helper Functions for RewardBox
 */

if (!function_exists('e')) {
    /**
     * Escape HTML output to prevent Cross-Site Scripting (XSS).
     */
    function e(mixed $value): string
    {
        return htmlspecialchars((string)($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}

if (!function_exists('url')) {
    /**
     * Generate an absolute URL for application paths.
     */
    function url(string $path = ''): string
    {
        $appUrl = rtrim((string)Config::get('app.url', 'http://localhost/rewardbox-loyalty-system/public'), '/');
        $cleanPath = ltrim($path, '/');
        return $cleanPath === '' ? $appUrl : "{$appUrl}/{$cleanPath}";
    }
}

if (!function_exists('csrf_token')) {
    /**
     * Get the current session's CSRF token.
     */
    function csrf_token(): string
    {
        return Csrf::getToken();
    }
}

if (!function_exists('csrf_field')) {
    /**
     * Output an HTML hidden input containing the CSRF token.
     */
    function csrf_field(): string
    {
        return Csrf::field();
    }
}

if (!function_exists('auth')) {
    /**
     * Get the currently authenticated user array or a specific attribute.
     */
    function auth(?string $key = null): mixed
    {
        $user = Session::get('user');
        if (!is_array($user)) {
            return null;
        }

        if ($key !== null) {
            return $user[$key] ?? null;
        }

        return $user;
    }
}

if (!function_exists('old')) {
    /**
     * Retrieve old submitted form input from previous request.
     */
    function old(string $key, mixed $default = ''): mixed
    {
        $old = Session::getFlash('old_inputs');
        return $old[$key] ?? $default;
    }
}

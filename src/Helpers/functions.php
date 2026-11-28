<?php

declare(strict_types=1);

use RewardBox\Core\Config;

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

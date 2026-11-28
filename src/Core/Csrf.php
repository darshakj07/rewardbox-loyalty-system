<?php

declare(strict_types=1);

namespace RewardBox\Core;

/**
 * Class Csrf
 * Manages Cross-Site Request Forgery (CSRF) tokens using timing-safe comparisons.
 */
class Csrf
{
    private const SESSION_KEY = '_csrf_token';

    /**
     * Generate or retrieve the current session's CSRF token.
     */
    public static function getToken(): string
    {
        Session::start();
        $token = Session::get(self::SESSION_KEY);

        if (!$token || !is_string($token)) {
            $token = bin2hex(random_bytes(32));
            Session::set(self::SESSION_KEY, $token);
        }

        return $token;
    }

    /**
     * Validate an incoming CSRF token against the stored session token.
     */
    public static function validate(?string $token): bool
    {
        Session::start();
        $stored = Session::get(self::SESSION_KEY);

        if (!$stored || !is_string($stored) || !$token || !is_string($token)) {
            return false;
        }

        return hash_equals($stored, $token);
    }

    /**
     * Generate an HTML hidden input containing the CSRF token.
     */
    public static function field(): string
    {
        $token = self::getToken();
        return '<input type="hidden" name="csrf_token" value="' . e($token) . '">';
    }
}

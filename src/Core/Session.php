<?php

declare(strict_types=1);

namespace RewardBox\Core;

/**
 * Class Session
 * Manages secure PHP sessions and flash messages.
 */
class Session
{
    private static bool $started = false;

    /**
     * Start a hardened PHP session if not already started.
     */
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            self::$started = true;
            return;
        }

        if (self::$started) {
            return;
        }

        $lifetime = (int)Config::get('app.session.lifetime', 1800);
        $cookieName = (string)Config::get('app.session.cookie_name', 'rewardbox_session');

        // Only configure cookies if headers have not already been sent
        if (!headers_sent()) {
            session_set_cookie_params([
                'lifetime' => $lifetime,
                'path'     => '/',
                'domain'   => '',
                'secure'   => isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on',
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_name($cookieName);
        }

        // Suppress session_start warnings if temp directory has permission limits (e.g. testing)
        @session_start();
        self::$started = (session_status() === PHP_SESSION_ACTIVE);
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        self::start();
        return $_SESSION[$key] ?? $default;
    }

    public static function has(string $key): bool
    {
        self::start();
        return array_key_exists($key, $_SESSION ?? []);
    }

    public static function remove(string $key): void
    {
        self::start();
        unset($_SESSION[$key]);
    }

    /**
     * Set a one-time flash message.
     */
    public static function flash(string $key, mixed $message): void
    {
        self::start();
        $_SESSION['_flash'][$key] = $message;
    }

    /**
     * Retrieve and clear a one-time flash message.
     */
    public static function getFlash(string $key, mixed $default = null): mixed
    {
        self::start();
        if (isset($_SESSION['_flash'][$key])) {
            $msg = $_SESSION['_flash'][$key];
            unset($_SESSION['_flash'][$key]);
            return $msg;
        }
        return $default;
    }

    /**
     * Regenerate the session ID to prevent session fixation attacks.
     */
    public static function regenerate(): void
    {
        self::start();
        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }
    }

    /**
     * Destroy the current session completely.
     */
    public static function destroy(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            if (ini_get("session.use_cookies") && !headers_sent()) {
                $params = session_get_cookie_params();
                setcookie(
                    session_name(),
                    '',
                    time() - 42000,
                    $params["path"],
                    $params["domain"],
                    $params["secure"],
                    $params["httponly"]
                );
            }
            @session_destroy();
            self::$started = false;
        }
    }
}

<?php

declare(strict_types=1);

namespace RewardBox\Core;

/**
 * Class Config
 * Simple configuration reader supporting dot notation (e.g. 'app.name', 'database.host').
 */
class Config
{
    private static array $configs = [];

    /**
     * Get a configuration value using dot notation.
     * Example: Config::get('app.name', 'RewardBox')
     *
     * @param string $key Dot-notated key (e.g. 'database.host')
     * @param mixed $default Fallback value if key is not found
     * @return mixed
     */
    public static function get(string $key, mixed $default = null): mixed
    {
        $segments = explode('.', $key);
        $file = array_shift($segments);

        if (!isset(self::$configs[$file])) {
            $filePath = __DIR__ . '/../../config/' . $file . '.php';
            if (file_exists($filePath)) {
                self::$configs[$file] = require $filePath;
            } else {
                return $default;
            }
        }

        $current = self::$configs[$file];
        foreach ($segments as $segment) {
            if (is_array($current) && array_key_exists($segment, $current)) {
                $current = $current[$segment];
            } else {
                return $default;
            }
        }

        return $current;
    }
}

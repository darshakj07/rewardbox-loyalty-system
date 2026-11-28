<?php

declare(strict_types=1);

/**
 * RewardBox Application Bootstrap
 * Registers lightweight autoloader and initializes environment.
 */

// 1. PSR-4 Autoloader for namespace "RewardBox\"
spl_autoload_register(function (string $class): void {
    $prefix = 'RewardBox\\';
    $baseDir = __DIR__ . '/';

    $len = strlen($prefix);
    if (strncmp($prefix, $class, $len) !== 0) {
        return;
    }

    $relativeClass = substr($class, $len);
    $file = $baseDir . str_replace('\\', '/', $relativeClass) . '.php';

    if (file_exists($file)) {
        require_once $file;
    }
});

// 2. Load global constants
require_once __DIR__ . '/../config/constants.php';

// 3. Load global helper functions
require_once __DIR__ . '/Helpers/functions.php';

// 4. Load environment variables from root .env
$envFile = dirname(__DIR__) . '/.env';
RewardBox\Core\Env::load($envFile);

// 5. Initialize secure session (if not running in CLI)
if (php_sapi_name() !== 'cli') {
    RewardBox\Core\Session::start();
}

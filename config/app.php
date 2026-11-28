<?php

declare(strict_types=1);

use RewardBox\Core\Env;

return [
    'name' => Env::get('APP_NAME', 'RewardBox'),
    'env' => Env::get('APP_ENV', 'development'),
    'debug' => (bool)Env::get('APP_DEBUG', true),
    'url' => rtrim(Env::get('APP_URL', 'http://localhost/rewardbox-loyalty-system/public'), '/'),
    'timezone' => 'UTC',
    'session' => [
        'lifetime' => (int)Env::get('SESSION_LIFETIME', 1800), // 30 minutes
        'cookie_name' => 'rewardbox_session',
    ],
];

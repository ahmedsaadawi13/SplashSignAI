// FILE: /config/app.php
<?php

return [
    'name' => 'SplashSignAI',
    'version' => '1.0.0',
    'env' => getenv('APP_ENV') ?: 'production',
    'debug' => getenv('APP_DEBUG') === 'true',
    'url' => getenv('APP_URL') ?: 'http://localhost',
    'timezone' => 'UTC',

    'session' => [
        'lifetime' => 7200, // 2 hours
        'cookie_name' => 'splashsignai_session',
        'cookie_httponly' => true,
        'cookie_secure' => false, // Set to true in production with HTTPS
    ],
];

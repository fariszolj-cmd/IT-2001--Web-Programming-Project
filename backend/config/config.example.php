<?php

// Copy this file to config.local.php (ignored by git) and fill in real values.
return [
    'host' => '127.0.0.1',
    'port' => 3306,
    'database' => 'fariscommerce',
    'username' => 'your_mysql_username',
    'password' => 'your_mysql_password',
    'charset' => 'utf8mb4',

    // JWT signing secret: at least 32 random characters, e.g. generate with
    //   php -r "echo bin2hex(random_bytes(32));"
    'jwt_secret' => 'replace-with-a-long-random-secret-of-64-hex-characters',
    'jwt_ttl_seconds' => 86400, // token lifetime: 24 hours

    // Frontend origins allowed to call the API from the browser (CORS).
    'cors_allowed_origins' => ['http://127.0.0.1:5500', 'http://localhost:5500'],

    // Folder for info.log and error.log.
    'log_dir' => __DIR__ . '/../logs',
    'timezone' => 'Europe/Sarajevo',

    'external_api' => [
        'timeout_seconds' => 5,
        'dummyjson_base_url' => 'https://dummyjson.com',
        'olx_base_url' => 'https://api.olx.ba',
        'olx_api_token' => '',
    ],
];

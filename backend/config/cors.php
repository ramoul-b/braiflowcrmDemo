<?php

return [
    'paths' => [
        'api/*',
        'login',
        'logout',
        'sanctum/csrf-cookie',
    ],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE', 'OPTIONS'],

    'allowed_origins' => (function () {
        $defaultOrigins = [
            'http://localhost:3000',
            'http://127.0.0.1:3000',
            'https://braiflow.ramoul.me',
        ];
 
        $configuredOrigins = array_filter(array_map(
            static function (string $origin): string {
                return rtrim(trim($origin), '/');
            },
            explode(',', (string) env('FRONTEND_URLS', ''))
        ));

        $origins = array_merge($defaultOrigins, $configuredOrigins);

        return array_values(array_unique($origins));
    })(),

    'allowed_origins_patterns' => [],

    'allowed_headers' => [
        'Authorization',
        'Content-Type',
        'Accept',
        'Origin',
        'X-Requested-With',
        'X-XSRF-TOKEN',
        'X-CSRF-TOKEN',
    ],

    'exposed_headers' => [],

    'max_age' => 0,

    'supports_credentials' => true,
];

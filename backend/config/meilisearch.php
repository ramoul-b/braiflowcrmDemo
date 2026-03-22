<?php

return [
    'enabled' => env('MEILI_ENABLED', false),
    'host' => env('MEILI_HOST', 'http://127.0.0.1:7700'),
    'key' => env('MEILI_KEY', ''),
    'timeout' => env('MEILI_TIMEOUT', 2.0),
];


<?php

return [
    'public_token_ttl' => (int) env('INVOICES_PUBLIC_TOKEN_TTL', 7 * 24 * 60 * 60),
    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
    ],
];


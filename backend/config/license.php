<?php

return [
    // Require an active license to use the API (enforced via middleware 'license').
    'required' => env('LICENSE_REQUIRED', false),

    // Algorithm and secret for local JWT verification (simple on‑prem default).
    'algo' => env('LICENSE_ALGO', 'HS256'),
    'secret' => env('LICENSE_SECRET', ''),

    // Seconds of clock skew tolerance for exp/nbf checks
    'leeway' => (int) env('LICENSE_LEEWAY', 60),

    // Storage path for the activated token (JSON with { token, payload }).
    'store_path' => storage_path('app/license.json'),
];

<?php

return [
    // Optional IP allowlists; when non-empty, requests from other IPs are rejected (403)
    'stripe_allowlist' => array_filter(array_map('trim', explode(',', env('WEBHOOK_STRIPE_ALLOWLIST', '')))),
    'sdi_allowlist' => array_filter(array_map('trim', explode(',', env('WEBHOOK_SDI_ALLOWLIST', '')))),

    // Replay protection TTL (seconds). Identifiers within this window are considered duplicates
    'replay_ttl_seconds' => env('WEBHOOK_REPLAY_TTL', 600),
];


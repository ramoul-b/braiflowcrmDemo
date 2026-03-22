<?php

return [
    'facturx' => [
        // Enable TCPDF PDF/A-3 style output (best-effort) when available.
        // Requires package tecnickcom/tcpdf to be installed.
        'pdfa_enabled' => env('FR_FACTURX_PDFA', false),
    ],
];


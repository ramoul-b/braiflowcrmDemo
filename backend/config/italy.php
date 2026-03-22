<?php

return [
    'fpa' => [
        // Enable XML validation against XSD if the file is available
        'validate' => (bool) env('IT_FPA_VALIDATE', false),
        // Path to FatturaPA XSD (drop the official XSD here if you enable validation)
        'xsd_path' => env('IT_FPA_XSD', base_path('resources/xsd/fatturapa_v12.xsd')),
        // Codifiche ufficiales (valeurs de base; peut être étendu)
        'regimi' => [
            'RF01','RF02','RF03','RF04','RF05','RF06','RF07','RF08','RF09','RF10','RF11','RF12','RF13','RF14','RF15','RF16','RF17','RF18','RF19',
        ],
        'tipo_documento' => [
            'TD01','TD02','TD03','TD04','TD05','TD06','TD16','TD17','TD18','TD19','TD20','TD21','TD22','TD23','TD24','TD25','TD26','TD27','TD28',
        ],
        'condizioni_pagamento' => ['TP01','TP02','TP03'],
        'natura' => ['N1','N2','N2.1','N2.2','N3','N3.1','N3.2','N3.3','N3.4','N3.5','N3.6','N4','N5','N6','N6.1','N6.2','N6.3','N6.4','N6.5','N6.6','N6.7','N7'],
        // Defaults for specific scenarios
        'natura_reverse_default' => env('IT_FPA_NATURA_REVERSE_DEFAULT', 'N6.1'),
        'natura_zero_default' => env('IT_FPA_NATURA_ZERO_DEFAULT', 'N1'),
        // Defaults
        'tipo_documento_default' => env('IT_FPA_TD_DEFAULT', 'TD01'),
    ],
    'sdi' => [
        // Optional HMAC secret for webhook verification (recommended in production)
        'webhook_secret' => env('IT_SDI_WEBHOOK_SECRET', ''),
        // Header name for HMAC signatures
        'signature_header' => env('IT_SDI_SIGNATURE_HEADER', 'X-SDI-Signature'),
        'retry' => [
            'max_attempts' => (int) env('IT_SDI_RETRY_MAX', 5),
            'base_interval_minutes' => (int) env('IT_SDI_RETRY_BASE', 15),
        ],
    ],
    // Issuer (CedentePrestatore) — temporary config until issuer model is wired
    'issuer' => [
        'denominazione' => env('IT_ISSUER_NAME', 'Your Company S.p.A.'),
        'vat_number' => env('IT_ISSUER_VAT', '00000000000'),
        'tax_code' => env('IT_ISSUER_CF', ''),
        'regime' => env('IT_ISSUER_REGIME', 'RF01'),
        'sede' => [
            'indirizzo' => env('IT_ISSUER_ADDR', ''),
            'cap' => env('IT_ISSUER_CAP', ''),
            'comune' => env('IT_ISSUER_COMUNE', ''),
            'provincia' => env('IT_ISSUER_PROV', ''),
            'nazione' => env('IT_ISSUER_NAZIONE', 'IT'),
        ],
        'stabile_organizzazione' => [
            'enabled' => (bool) env('IT_ISSUER_STAB_ENABLED', false),
            'indirizzo' => env('IT_ISSUER_STAB_ADDR', ''),
            'cap' => env('IT_ISSUER_STAB_CAP', ''),
            'comune' => env('IT_ISSUER_STAB_COMUNE', ''),
            'provincia' => env('IT_ISSUER_STAB_PROV', ''),
            'nazione' => env('IT_ISSUER_STAB_NAZIONE', 'IT'),
        ],
    ],
];

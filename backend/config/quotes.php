<?php

return [
    'number_prefix' => env('QUOTE_NUMBER_PREFIX', 'Q'),
    'mark_deal_won_on_accept' => env('QUOTE_MARK_DEAL_WON_ON_ACCEPT', false),
    // Discount approval threshold: total discount amount above this value requires approval
    'discount_approval_threshold' => env('QUOTE_DISCOUNT_APPROVAL_THRESHOLD', 0),
    // Public link tokens TTL in seconds (default 7 days)
    'public_token_ttl' => env('QUOTE_PUBLIC_TOKEN_TTL', 7 * 24 * 60 * 60),

    // Default PDF styling for quotes (baseline)
    'pdf_defaults' => [
        'theme' => 'classic',
        'branding' => [
            'logo_enabled' => true,
            'logo_position' => 'left', // left | center | right
            'logo_size' => 'medium',   // small | medium | large
        ],
        'colors' => [
            // Fallback on neutral grayscale if account does not define colors
            'primary' => '#111827',          // titres, accents
            'secondary' => '#4B5563',        // textes secondaires
            'table_header_bg' => '#F3F4F6',  // fond entête tableau
            'table_border' => '#E5E7EB',     // bordures de tableaux
        ],
        'typography' => [
            'font_family' => 'system', // system | sans | serif
            'title_size' => 18,
            'body_size' => 12,
            'totals_size' => 13,
        ],
        'header' => [
            'title_align' => 'left',        // left | center
            'title_style' => 'classic',     // classic | modern
            'show_meta_box' => true,        // bloc numéro / date / statut
            'status_watermark' => false,    // filigrane du statut
        ],
        'issuer' => [
            'layout' => 'structured',       // simple | structured
            'position' => 'left',           // left | right
            'show_phone' => true,
            'show_email' => true,
            'show_website' => true,
            'show_company_number' => true,
            'spacing' => 'normal',          // compact | normal | wide
        ],
        'client' => [
            'position' => 'facing',         // facing | below
            'layout' => 'boxed',            // simple | structured | boxed
            'field_order' => ['name','contact','address'],
            'padding' => 'normal',
        ],
        'lines_table' => [
            'visible_columns' => [
                'description','unit_price','quantity','discount','tax','line_total',
            ],
            'header_style' => 'filled',     // filled | white
            'header_text' => 'dark',        // dark | light
            'border_weight' => 'normal',    // thin | normal | thick
            'striped' => true,
            'description_indent' => true,
            'cell_padding' => 'standard',   // compact | standard | spacious
            'amount_align' => 'right',      // left | center | right
        ],
        'totals' => [
            'position' => 'right',          // left | right | full
            'style' => 'boxed',             // simple | boxed | soft_bg
            'highlight_total' => true,
            'total_weight' => 'bold',       // bold | extrabold
            'total_color' => '#111827',
        ],
        'terms_signature' => [
            'show_section' => true,
            'layout' => 'titled_box',       // simple | boxed | titled_box
            'show_signature_zone' => true,
            'show_approval_watermark' => false,
        ],
    ],
];

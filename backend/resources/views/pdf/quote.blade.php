<html>
    <head>
        <meta charset="utf-8" />
        <title>Quote {{ $quote->number }}</title>
        <style>
@php
    // Guard against missing config
    $pdf = $pdf ?? [];
    $theme = $pdf['theme'] ?? 'classic';
    $colors = $pdf['colors'] ?? [];
    $typography = $pdf['typography'] ?? [];
    $headerCfg = $pdf['header'] ?? [];
    $branding = $pdf['branding'] ?? [];
    $linesCfg = $pdf['lines_table'] ?? [];
    $totalsCfg = $pdf['totals'] ?? [];

    $primaryColor = $colors['primary'] ?? '#111827';
    $secondaryColor = $colors['secondary'] ?? '#4B5563';
    $tableHeaderBg = $colors['table_header_bg'] ?? '#F3F4F6';
    $tableBorder = $colors['table_border'] ?? '#E5E7EB';

    $bodyFontSize = (int) ($typography['body_size'] ?? 12);
    $titleFontSize = (int) ($typography['title_size'] ?? 18);
    $totalsFontSize = (int) ($typography['totals_size'] ?? 13);

    $logoEnabled = (bool) ($branding['logo_enabled'] ?? true);
    $logoSize = $branding['logo_size'] ?? 'medium'; // small | medium | large
    if (!empty($logoUrl)) {
        $logoEnabled = true;
    }
    $logoDimensions = [
        'small' => [80, 40],
        'medium' => [120, 60],
        'large' => [160, 80],
    ];
    $logoDims = $logoDimensions[$logoSize] ?? $logoDimensions['medium'];
    $logoWidth = (int) $logoDims[0];
    $logoHeight = (int) $logoDims[1];

    $titleAlign = $headerCfg['title_align'] ?? 'left';
    $showMetaBox = (bool) ($headerCfg['show_meta_box'] ?? true);
    $statusWatermark = (bool) ($headerCfg['status_watermark'] ?? false);

    $totalsPosition = $totalsCfg['position'] ?? 'right';
    $totalsStyle = $totalsCfg['style'] ?? 'boxed';
    $highlightTotal = (bool) ($totalsCfg['highlight_total'] ?? true);
    $totalColor = $totalsCfg['total_color'] ?? $primaryColor;

    // Text colors: corps du devis en gris/neutre pour rester lisible
    $bodyColor = '#111827';

    // Header de tableau : par défaut neutre, mais pour le thème "modern" on force l'utilisation de la PRIMARY COLOR
    $headerStyle = $linesCfg['header_style'] ?? 'filled';
    $headerTextVariant = $linesCfg['header_text'] ?? 'dark';
    $thBgColor = $headerStyle === 'filled' ? $tableHeaderBg : '#FFFFFF';
    $thTextColor = $headerTextVariant === 'light' ? '#FFFFFF' : $bodyColor;

    if ($theme === 'modern') {
        // Modern: PRIMARY COLOR est la couleur dominante pour le titre et l'entête de tableau
        $thBgColor = $primaryColor;
        $thTextColor = '#FFFFFF';
    }

    // Locale et libellés simples (FR / IT / EN) pour le PDF
    $localeRaw = $account?->locale ?? app()->getLocale() ?? 'fr';
    $locale = strtolower(str_replace('_', '-', (string) $localeRaw));
    $locale = explode('-', $locale)[0] ?: 'fr';
    $taxPack = strtolower((string) ($account?->tax_pack ?? ''));
    $countryCode = strtoupper((string) ($account?->country_code ?? ''));
    if (in_array($taxPack, ['italy','it','italia'], true) || $countryCode === 'IT' || $locale === 'it') {
        $locale = 'it';
    }
    if (!in_array($locale, ['fr','it','en'], true)) {
        $locale = 'fr';
    }
    $labels = [
        'fr' => [
            'quote' => 'Devis',
            'status' => 'Statut',
            'issue' => 'Émission',
            'issuer' => 'Émetteur',
            'recipient' => 'Destinataire',
            'client' => 'Client',
            'items' => 'Lignes',
            'details' => 'Détail',
            'description' => 'Description',
            'type' => 'Type',
            'qty' => 'Qté',
            'unit_price' => 'PU',
            'discount' => 'Remise',
            'tax' => 'TVA %',
            'line_total' => 'Total ligne',
            'subtotal' => 'Sous-total',
            'subtotal_gross' => 'Total HT',
            'subtotal_net' => 'Total HT après remise',
            'tax_total' => 'TVA',
            'total' => 'Total',
            'total_ttc' => 'Total TTC',
            'notes' => 'Notes',
            'terms' => 'Conditions',
            'agreement' => 'Bon pour accord',
            'signature' => 'Signature et cachet',
            'page' => 'Page',
            'page_of' => 'sur',
            'labels' => [
                'company' => 'Société',
                'contact' => 'Contact',
                'your_contact' => 'Votre contact',
                'address' => 'Adresse',
                'city' => 'Ville',
                'country' => 'Pays',
                'number' => 'Numéro',
                'phone' => 'Téléphone',
                'email' => 'Email',
                'website' => 'Site',
            ],
        ],
        'it' => [
            'quote' => 'Preventivo',
            'status' => 'Stato',
            'issue' => 'Emissione',
            'issuer' => 'Emittente',
            'recipient' => 'Destinatario',
            'client' => 'Cliente',
            'items' => 'Righe',
            'details' => 'Dettagli',
            'description' => 'Descrizione',
            'type' => 'Tipo',
            'qty' => 'Qtà',
            'unit_price' => 'Prezzo unit.',
            'discount' => 'Sconto',
            'tax' => 'IVA %',
            'line_total' => 'Totale riga',
            'subtotal' => 'Imponibile',
            'subtotal_gross' => 'Totale imponibile',
            'subtotal_net' => 'Totale imponibile scontato',
            'tax_total' => 'IVA',
            'total' => 'Totale',
            'total_ttc' => 'Totale IVA inclusa',
            'notes' => 'Note',
            'terms' => 'Condizioni',
            'agreement' => 'Per accettazione',
            'signature' => 'Firma e timbro',
            'page' => 'Pagina',
            'page_of' => 'di',
            'labels' => [
                'company' => 'Società',
                'contact' => 'Contatto',
                'your_contact' => 'Referente',
                'address' => 'Indirizzo',
                'city' => 'Città',
                'country' => 'Paese',
                'number' => 'Numero',
                'phone' => 'Telefono',
                'email' => 'Email',
                'website' => 'Sito',
            ],
        ],
        'en' => [
            'quote' => 'Quote',
            'status' => 'Status',
            'issue' => 'Issue date',
            'issuer' => 'Issuer',
            'recipient' => 'Recipient',
            'client' => 'Client',
            'items' => 'Items',
            'details' => 'Details',
            'description' => 'Description',
            'type' => 'Type',
            'qty' => 'Qty',
            'unit_price' => 'Unit price',
            'discount' => 'Discount',
            'tax' => 'Tax %',
            'line_total' => 'Line total',
            'subtotal' => 'Subtotal',
            'subtotal_gross' => 'Subtotal (gross)',
            'subtotal_net' => 'Subtotal (net)',
            'tax_total' => 'Tax',
            'total' => 'Total',
            'total_ttc' => 'Total incl. tax',
            'notes' => 'Notes',
            'terms' => 'Terms',
            'agreement' => 'Agreement',
            'signature' => 'Signature and stamp',
            'page' => 'Page',
            'page_of' => 'of',
            'labels' => [
                'company' => 'Company',
                'contact' => 'Contact',
                'your_contact' => 'Contact',
                'address' => 'Address',
                'city' => 'City',
                'country' => 'Country',
                'number' => 'Number',
                'phone' => 'Phone',
                'email' => 'Email',
                'website' => 'Website',
            ],
        ],
    ];
    $L = $labels[$locale];
    $LF = $L['labels'];

    $issuerCfg = (array) ($pdf['issuer'] ?? []);
    $issuerData = (array) ($issuerCfg['data'] ?? []);
    if (empty($issuerData['name']) && !empty($account?->name)) {
        $issuerData['name'] = $account->name;
    }
    $issueDate = $quote->issue_date ?? $quote->created_at;
    $issueDateLabel = $issueDate ? $issueDate->locale($locale)->translatedFormat('j F Y') : '';
    $showType = in_array('type', $linesCfg['visible_columns'] ?? [], true);
    if ($showType) {
        $hasType = $quote->lines->contains(function ($line) {
            return !empty($line->product?->custom_json['type'] ?? null);
        });
        if (! $hasType) {
            $showType = false;
        }
    }
@endphp

            @page {
                margin: 28px 32px 42px 32px;
            }

            body {
                /* Dompdf default modern sans-serif: harmonise with app UI */
                font-family: 'DejaVu Sans', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Arial, sans-serif;
                font-size: {{ $bodyFontSize }}px;
                color: {{ $bodyColor }};
            }

            table { width: 100%; border-collapse: collapse; }
            th, td { padding: {{ ($linesCfg['cell_padding'] ?? 'standard') === 'compact' ? '4px' : (($linesCfg['cell_padding'] ?? 'standard') === 'spacious' ? '10px' : '6px') }}; }

            .header { width: 100%; margin-bottom: 14px; }
            .header td { vertical-align: top; }

            .logo {
                object-fit: contain;
                width: {{ $logoWidth }}px;
                height: {{ $logoHeight }}px;
            }

            .doc-title {
                margin: 0 0 2px 0;
                font-size: {{ max(20, $titleFontSize + 2) }}px;
                color: {{ $primaryColor }};
                text-align: {{ $titleAlign }};
            }

            .doc-date {
                color: {{ $secondaryColor }};
                font-size: {{ max(10, $bodyFontSize - 1) }}px;
            }

            .section-title {
                color: {{ $primaryColor }};
                font-weight: bold;
                text-transform: none;
                margin: 14px 0 6px 0;
                font-size: {{ max(12, $bodyFontSize) }}px;
            }

            .two-cols td {
                width: 50%;
                vertical-align: top;
            }

            .kv { width: 100%; }
            .kv td { padding: 2px 0; font-size: {{ max(10, $bodyFontSize - 1) }}px; }
            .kv .label { color: {{ $secondaryColor }}; width: 45%; }
            .kv .value { color: {{ $bodyColor }}; font-weight: 600; }

            .items thead th {
                background: {{ $primaryColor }};
                color: #FFFFFF;
                text-align: left;
                font-size: {{ max(10, $bodyFontSize - 1) }}px;
            }
            .items tbody td {
                border-bottom: 1px solid {{ $tableBorder }};
                vertical-align: top;
                font-size: {{ max(10, $bodyFontSize - 1) }}px;
            }
            .items tbody tr:last-child td { border-bottom: 1px solid {{ $tableBorder }}; }

            .desc-lines { margin: 2px 0 0 0; }
            .desc-lines ul { margin: 4px 0 0 14px; padding: 0; }
            .desc-lines li { margin: 2px 0; }

            .totals {
                width: 36%;
                float: right;
                margin-top: 12px;
            }

            .totals th,
            .totals td {
                font-size: {{ $totalsFontSize }}px;
                padding: 4px 0;
            }

            .totals th { text-align: left; color: {{ $secondaryColor }}; }
            .totals td { text-align: right; color: {{ $bodyColor }}; }

            .footer {
                clear: both;
                margin-top: 24px;
                padding-top: 8px;
                color: {{ $secondaryColor }};
                font-size: {{ max(10, $bodyFontSize - 1) }}px;
                white-space: pre-line;
            }
            .clearfix { clear: both; }

            .page-number {
                position: fixed;
                bottom: 12px;
                right: 0;
                font-size: 10px;
                color: {{ $secondaryColor }};
            }
            .page-number:after {
                content: "{{ $L['page'] }} " counter(page) " {{ $L['page_of'] }} " counter(pages);
            }

            .doc-ref {
                position: fixed;
                bottom: 12px;
                left: 0;
                font-size: 10px;
                color: {{ $secondaryColor }};
            }

            .watermark {
                position: fixed;
                top: 45%;
                left: 50%;
                transform: translate(-50%, -50%) rotate(-25deg);
                font-size: 40px;
                color: rgba(148, 163, 184, 0.35);
                text-transform: uppercase;
            }
        </style>
    </head>
    <body>
        @if($statusWatermark && !empty($quote->status))
            <div class="watermark">{{ strtoupper($quote->status) }}</div>
        @endif

        <table class="header">
            <tr>
                <td>
                    <div class="doc-title">{{ $L['quote'] }} {{ $quote->number }}</div>
                    @if(!empty($issueDateLabel))
                        <div class="doc-date">{{ $issueDateLabel }}</div>
                    @endif
                </td>
                <td style="text-align: right;">
                    @if($logoEnabled && !empty($logoUrl))
                        <img class="logo" src="{{ $logoUrl }}" alt="Logo" />
                    @endif
                </td>
            </tr>
        </table>

        <table class="two-cols">
            <tr>
                <td>
                    <div class="section-title">{{ $L['issuer'] }}</div>
                    <table class="kv">
                        @if(!empty($issuerData['name']))
                            <tr><td class="label">{{ $LF['company'] }} :</td><td class="value">{{ $issuerData['name'] }}</td></tr>
                        @endif
                        @if(!empty($issuerData['contact']))
                            <tr><td class="label">{{ $LF['your_contact'] }} :</td><td class="value">{{ $issuerData['contact'] }}</td></tr>
                        @endif
                        @if(!empty($issuerData['address_line1']) || !empty($issuerData['address_line2']))
                            <tr>
                                <td class="label">{{ $LF['address'] }} :</td>
                                <td class="value">{{ $issuerData['address_line1'] ?? '' }} {{ $issuerData['address_line2'] ?? '' }}</td>
                            </tr>
                        @endif
                        @if(!empty($issuerData['postal_code']) || !empty($issuerData['city']))
                            <tr>
                                <td class="label">{{ $LF['city'] }} :</td>
                                <td class="value">{{ $issuerData['postal_code'] ?? '' }} {{ $issuerData['city'] ?? '' }}</td>
                            </tr>
                        @endif
                        @if(!empty($issuerData['country']))
                            <tr><td class="label">{{ $LF['country'] }} :</td><td class="value">{{ $issuerData['country'] }}</td></tr>
                        @endif
                        @if(!empty($issuerData['company_number']))
                            <tr><td class="label">{{ $LF['number'] }} :</td><td class="value">{{ $issuerData['company_number'] }}</td></tr>
                        @endif
                        @if(!empty($issuerData['phone']))
                            <tr><td class="label">{{ $LF['phone'] }} :</td><td class="value">{{ $issuerData['phone'] }}</td></tr>
                        @endif
                        @if(!empty($issuerData['email']))
                            <tr><td class="label">{{ $LF['email'] }} :</td><td class="value">{{ $issuerData['email'] }}</td></tr>
                        @endif
                        @if(!empty($issuerData['website']))
                            <tr><td class="label">{{ $LF['website'] }} :</td><td class="value">{{ $issuerData['website'] }}</td></tr>
                        @endif
                        @if(empty(array_filter($issuerData)))
                            <tr><td class="label">{{ $LF['company'] }} :</td><td class="value">{{ $account?->name ?? '' }}</td></tr>
                        @endif
                    </table>
                </td>
                <td>
                    <div class="section-title">{{ $L['recipient'] }}</div>
                    @php
                        $billing = (array) ($quote->billing_json ?? []);
                    @endphp
                    <table class="kv">
                        @if($quote->company)
                            <tr><td class="label">{{ $LF['company'] }} :</td><td class="value">{{ $quote->company->name }}</td></tr>
                        @endif
                        @if($quote->contact)
                            <tr><td class="label">{{ $LF['contact'] }} :</td><td class="value">{{ trim(($quote->contact->first_name ?? '').' '.($quote->contact->last_name ?? '')) }}</td></tr>
                        @endif
                        @if(!empty($billing['address_line1']) || !empty($billing['address_line2']))
                            <tr>
                                <td class="label">{{ $LF['address'] }} :</td>
                                <td class="value">{{ $billing['address_line1'] ?? '' }} {{ $billing['address_line2'] ?? '' }}</td>
                            </tr>
                        @endif
                        @if(!empty($billing['postal_code']) || !empty($billing['city']))
                            <tr>
                                <td class="label">{{ $LF['city'] }} :</td>
                                <td class="value">{{ $billing['postal_code'] ?? '' }} {{ $billing['city'] ?? '' }}</td>
                            </tr>
                        @endif
                        @if(!empty($billing['country']))
                            <tr><td class="label">{{ $LF['country'] }} :</td><td class="value">{{ $billing['country'] }}</td></tr>
                        @endif
                    </table>
                </td>
            </tr>
        </table>

        <div class="section-title">{{ $L['details'] }}</div>
        <table class="items">
            <thead>
                <tr>
                    @if($showType)
                        <th>{{ $L['type'] }}</th>
                    @endif
                    <th>{{ $L['description'] }}</th>
                    @if(in_array('quantity', $linesCfg['visible_columns'] ?? [], true))
                        <th>{{ $L['qty'] }}</th>
                    @endif
                    @if(in_array('unit_price', $linesCfg['visible_columns'] ?? [], true))
                        <th>{{ $L['unit_price'] }} HT</th>
                    @endif
                    @if(in_array('line_total', $linesCfg['visible_columns'] ?? [], true))
                        <th>{{ $L['line_total'] }} HT</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($quote->lines as $i => $line)
                    <tr>
                        @if($showType)
                            @php
                                $type = $line->product?->custom_json['type'] ?? null;
                            @endphp
                            <td>{{ $type ?? '' }}</td>
                        @endif
                        <td>
                            @if($line->product && ($line->product->sku || $line->product->name))
                                <strong>
                                    @if($line->product->sku)
                                        {{ $line->product->sku }} — 
                                    @endif
                                    {{ $line->product->name }}
                                </strong><br>
                            @endif
                            <div class="desc-lines">{!! nl2br(e($line->description)) !!}</div>
                        </td>
                        @if(in_array('quantity', $linesCfg['visible_columns'] ?? [], true))
                            @php
                                $qty = (float) $line->quantity;
                                // Affiche jusqu'à 3 décimales, sans zéros inutiles (7, 7.5, 7.25, 7.125…)
                                $qtyDisplay = rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');
                            @endphp
                            <td>{{ $qtyDisplay }}</td>
                        @endif
                        @if(in_array('unit_price', $linesCfg['visible_columns'] ?? [], true))
                            <td style="text-align: {{ $linesCfg['amount_align'] ?? 'right' }};">
                                {{ number_format((float)$line->unit_price, 2) }} {{ $quote->currency }}
                            </td>
                        @endif
                        @if(in_array('line_total', $linesCfg['visible_columns'] ?? [], true))
                            <td style="text-align: {{ $linesCfg['amount_align'] ?? 'right' }};">
                                {{ number_format((float)$line->line_total, 2) }} {{ $quote->currency }}
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>

@php
        // Totaux HT/TVA/TTC avec remise globale, alignés sur l'UI d'édition
        $subtotalBefore = (float) $quote->subtotal; // HT après remises de ligne, avant remise globale
        $taxTotal = (float) $quote->tax_total;

        $custom = (array) ($quote->custom_json ?? []);
        $discountData = (array) ($custom['discount'] ?? []);
        $discountType = (string) ($discountData['type'] ?? 'amount'); // amount|percent
        $discountValue = isset($discountData['value']) ? (float) $discountData['value'] : 0.0;
        if ($discountValue < 0.0) {
            $discountValue = 0.0;
        }

        $discountAmount = 0.0;
        if ($discountValue > 0.0 && $subtotalBefore > 0.0) {
            if ($discountType === 'percent') {
                $discountAmount = $subtotalBefore * ($discountValue / 100.0);
            } else {
                $discountAmount = $discountValue;
            }
            if ($discountAmount > $subtotalBefore) {
                $discountAmount = $subtotalBefore;
            }
        }

        $subtotalAfter = $subtotalBefore - $discountAmount;
        $taxAfter = $subtotalBefore > 0.0 ? ($taxTotal * ($subtotalAfter / $subtotalBefore)) : $taxTotal;
        $totalTtc = $subtotalAfter + $taxAfter;
@endphp

        <table class="totals">
            <tr>
                <th>{{ $L['subtotal_gross'] }}</th>
                <td>{{ number_format($subtotalBefore, 2) }} {{ $quote->currency }}</td>
            </tr>
            @if($discountAmount > 0)
            <tr>
                <th>{{ $L['discount'] }}</th>
                <td>
                    -{{ number_format($discountAmount, 2) }} {{ $quote->currency }}
                    @if($discountType === 'percent')
                        ({{ number_format($discountValue, 2) }} %)
                    @endif
                </td>
            </tr>
            @endif
            <tr>
                <th>{{ $L['subtotal_net'] }}</th>
                <td>{{ number_format($subtotalAfter, 2) }} {{ $quote->currency }}</td>
            </tr>
            <tr>
                <th>{{ $L['tax_total'] }}</th>
                <td>{{ number_format($taxAfter, 2) }} {{ $quote->currency }}</td>
            </tr>
            <tr>
                <th class="totals-total-label" style="color: {{ $totalColor }};">{{ $L['total'] }}</th>
                <td class="totals-total-value" style="color: {{ $totalColor }};">
                    {{ number_format($totalTtc, 2) }} {{ $quote->currency }}
                </td>
            </tr>
        </table>

        <div class="clearfix"></div>
        <table class="two-cols" style="margin-top: 28px;">
            <tr>
                <td>
                    <div class="section-title">{{ $L['terms'] }}</div>
                    @if($quote->terms)
                        <div>{!! nl2br(e($quote->terms)) !!}</div>
                    @endif
                    @if($quote->notes)
                        <div style="margin-top:6px;">{!! nl2br(e($quote->notes)) !!}</div>
                    @endif
                </td>
                <td>
                    <div class="section-title">{{ $L['agreement'] }}</div>
                    <div style="font-size: {{ max(10, $bodyFontSize - 1) }}px;">
                        {{ $L['signature'] }} : ____________________________
                    </div>
                </td>
            </tr>
        </table>

        @if(!empty($account?->pdf_footer_text))
            <div class="footer">{!! nl2br(e($account->pdf_footer_text)) !!}</div>
        @endif
        <div class="doc-ref">{{ $L['quote'] }} {{ $quote->number }}</div>
        <div class="page-number"></div>
    </body>
</html>

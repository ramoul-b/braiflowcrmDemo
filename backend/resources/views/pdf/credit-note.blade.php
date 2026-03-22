<html>
    <head>
        <meta charset="utf-8" />
        <title>Credit {{ $credit->number }}</title>
        <style>
@php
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
    $logoSize = $branding['logo_size'] ?? 'medium';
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
    $statusWatermark = (bool) ($headerCfg['status_watermark'] ?? false);

    $totalsPosition = $totalsCfg['position'] ?? 'right';
    $totalsStyle = $totalsCfg['style'] ?? 'boxed';
    $highlightTotal = (bool) ($totalsCfg['highlight_total'] ?? true);
    $totalColor = $totalsCfg['total_color'] ?? $primaryColor;

    $bodyColor = '#111827';

    $headerStyle = $linesCfg['header_style'] ?? 'filled';
    $headerTextVariant = $linesCfg['header_text'] ?? 'dark';
    $thBgColor = $headerStyle === 'filled' ? $tableHeaderBg : '#FFFFFF';
    $thTextColor = $headerTextVariant === 'light' ? '#FFFFFF' : $bodyColor;

    if ($theme === 'modern') {
        $thBgColor = $primaryColor;
        $thTextColor = '#FFFFFF';
    }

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
            'credit_note' => 'Avoir',
            'issue' => 'Émission',
            'invoice_ref' => 'Facture liée',
            'reason' => 'Motif',
            'issuer' => 'Émetteur',
            'recipient' => 'Destinataire',
            'details' => 'Détail',
            'description' => 'Description',
            'qty' => 'Qté',
            'unit_price' => 'PU',
            'tax' => 'TVA %',
            'line_total' => 'Total ligne',
            'total' => 'Total',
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
            'credit_note' => 'Nota di credito',
            'issue' => 'Emissione',
            'invoice_ref' => 'Fattura',
            'reason' => 'Motivo',
            'issuer' => 'Emittente',
            'recipient' => 'Destinatario',
            'details' => 'Dettagli',
            'description' => 'Descrizione',
            'qty' => 'Qtà',
            'unit_price' => 'Prezzo unit.',
            'tax' => 'IVA %',
            'line_total' => 'Totale riga',
            'total' => 'Totale',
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
            'credit_note' => 'Credit note',
            'issue' => 'Issue date',
            'invoice_ref' => 'Invoice',
            'reason' => 'Reason',
            'issuer' => 'Issuer',
            'recipient' => 'Recipient',
            'details' => 'Details',
            'description' => 'Description',
            'qty' => 'Qty',
            'unit_price' => 'Unit price',
            'tax' => 'Tax %',
            'line_total' => 'Line total',
            'total' => 'Total',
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

    $issueDate = $credit->created_at;
    $issueDateLabel = $issueDate ? $issueDate->locale($locale)->translatedFormat('j F Y') : '';

    $invoiceNumber = $credit->invoice?->sequence_number ?? $credit->invoice?->id;
    $metaParts = [];
    if ($issueDateLabel) {
        $metaParts[] = $L['issue'] . ': ' . $issueDateLabel;
    }
    if ($invoiceNumber) {
        $metaParts[] = $L['invoice_ref'] . ': ' . $invoiceNumber;
    }
    $metaLine = implode(' • ', $metaParts);
@endphp

            @page {
                margin: 28px 32px 42px 32px;
            }

            body {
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
                background: {{ $thBgColor }};
                color: {{ $thTextColor }};
                text-align: left;
                font-size: {{ max(10, $bodyFontSize - 1) }}px;
                border-bottom: 2px solid {{ $primaryColor }};
            }
            .items tbody td {
                border-bottom: 1px solid {{ $tableBorder }};
                vertical-align: top;
                font-size: {{ max(10, $bodyFontSize - 1) }}px;
            }
            .items tbody tr:last-child td { border-bottom: 1px solid {{ $tableBorder }}; }

            .desc-lines { margin: 2px 0 0 0; }

            .totals {
                width: {{ $totalsPosition === 'full' ? '100%' : '36%' }};
                @if($totalsPosition === 'left')
                    float: left;
                @elseif($totalsPosition === 'right')
                    float: right;
                @else
                    float: none;
                @endif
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
        </style>
    </head>
    <body>
        <table class="header">
            <tr>
                <td>
                    <div class="doc-title">{{ $L['credit_note'] }} {{ $credit->number }}</div>
                    @if(!empty($metaLine))
                        <div class="doc-date">{{ $metaLine }}</div>
                    @endif
                </td>
                <td style="text-align: right;">
                    @if($logoEnabled && !empty($logoUrl))
                        <img class="logo" src="{{ $logoUrl }}" alt="Logo" />
                    @endif
                </td>
            </tr>
        </table>

        @php
            $invoice = $credit->invoice;
            $company = $invoice?->company ?? $invoice?->quote?->company;
            $contact = $invoice?->contact ?? $invoice?->quote?->contact;
            $billing = (array) ($invoice?->billing_json ?? ($invoice?->quote?->billing_json ?? []));
        @endphp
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
                    <table class="kv">
                        @if($company)
                            <tr><td class="label">{{ $LF['company'] }} :</td><td class="value">{{ $company->name }}</td></tr>
                        @endif
                        @if($contact)
                            <tr><td class="label">{{ $LF['contact'] }} :</td><td class="value">{{ trim(($contact->first_name ?? '').' '.($contact->last_name ?? '')) }}</td></tr>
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
        <table class="kv">
            @if(!empty($invoiceNumber))
                <tr><td class="label">{{ $L['invoice_ref'] }} :</td><td class="value">{{ $invoiceNumber }}</td></tr>
            @endif
            @if(!empty($credit->reason))
                <tr><td class="label">{{ $L['reason'] }} :</td><td class="value">{{ $credit->reason }}</td></tr>
            @endif
        </table>

        <table class="items">
            <thead>
                <tr>
                    <th>{{ $L['description'] }}</th>
                    @if(in_array('quantity', $linesCfg['visible_columns'] ?? [], true))
                        <th>{{ $L['qty'] }}</th>
                    @endif
                    @if(in_array('unit_price', $linesCfg['visible_columns'] ?? [], true))
                        <th>{{ $L['unit_price'] }}</th>
                    @endif
                    @if(in_array('tax', $linesCfg['visible_columns'] ?? [], true))
                        <th>{{ $L['tax'] }}</th>
                    @endif
                    @if(in_array('line_total', $linesCfg['visible_columns'] ?? [], true))
                        <th>{{ $L['line_total'] }}</th>
                    @endif
                </tr>
            </thead>
            <tbody>
                @foreach($credit->lines as $line)
                    <tr>
                        <td>
                            <div class="desc-lines">{!! nl2br(e($line->description)) !!}</div>
                        </td>
                        @if(in_array('quantity', $linesCfg['visible_columns'] ?? [], true))
                            @php
                                $qty = (float) $line->qty;
                                $qtyDisplay = rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');
                            @endphp
                            <td>{{ $qtyDisplay }}</td>
                        @endif
                        @if(in_array('unit_price', $linesCfg['visible_columns'] ?? [], true))
                            <td style="text-align: {{ $linesCfg['amount_align'] ?? 'right' }};">
                                {{ number_format((float) $line->unit_price, 2) }} {{ $invoice?->currency ?? 'EUR' }}
                            </td>
                        @endif
                        @if(in_array('tax', $linesCfg['visible_columns'] ?? [], true))
                            <td>{{ number_format((float) $line->tax_rate, 2) }}</td>
                        @endif
                        @if(in_array('line_total', $linesCfg['visible_columns'] ?? [], true))
                            <td style="text-align: {{ $linesCfg['amount_align'] ?? 'right' }};">
                                {{ number_format((float) $line->total, 2) }} {{ $invoice?->currency ?? 'EUR' }}
                            </td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>

        <table class="totals">
            @php
                $currency = $invoice?->currency ?: 'EUR';
            @endphp
            <tr>
                <th class="totals-total-label" style="color: {{ $totalColor }};">{{ $L['total'] }}</th>
                <td class="totals-total-value" style="color: {{ $totalColor }};">
                    {{ number_format((float) $credit->total, 2) }} {{ $currency }}
                </td>
            </tr>
        </table>

        <div class="clearfix"></div>
        @if(!empty($account?->pdf_footer_text))
            <div class="footer">{!! nl2br(e($account->pdf_footer_text)) !!}</div>
        @endif
        <div class="doc-ref">{{ $L['credit_note'] }} {{ $credit->number }}</div>
        <div class="page-number"></div>
    </body>
</html>

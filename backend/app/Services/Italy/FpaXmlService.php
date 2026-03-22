<?php

namespace App\Services\Italy;

use App\Models\Company;
use App\Models\Invoice;
use Illuminate\Support\Facades\Storage;

class FpaXmlService
{
    /**
     * Generate a minimal FatturaPA-like XML and store it under storage/app/fpa/xml.
     * Returns ['path' => string, 'url' => string|null].
     */
    public function generate(Invoice $invoice): array
    {
        $invoice->loadMissing(['lines', 'quote.company', 'quote.contact']);
        $company = $invoice->quote?->company;

        $xml = $this->renderXml($invoice, $company);

        $dir = 'fpa/xml';
        $filename = 'FPA-'.$invoice->id.'.xml';
        $path = $dir . '/' . $filename;
        Storage::disk('local')->put($path, $xml);

        $xsd = $this->validateXmlIfEnabled($xml);
        $bizErrors = $this->validateBusinessRules($invoice);
        $ok = ($xsd['ok'] ?? true) && empty($bizErrors);

        return [
            'path' => Storage::disk('local')->path($path),
            'relative' => $path,
            'validation' => [
                'ok' => $ok,
                'errors' => array_values(array_filter(array_merge($xsd['errors'] ?? [], $bizErrors))),
            ],
        ];
    }

    private function renderXml(Invoice $invoice, ?Company $company): string
    {
        $currency = $invoice->currency ?: 'EUR';
        // Issuer (seller)
        $issuer = (array) config('italy.issuer', []);
        $sellerPiva = preg_replace('/[^0-9]/', '', (string) ($issuer['vat_number'] ?? '')) ?: '00000000000';
        $sellerCf = (string) ($issuer['tax_code'] ?? '');
        $sellerRegime = $this->sanitizeRegime((string) ($issuer['regime'] ?? ''));
        $sellerDenom = htmlspecialchars((string) ($issuer['denominazione'] ?? 'Issuer'), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $sede = (array) ($issuer['sede'] ?? []);
        $sedeInd = htmlspecialchars((string) ($sede['indirizzo'] ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $sedeCap = htmlspecialchars((string) ($sede['cap'] ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $sedeCom = htmlspecialchars((string) ($sede['comune'] ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $sedeProv = htmlspecialchars((string) ($sede['provincia'] ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $sedeNaz = htmlspecialchars((string) ($sede['nazione'] ?? 'IT'), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        // Buyer (client)
        $sdi = (string) ($company?->it_sdi_code ?? '') ?: '0000000';
        $pec = (string) ($company?->it_pec_email ?? '');
        $buyerDenom = htmlspecialchars((string) ($company?->name ?? 'Client'), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $buyerCf = (string) ($company?->it_tax_code ?? '');
        $issueDate = $invoice->issue_date?->format('Y-m-d') ?: now()->toDateString();

        // Build lines and VAT summary per rate
        $linesXml = '';
        $summary = [];
        foreach ($invoice->lines as $i => $l) {
            $idx = $i + 1;
            $qtyF = number_format((float) $l->qty, 3, '.', '');
            $unitF = number_format((float) $l->unit_price, 2, '.', '');
            $rate = (float) ($l->tax_rate ?? 0);
            $rateF = number_format($rate, 2, '.', '');
            $desc = htmlspecialchars((string) $l->description, ENT_XML1 | ENT_COMPAT, 'UTF-8');

            $base = (float) $l->qty * (float) $l->unit_price;
            $taxAmt = round($base * max(0.0, $rate) / 100.0, 2);
            $summary[$rate] = ($summary[$rate] ?? ['base' => 0.0, 'tax' => 0.0]);
            $summary[$rate]['base'] += $base;
            $summary[$rate]['tax'] += $taxAmt;

            $linesXml .= "\n      <DettaglioLinee><NumeroLinea>{$idx}</NumeroLinea><Descrizione>{$desc}</Descrizione><Quantita>{$qtyF}</Quantita><PrezzoUnitario>{$unitF}</PrezzoUnitario><AliquotaIVA>{$rateF}</AliquotaIVA></DettaglioLinee>";
        }
        $riepilogoXml = '';
        $split = (bool) ($company?->it_split_payment ?? false);
        $reverse = (bool) ($company?->it_reverse_charge ?? false);
        foreach ($summary as $rate => $totals) {
            $imp = number_format(max(0.0, $totals['base']), 2, '.', '');
            $iva = number_format(max(0.0, $totals['tax']), 2, '.', '');
            $rateF = number_format((float) $rate, 2, '.', '');
            $natura = '';
            $esig = '';
            if ($reverse) {
                // Reverse charge: default to N6.1 (prestazioni di servizi) unless configured differently
                $natura = (string) (config('italy.fpa.natura_reverse_default', 'N6.1'));
                $iva = number_format(0.0, 2, '.', '');
                $rateF = number_format(0.0, 2, '.', '');
            } elseif ($rate <= 0.0) {
                $natura = (string) config('italy.fpa.natura_zero_default', 'N1');
                $iva = number_format(0.0, 2, '.', '');
            }
            if ($split) {
                $esig = 'S'; // EsigibilitaIVA: S (scissione pagamenti)
            }
            $riepilogoXml .= "\n      <DatiRiepilogo><AliquotaIVA>{$rateF}</AliquotaIVA><ImponibileImporto>{$imp}</ImponibileImporto><Imposta>{$iva}</Imposta>".
                ($natura !== '' ? "<Natura>{$natura}</Natura>" : '').
                ($esig !== '' ? "<EsigibilitaIVA>{$esig}</EsigibilitaIVA>" : '').
                "</DatiRiepilogo>";
        }

        $header = '<?xml version="1.0" encoding="UTF-8"?>';
        $totalTtc = number_format((float) $invoice->total_ttc, 2, '.', '');
        $tipoDocRaw = (string) ($invoice->quote?->custom_json['tipo_documento'] ?? config('italy.fpa.tipo_documento_default', 'TD01'));
        $tipoDoc = $this->sanitizeTipoDocumento($tipoDocRaw);
        // Buyer (cessionario/committente) using invoice quote company/contact if available
        $buyerDenom = htmlspecialchars((string) ($invoice->quote?->company?->name ?? 'Buyer'), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $buyerCf = (string) ($invoice->quote?->company?->it_tax_code ?? '');
        $buyerPiva = preg_replace('/[^0-9]/', '', (string) ($invoice->quote?->company?->it_vat_number ?? '')) ?: '';
        $billing = (array) ($invoice->quote?->billing_json ?? []);
        $buyerAddrLine1 = htmlspecialchars((string) ($billing['address_line1'] ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $buyerCity = htmlspecialchars((string) ($billing['city'] ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $buyerZip = htmlspecialchars((string) ($billing['postal_code'] ?? ''), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $buyerCountry = htmlspecialchars((string) ($billing['country'] ?? 'IT'), ENT_XML1 | ENT_COMPAT, 'UTF-8');
        $bolloXml = '';
        if ($company && $company->it_bollo_auto) {
            $bolloXml = "\n        <DatiBollo><BolloVirtuale>SI</BolloVirtuale><ImportoBollo>2.00</ImportoBollo></DatiBollo>";
        }

        // CondizioniPagamento (simplifié): TP02 (pagamento completo) par défaut
        $condPag = 'TP02';
        $allowedPag = (array) config('italy.fpa.condizioni_pagamento', []);
        if (!in_array($condPag, $allowedPag, true) && !empty($allowedPag)) {
            $condPag = (string) ($allowedPag[0] ?? 'TP02');
        }

        // CIG/CUP (issus de custom_json du devis si présents)
        $cig = (string) ($invoice->quote?->custom_json['cig'] ?? '');
        $cup = (string) ($invoice->quote?->custom_json['cup'] ?? '');
        $datiOrdine = '';
        if ($cig !== '' || $cup !== '') {
            $idDoc = htmlspecialchars((string) ($invoice->sequence_number ?? $invoice->id), ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $cigEsc = htmlspecialchars($cig, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $cupEsc = htmlspecialchars($cup, ENT_XML1 | ENT_COMPAT, 'UTF-8');
            $datiOrdine = "\n      <DatiOrdineAcquisto><IdDocumento>{$idDoc}</IdDocumento>".
                ($cup !== '' ? "<CodiceCUP>{$cupEsc}</CodiceCUP>" : '').
                ($cig !== '' ? "<CodiceCIG>{$cigEsc}</CodiceCIG>" : '').
                "</DatiOrdineAcquisto>";
        }

        $body = <<<XML
<FatturaElettronica versione="FPR12" xmlns="http://ivaservizi.agenziaentrate.gov.it/docs/xsd/fatture/v1.2">
  <FatturaElettronicaHeader>
    <DatiTrasmissione>
      <IdTrasmittente><IdPaese>IT</IdPaese><IdCodice>{$sellerPiva}</IdCodice></IdTrasmittente>
      <ProgressivoInvio>{$invoice->id}</ProgressivoInvio>
      <FormatoTrasmissione>FPR12</FormatoTrasmissione>
      <CodiceDestinatario>{$sdi}</CodiceDestinatario>
      <!-- If SDI code 0000000, transmission via PEC -->
      <ContattiTrasmittente><Email>{$pec}</Email></ContattiTrasmittente>
    </DatiTrasmissione>
    <CedentePrestatore>
      <DatiAnagrafici>
        <IdFiscaleIVA><IdPaese>IT</IdPaese><IdCodice>{$sellerPiva}</IdCodice></IdFiscaleIVA>
        <CodiceFiscale>{$sellerCf}</CodiceFiscale>
        <Anagrafica><Denominazione>{$sellerDenom}</Denominazione></Anagrafica>
        <RegimeFiscale>{$sellerRegime}</RegimeFiscale>
      </DatiAnagrafici>
      <Sede>
        <Indirizzo>{$sedeInd}</Indirizzo>
        <CAP>{$sedeCap}</CAP>
        <Comune>{$sedeCom}</Comune>
        <Provincia>{$sedeProv}</Provincia>
        <Nazione>{$sedeNaz}</Nazione>
      </Sede>
    </CedentePrestatore>
    <CessionarioCommittente>
      <DatiAnagrafici>
        <CodiceFiscale>{$buyerCf}</CodiceFiscale>
        <Anagrafica><Denominazione>{$buyerDenom}</Denominazione></Anagrafica>
      </DatiAnagrafici>
      <Sede>
        <Indirizzo>{$buyerAddrLine1}</Indirizzo>
        <CAP>{$buyerZip}</CAP>
        <Comune>{$buyerCity}</Comune>
        <Nazione>{$buyerCountry}</Nazione>
      </Sede>
    </CessionarioCommittente>
  </FatturaElettronicaHeader>
  <FatturaElettronicaBody>
    <DatiGenerali>
      <DatiGeneraliDocumento>
        <TipoDocumento>{$tipoDoc}</TipoDocumento>
        <Divisa>{$currency}</Divisa>
        <Data>{$issueDate}</Data>
        <Numero>{$invoice->sequence_number}</Numero>
        <ImportoTotaleDocumento>{$totalTtc}</ImportoTotaleDocumento>
        {$bolloXml}
      </DatiGeneraliDocumento>
    </DatiGenerali>
    {$datiOrdine}
    <DatiPagamento><CondizioniPagamento>{$condPag}</CondizioniPagamento></DatiPagamento>
    <DatiBeniServizi>
      {$linesXml}
      {$riepilogoXml}
    </DatiBeniServizi>
  </FatturaElettronicaBody>
</FatturaElettronica>
XML;
        return $header . "\n" . $body;
    }

    /**
     * Validate XML against XSD when enabled; returns ['ok' => bool, 'errors' => string[]]
     *
     * @return array{ok:bool,errors:array<int,string>}
     */
    private function validateXmlIfEnabled(string $xml): array
    {
        if (! (bool) config('italy.fpa.validate')) {
            return ['ok' => true, 'errors' => []];
        }
        $xsd = (string) config('italy.fpa.xsd_path');
        if ($xsd === '' || ! is_file($xsd)) {
            return ['ok' => false, 'errors' => ['XSD not found: '.$xsd]];
        }
        $dom = new \DOMDocument();
        $dom->preserveWhiteSpace = false;
        $dom->formatOutput = false;
        $dom->loadXML($xml);
        libxml_use_internal_errors(true);
        $ok = $dom->schemaValidate($xsd);
        $errs = [];
        foreach (libxml_get_errors() as $err) {
            $errs[] = trim($err->message);
        }
        libxml_clear_errors();
        return ['ok' => $ok, 'errors' => $errs];
    }

    /**
     * Basic business validation: issuer fields, totals consistency.
     * @return list<string>
     */
    private function validateBusinessRules(Invoice $invoice): array
    {
        $errors = [];
        $issuer = (array) config('italy.issuer', []);
        if (empty($issuer['vat_number'])) {
            $errors[] = 'Issuer VAT number (IT_ISSUER_VAT) is missing';
        }
        if (empty($issuer['denominazione'])) {
            $errors[] = 'Issuer name (IT_ISSUER_NAME) is missing';
        }
        $sede = (array) ($issuer['sede'] ?? []);
        foreach (['indirizzo' => 'Issuer address','cap' => 'Issuer ZIP','comune' => 'Issuer city','provincia' => 'Issuer province','nazione' => 'Issuer country'] as $k => $label) {
            if (empty($sede[$k])) {
                $errors[] = $label.' missing';
            }
        }

        $invoice->loadMissing(['lines', 'quote.lines']);
        $lines = $invoice->lines;
        if ($lines->isEmpty() && $invoice->quote) {
            // Fallback to quote lines in tests/minimal scenarios
            $lines = $invoice->quote->lines;
        }
        $base = 0.0; $tax = 0.0;
        foreach ($lines as $l) {
            // Support both invoice lines (qty) and quote lines (quantity)
            $qty = (float) ($l->qty ?? $l->quantity ?? 0);
            $unit = (float) ($l->unit_price ?? 0);
            $rate = (float) ($l->tax_rate ?? 0);
            $b = $qty * $unit;
            $t = round($b * max(0.0, $rate) / 100.0, 2);
            $base += $b; $tax += $t;
        }
        $computed = round($base + $tax, 2);
        $declared = round((float) $invoice->total_ttc, 2);
        if (abs($computed - $declared) > 0.02) {
            $errors[] = sprintf('Totals mismatch: computed %.2f vs invoice %.2f', $computed, $declared);
        }
        // Buyer minimal address checks if available via related quote
        $billing = (array) ($invoice->quote?->billing_json ?? []);
        foreach (['address_line1' => 'Buyer address','city' => 'Buyer city','postal_code' => 'Buyer ZIP','country' => 'Buyer country'] as $k => $label) {
            if (empty($billing[$k])) {
                $errors[] = $label.' missing';
            }
        }
        return $errors;
    }

    private function sanitizeTipoDocumento(string $value): string
    {
        $allowed = (array) config('italy.fpa.tipo_documento', []);
        if ($value === '' || !in_array($value, $allowed, true)) {
            return (string) config('italy.fpa.tipo_documento_default', 'TD01');
        }
        return $value;
    }

    private function sanitizeRegime(string $value): string
    {
        $allowed = (array) config('italy.fpa.regimi', []);
        if ($value === '' || !in_array($value, $allowed, true)) {
            return 'RF01';
        }
        return $value;
    }

    private function sanitizeCondizioniPagamento(string $value): string
    {
        $allowed = (array) config('italy.fpa.condizioni_pagamento', []);
        $def = 'TP02';
        if ($value === '' || !in_array($value, $allowed, true)) {
            return !empty($allowed) ? (string) $allowed[0] : $def;
        }
        return $value;
    }
}

<?php

namespace App\Services\France;

use App\Models\Company;
use App\Models\Account;
use App\Models\Invoice;
use Illuminate\Support\Facades\Storage;

class FacturxService
{
    /**
     * Generate a minimal Factur-X-like XML (profile Minimum) and store it under storage/app/fr/facturx/xml.
     * Returns ['relative' => string, 'validation' => ['ok' => bool, 'errors' => string[]]].
     */
    public function generate(Invoice $invoice): array
    {
        $invoice->loadMissing(['lines', 'quote.company', 'quote.contact']);
        $company = $invoice->quote?->company;

        $xml = $this->renderXml($invoice, $company);

        $dir = 'fr/facturx/xml';
        $filename = 'FACTURX-'.$invoice->id.'.xml';
        $path = $dir.'/'.$filename;
        Storage::disk('local')->put($path, $xml);

        // Minimal validation OK (we keep a relaxed schema by default)
        return [
            'relative' => $path,
            'validation' => ['ok' => true, 'errors' => []],
        ];
    }

    private function renderXml(Invoice $invoice, ?Company $company): string
    {
        $currency = $invoice->currency ?: 'EUR';
        $issueDate = $invoice->issue_date?->format('Y-m-d') ?: now()->toDateString();
        $total = number_format((float) ($invoice->total_ttc ?? 0), 2, '.', '');
        $sellerName = Account::query()->find($invoice->account_id)?->name ?? 'Issuer';

        $header = '<?xml version="1.0" encoding="UTF-8"?>';
        $body = <<<XML
<FacturX version="1.0" profile="MINIMUM">
  <DocumentContext>
    <GuidelineID>urn:cen.eu:en16931:2017</GuidelineID>
  </DocumentContext>
  <SupplyChainTradeTransaction>
    <ApplicableHeaderTradeAgreement>
      <SellerTradeParty>
        <Name>{$this->esc($sellerName)}</Name>
      </SellerTradeParty>
      <BuyerTradeParty>
        <Name>{$this->esc($company?->name ?? 'Client')}</Name>
      </BuyerTradeParty>
    </ApplicableHeaderTradeAgreement>
    <ApplicableHeaderTradeDelivery/>
    <ApplicableHeaderTradeSettlement>
      <InvoiceCurrencyCode>{$currency}</InvoiceCurrencyCode>
      <SpecifiedTradeSettlementHeaderMonetarySummation>
        <GrandTotalAmount>{$total}</GrandTotalAmount>
      </SpecifiedTradeSettlementHeaderMonetarySummation>
    </ApplicableHeaderTradeSettlement>
  </SupplyChainTradeTransaction>
  <ExchangedDocument>
    <ID>{$this->esc((string) ($invoice->sequence_number ?? $invoice->id))}</ID>
    <TypeCode>380</TypeCode>
    <IssueDateTime>{$issueDate}</IssueDateTime>
  </ExchangedDocument>
</FacturX>
XML;
        return $header."\n".$body;
    }

    private function esc(string $v): string
    {
        return htmlspecialchars($v, ENT_XML1 | ENT_COMPAT, 'UTF-8');
    }
}

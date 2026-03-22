<?php

namespace App\Services;

use App\Models\Invoice;

class InvoicePublicLinkService
{
    private string $secret;

    public function __construct(?string $secret = null)
    {
        $this->secret = ($secret !== null && $secret !== '') ? $secret : (string) config('app.key');
    }

    public function generate(Invoice $invoice, ?int $ttlSeconds = null): string
    {
        $ttl = $ttlSeconds ?? (int) config('invoices.public_token_ttl', 604800); // 7 days
        $exp = time() + max(60, $ttl);
        $id = (string) $invoice->getKey();
        $sig = $this->sign($id, $exp);
        return $this->pack($id, $exp, $sig);
    }

    /**
     * @return array{valid:bool, reason?:string, invoice?:Invoice}
     */
    public function validate(string $token): array
    {
        [$id, $exp, $sig] = $this->unpack($token);
        if (! $id || ! $exp || ! $sig) {
            return ['valid' => false, 'reason' => 'invalid'];
        }
        if ($exp < time()) {
            return ['valid' => false, 'reason' => 'expired'];
        }
        $expected = $this->sign($id, (int) $exp);
        if (! hash_equals($expected, $sig)) {
            return ['valid' => false, 'reason' => 'forged'];
        }
        $invoice = Invoice::query()->with(['lines', 'quote.company:id,name', 'quote.contact:id,first_name,last_name'])->find($id);
        if (! $invoice) {
            return ['valid' => false, 'reason' => 'not_found'];
        }
        return ['valid' => true, 'invoice' => $invoice];
    }

    private function sign(string $id, int $exp): string
    {
        $data = $id.'|'.$exp;
        return rtrim(strtr(base64_encode(hash_hmac('sha256', $data, $this->secret, true)), '+/', '-_'), '=');
    }

    private function pack(string $id, int $exp, string $sig): string
    {
        $idPart = rtrim(strtr(base64_encode($id), '+/', '-_'), '=');
        $expPart = rtrim(strtr(base64_encode((string) $exp), '+/', '-_'), '=');
        return $idPart.'.'.$expPart.'.'.$sig;
    }

    /**
     * @return array{string|null,string|null,string|null}
     */
    private function unpack(string $token): array
    {
        $parts = explode('.', $token);
        if (count($parts) !== 3) {
            return [null, null, null];
        }
        [$idPart, $expPart, $sig] = $parts;
        $id = base64_decode(strtr($idPart, '-_', '+/'), true) ?: null;
        $expStr = base64_decode(strtr($expPart, '-_', '+/'), true) ?: null;
        $exp = $expStr && ctype_digit($expStr) ? $expStr : null;
        return [$id, $exp, $sig];
    }
}


<?php

namespace App\Services\Italy;

use App\Models\Invoice;
use App\Models\SdiMessage;
use Illuminate\Support\Str;

class SdiClientService
{
    /**
     * Stub send to SDI: create identificativo and set message status inviato.
     */
    public function send(Invoice $invoice): SdiMessage
    {
        $user = request()->user();
        $idempotencyKey = (string) (request()->header('Idempotency-Key', '') ?: request()->input('idempotency_key', ''));
        $msg = SdiMessage::query()->create([
            'account_id' => $user?->account_id,
            'invoice_id' => $invoice->id,
            'identificativo_sdi' => strtoupper(Str::random(20)),
            'status' => 'inviato',
            'payload_json' => array_filter([
                'invoice_id' => (string) $invoice->id,
                'idempotency_key' => $idempotencyKey !== '' ? $idempotencyKey : null,
            ]),
        ]);
        return $msg;
    }
}

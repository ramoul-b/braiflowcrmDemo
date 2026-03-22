<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    /**
     * @param array{amount:numeric,method?:string,paid_at?:string|null,notes?:string|null} $data
     */
    public function create(Invoice $invoice, array $data): Payment
    {
        return DB::transaction(function () use ($invoice, $data) {
            $payment = Payment::query()->create([
                'account_id' => $invoice->account_id,
                'team_id' => $invoice->team_id,
                'invoice_id' => $invoice->id,
                'amount' => (float) $data['amount'],
                'method' => (string) ($data['method'] ?? 'cash'),
                'paid_at' => $data['paid_at'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            // Recalculate invoice totals & balance
            app(InvoiceService::class)->recalc($invoice);

            return $payment;
        });
    }

    public function delete(Payment $payment): void
    {
        DB::transaction(function () use ($payment) {
            $invoice = $payment->invoice()->first();
            $payment->delete();
            if ($invoice) {
                app(InvoiceService::class)->recalc($invoice);
            }
        });
    }
}


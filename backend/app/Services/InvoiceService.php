<?php

namespace App\Services;

use App\Models\Invoice;
use App\Models\InvoiceLine;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(private readonly InvoiceNumberingService $numbering)
    {
    }

    /**
     * @param array<string,mixed> $data
     */
    public function create(array $data): Invoice
    {
        return DB::transaction(function () use ($data) {
            $lines = (array) ($data['lines'] ?? []);
            unset($data['lines']);

            if (empty($data['sequence_number'])) {
                $data['sequence_number'] = $this->numbering->nextSequence($data['account_id']);
            }

            $invoice = Invoice::query()->create($data);

            foreach ($lines as $idx => $line) {
                InvoiceLine::query()->create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $line['product_id'] ?? null,
                    'description' => $line['description'],
                    'qty' => $line['qty'],
                    'unit_price' => $line['unit_price'],
                    'tax_rate' => $line['tax_rate'] ?? 0,
                    'position' => $line['position'] ?? $idx,
                ]);
            }

            $this->recalc($invoice);

            return $invoice->load(['owner:id,name', 'team:id,name', 'lines']);
        });
    }

    /**
     * @param array<string,mixed> $data
     */
    public function update(Invoice $invoice, array $data): Invoice
    {
        return DB::transaction(function () use ($invoice, $data) {
            $lines = (array) ($data['lines'] ?? []);
            unset($data['lines']);

            $invoice->update($data);

            if ($lines !== []) {
                $invoice->lines()->delete();
                foreach ($lines as $idx => $line) {
                    InvoiceLine::query()->create([
                        'invoice_id' => $invoice->id,
                        'product_id' => $line['product_id'] ?? null,
                        'description' => $line['description'],
                        'qty' => $line['qty'],
                        'unit_price' => $line['unit_price'],
                        'tax_rate' => $line['tax_rate'] ?? 0,
                        'position' => $line['position'] ?? $idx,
                    ]);
                }
            }

            $this->recalc($invoice);
            return $invoice->load(['owner:id,name', 'team:id,name', 'lines']);
        });
    }

    public function recalc(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice) {
            $invoice->load('lines');
            $subtotal = 0.0;
            $totalTtc = 0.0;

            foreach ($invoice->lines as $idx => $line) {
                $qty = (float) $line->qty;
                $unit = (float) $line->unit_price;
                $rate = max(0.0, (float) $line->tax_rate);

                $base = $qty * $unit;
                $tax = round($base * $rate / 100.0, 2);
                $lineTotal = round($base + $tax, 2);

                $line->total = $lineTotal;
                $line->position = $idx;
                $line->save();

                $subtotal += $base;
                $totalTtc += $lineTotal;
            }

            $invoice->total_ht = round($subtotal, 2);
            $invoice->total_ttc = round($totalTtc, 2);

            // Compute balance based on recorded payments and credit notes (if any)
            $paymentsSum = (float) ($invoice->payments()->sum('amount'));
            $creditsSum = (float) ($invoice->creditNotes()->sum('total'));
            $invoice->balance_due = max(0, round($invoice->total_ttc - $paymentsSum - $creditsSum, 2));

            // Auto-status update: set to paid if fully settled; set to overdue if past due and not paid
            if ($invoice->balance_due <= 0.0) {
                $invoice->status = 'paid';
            } elseif ($invoice->due_date && $invoice->due_date->isPast() && $invoice->status !== 'paid') {
                $invoice->status = 'overdue';
            }
            $invoice->save();

            return $invoice->fresh(['lines']);
        });
    }
}

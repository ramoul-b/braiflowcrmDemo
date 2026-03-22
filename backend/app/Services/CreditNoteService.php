<?php

namespace App\Services;

use App\Models\CreditNote;
use App\Models\CreditNoteLine;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;

class CreditNoteService
{
    public function __construct(
        private readonly InvoiceNumberingService $numbering,
        private readonly PdfService $pdf,
    ) {}

    /**
     * @param array<string,mixed> $data
     */
    public function createCreditNote(Invoice $invoice, array $data): CreditNote
    {
        return DB::transaction(function () use ($invoice, $data) {
            $lines = (array) ($data['lines'] ?? []);
            unset($data['lines']);

            $number = $data['number'] ?? ('CN-' . $this->numbering->nextSequence($invoice->account_id));
            $credit = CreditNote::query()->create([
                'account_id' => $invoice->account_id,
                'invoice_id' => $invoice->id,
                'number' => (string) $number,
                'reason' => $data['reason'] ?? null,
                'total' => 0,
            ]);

            $computedTotal = 0.0;
            foreach ($lines as $idx => $line) {
                $qty = (float) ($line['qty'] ?? 0);
                $unit = (float) ($line['unit_price'] ?? 0);
                $rate = max(0.0, (float) ($line['tax_rate'] ?? 0));
                $base = $qty * $unit;
                $tax = round($base * $rate / 100.0, 2);
                $total = round($base + $tax, 2);
                $computedTotal += $total;

                CreditNoteLine::query()->create([
                    'credit_note_id' => $credit->id,
                    'description' => $line['description'],
                    'qty' => $qty,
                    'unit_price' => $unit,
                    'tax_rate' => $rate,
                    'total' => $total,
                    'position' => $line['position'] ?? $idx,
                ]);
            }

            $credit->total = $lines !== [] ? round($computedTotal, 2) : (float) ($data['total'] ?? 0);
            $credit->save();

            $this->updateInvoiceBalance($invoice);

            // Audit log
            \App\Models\AuditLog::create([
                'account_id' => $invoice->account_id,
                'team_id' => $invoice->team_id,
                'user_id' => auth()->id(),
                'action' => 'credit_note.created',
                'subject_type' => CreditNote::class,
                'subject_id' => $credit->id,
                'properties' => ['invoice_id' => $invoice->id],
            ]);

            return $credit->load('lines');
        });
    }

    public function generatePdf(CreditNote $credit): array
    {
        return $this->pdf->renderCreditNote($credit);
    }

    public function updateInvoiceBalance(Invoice $invoice): void
    {
        $invoice->load('creditNotes');
        $totalCredits = (float) $invoice->creditNotes->sum('total');
        $invoice->balance_due = max(0, (float) $invoice->total_ttc - $totalCredits);
        if ($invoice->balance_due <= 0.0) {
            $invoice->status = 'paid';
        }
        $invoice->save();
    }
}


<?php

namespace App\Console\Commands;

use App\Models\Invoice;
use App\Services\PdfService;
use Illuminate\Console\Command;

class InvoicesRegeneratePdf extends Command
{
    protected $signature = 'invoices:pdf:regenerate {--account=} {--team=} {--ids=*}';

    protected $description = 'Regenerate invoice PDFs (Dompdf if available).';

    public function handle(PdfService $pdf): int
    {
        $accountId = (string) ($this->option('account') ?? '');
        $teamId = (string) ($this->option('team') ?? '');
        $ids = (array) ($this->option('ids') ?? []);

        $q = Invoice::query();
        if ($accountId !== '') {
            $q->where('account_id', $accountId);
        }
        if ($teamId !== '') {
            $q->where('team_id', $teamId);
        }
        if (!empty($ids)) {
            $q->whereIn('id', $ids);
        }

        $count = 0;
        $this->info('Regenerating PDFs…');
        $q->orderBy('created_at')->chunk(50, function ($chunk) use (&$count, $pdf) {
            foreach ($chunk as $invoice) {
                /** @var Invoice $invoice */
                $pdf->renderInvoice($invoice);
                $count++;
                $label = $invoice->sequence_number ?: $invoice->id;
                $this->line("#{$count} -> {$label} ({$invoice->id})");
            }
        });

        $this->info("Done. Regenerated {$count} PDF(s).");
        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\CreditNote;
use App\Services\PdfService;
use Illuminate\Console\Command;

class CreditNotesRegeneratePdf extends Command
{
    protected $signature = 'credit-notes:pdf:regenerate {--account=} {--ids=*}';

    protected $description = 'Regenerate credit note PDFs (Dompdf if available).';

    public function handle(PdfService $pdf): int
    {
        $accountId = (string) ($this->option('account') ?? '');
        $ids = (array) ($this->option('ids') ?? []);

        $q = CreditNote::query();
        if ($accountId !== '') {
            $q->where('account_id', $accountId);
        }
        if (!empty($ids)) {
            $q->whereIn('id', $ids);
        }

        $count = 0;
        $this->info('Regenerating PDFs…');
        $q->orderBy('created_at')->chunk(50, function ($chunk) use (&$count, $pdf) {
            foreach ($chunk as $credit) {
                /** @var CreditNote $credit */
                $pdf->renderCreditNote($credit);
                $count++;
                $label = $credit->number ?: $credit->id;
                $this->line("#{$count} -> {$label} ({$credit->id})");
            }
        });

        $this->info("Done. Regenerated {$count} PDF(s).");
        return self::SUCCESS;
    }
}

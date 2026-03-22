<?php

namespace App\Console\Commands;

use App\Models\Quote;
use App\Services\PdfService;
use Illuminate\Console\Command;

class QuotesRegeneratePdf extends Command
{
    protected $signature = 'quotes:pdf:regenerate {--account=} {--team=} {--ids=*}';

    protected $description = 'Régénère les PDF des devis (avec Dompdf si disponible).';

    public function handle(PdfService $pdf): int
    {
        $accountId = (string) ($this->option('account') ?? '');
        $teamId = (string) ($this->option('team') ?? '');
        $ids = (array) ($this->option('ids') ?? []);

        $q = Quote::query();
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
            foreach ($chunk as $quote) {
                /** @var Quote $quote */
                $pdf->renderQuote($quote);
                $count++;
                $this->line("#{$count} -> {$quote->number} ({$quote->id})");
            }
        });

        $this->info("Done. Regenerated {$count} PDF(s).");
        return self::SUCCESS;
    }
}


<?php

namespace App\Console\Commands;

use Database\Seeders\InvoicesDemoSeeder;
use Illuminate\Console\Command;

class InvoicesDemo extends Command
{
    protected $signature = 'invoices:demo {--account=} {--team=} {--user=} {--direct=false}';

    protected $description = 'Assure que l’utilisateur cible dispose des permissions invoices.* (démo) pour son équipe/compte.';

    public function handle(): int
    {
        $params = [
            'account_id' => $this->option('account') ?: null,
            'team_id' => $this->option('team') ?: null,
            'user_id' => $this->option('user') ? (int) $this->option('user') : null,
            'direct' => filter_var($this->option('direct'), FILTER_VALIDATE_BOOLEAN),
        ];

        /** @var InvoicesDemoSeeder $seeder */
        $seeder = app(InvoicesDemoSeeder::class);
        $seeder->run($params);

        $this->info('Invoices demo permissions applied successfully.');
        return self::SUCCESS;
    }
}


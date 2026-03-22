<?php

namespace App\Console\Commands;

use Database\Seeders\QuotesDemoSeeder;
use Illuminate\Console\Command;

class QuotesDemo extends Command
{
    protected $signature = 'quotes:demo {--account=} {--team=} {--user=} {--quotes=10} {--products=8} {--companies=5} {--contacts=5}';

    protected $description = 'Génère des données de démonstration pour le module Devis (taxes, produits, devis + lignes)';

    public function handle(): int
    {
        $params = [
            'account_id' => $this->option('account') ?: null,
            'team_id' => $this->option('team') ?: null,
            'user_id' => $this->option('user') ? (int) $this->option('user') : null,
            'quotes' => (int) $this->option('quotes'),
            'products' => (int) $this->option('products'),
            'companies' => (int) $this->option('companies'),
            'contacts' => (int) $this->option('contacts'),
        ];

        /** @var QuotesDemoSeeder $seeder */
        $seeder = app(QuotesDemoSeeder::class);
        $seeder->run($params);

        $this->info('Quotes demo data generated successfully.');
        return self::SUCCESS;
    }
}


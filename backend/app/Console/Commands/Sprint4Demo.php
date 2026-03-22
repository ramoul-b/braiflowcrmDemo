<?php

namespace App\Console\Commands;

use Database\Seeders\Sprint4DemoSeeder;
use Illuminate\Console\Command;

class Sprint4Demo extends Command
{
    protected $signature = 'sprint4:demo {--account=} {--team=} {--user=} {--invoices=15} {--payments=true} {--credits=true} {--pdf=true} {--workflows=true} {--simulate=true}';

    protected $description = 'Seed demo data for Sprint 4 modules (invoices, payments, credit notes, workflows)';

    public function handle(): int
    {
        /** @var Sprint4DemoSeeder $seeder */
        $seeder = app(Sprint4DemoSeeder::class);
        $params = [
            'account_id' => $this->option('account') ?: null,
            'team_id' => $this->option('team') ?: null,
            'user_id' => $this->option('user') ? (int) $this->option('user') : null,
            'invoices' => (int) ($this->option('invoices') ?? 15),
            'payments' => filter_var($this->option('payments'), FILTER_VALIDATE_BOOLEAN),
            'credits' => filter_var($this->option('credits'), FILTER_VALIDATE_BOOLEAN),
            'pdf' => filter_var($this->option('pdf'), FILTER_VALIDATE_BOOLEAN),
            'workflows' => filter_var($this->option('workflows'), FILTER_VALIDATE_BOOLEAN),
            'simulate' => filter_var($this->option('simulate'), FILTER_VALIDATE_BOOLEAN),
        ];
        $seeder->run($params);
        $this->info('Sprint 4 demo data generated.');
        return self::SUCCESS;
    }
}


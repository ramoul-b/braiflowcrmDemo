<?php

namespace App\Console\Commands;

use Database\Seeders\DemoScenariosSeeder;
use Illuminate\Console\Command;

class DemoScenarios extends Command
{
    protected $signature = 'demo:scenarios
        {--account=Braiflow Demo Scenarios : Account name for seeded demo data}
        {--owner-email=demo.owner@braiflow.local : Owner login email}
        {--password=password : Password used for demo users}
        {--reset=false : Delete existing account with same name before seeding}';

    protected $description = 'Seed complete multi-team demo scenarios (roles, agents, workflows, CRM pipeline, quotes, invoices)';

    public function handle(): int
    {
        $params = [
            'account_name' => (string) $this->option('account'),
            'owner_email' => (string) $this->option('owner-email'),
            'password' => (string) $this->option('password'),
            'reset' => filter_var($this->option('reset'), FILTER_VALIDATE_BOOLEAN),
        ];

        /** @var DemoScenariosSeeder $seeder */
        $seeder = app(DemoScenariosSeeder::class);
        $seeder->run($params);

        $this->info('Demo scenarios seeded successfully.');
        $this->line('Owner login: '.$params['owner_email']);
        $this->line('Password: '.$params['password']);

        return self::SUCCESS;
    }
}


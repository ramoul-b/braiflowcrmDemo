<?php

namespace App\Console\Commands;

use App\Services\License\LicenseService;
use Illuminate\Console\Command;

class LicenseStatus extends Command
{
    protected $signature = 'license:status';
    protected $description = 'Show license status';

    public function handle(LicenseService $service): int
    {
        $status = $service->status();
        $this->info('Required: '.($service->isRequired() ? 'yes' : 'no'));
        $this->info('Active: '.(($status['active'] ?? false) ? 'yes' : 'no'));
        foreach (['reason','plan','sub','exp'] as $k) {
            if (array_key_exists($k, $status) && $status[$k] !== null) {
                $this->line(ucfirst($k).': '.$status[$k]);
            }
        }
        return self::SUCCESS;
    }
}


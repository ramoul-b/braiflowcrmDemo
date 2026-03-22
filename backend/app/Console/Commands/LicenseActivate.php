<?php

namespace App\Console\Commands;

use App\Services\License\LicenseService;
use Illuminate\Console\Command;

class LicenseActivate extends Command
{
    protected $signature = 'license:activate {token}';
    protected $description = 'Activate license with the given token';

    public function handle(LicenseService $service): int
    {
        $token = (string) $this->argument('token');
        $status = $service->activate($token);
        if (($status['active'] ?? false) === true) {
            $this->info('License activated');
            return self::SUCCESS;
        }
        $this->error('Activation failed: '.($status['reason'] ?? 'unknown'));
        return self::FAILURE;
    }
}


<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class LicenseDeactivate extends Command
{
    protected $signature = 'license:deactivate';
    protected $description = 'Deactivate (remove stored license token)';

    public function handle(): int
    {
        $store = (string) config('license.store_path');
        if (File::exists($store)) {
            File::delete($store);
            $this->info('License deactivated');
        } else {
            $this->line('No license file present');
        }
        return self::SUCCESS;
    }
}


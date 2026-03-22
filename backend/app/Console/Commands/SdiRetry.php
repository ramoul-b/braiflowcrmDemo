<?php

namespace App\Console\Commands;

use App\Services\Italy\SdiRetryService;
use Illuminate\Console\Command;

class SdiRetry extends Command
{
    protected $signature = 'sdi:retry {--max=} {--interval=}';
    protected $description = 'Retry pending/failed SDI submissions';

    public function handle(SdiRetryService $service): int
    {
        $maxOpt = $this->option('max');
        $intOpt = $this->option('interval');
        $max = is_null($maxOpt) ? null : (int) $maxOpt;
        $interval = is_null($intOpt) ? null : (int) $intOpt;
        $count = $service->processPending($max, $interval);
        $this->info("Processed {$count} messages for retry.");
        return self::SUCCESS;
    }
}

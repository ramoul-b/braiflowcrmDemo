<?php

namespace App\Console\Commands;

use App\Models\Portal\PortalSession;
use Illuminate\Console\Command;

class PurgeExpiredPortalSessions extends Command
{
    protected $signature = 'portal:sessions:purge';
    protected $description = 'Delete expired client portal sessions';

    public function handle(): int
    {
        $count = PortalSession::query()
            ->whereNotNull('expires_at')
            ->where('expires_at', '<', now())
            ->delete();
        $this->info("Purged {$count} expired portal sessions.");
        return self::SUCCESS;
    }
}


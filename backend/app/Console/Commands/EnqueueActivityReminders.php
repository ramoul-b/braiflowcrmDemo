<?php

namespace App\Console\Commands;

use App\Jobs\SendActivityReminder;
use App\Models\Activity;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class EnqueueActivityReminders extends Command
{
    protected $signature = 'activities:reminders:enqueue {--window=60 : Look-ahead window in minutes}';

    protected $description = 'Scan activities and enqueue reminder jobs ahead of due_at (once)';

    public function handle(): int
    {
        $window = (int) $this->option('window');
        $now = now();
        $upper = (clone $now)->addMinutes($window);

        $count = 0;
        Activity::query()
            ->whereNull('done_at')
            ->whereNull('reminder_enqueued_at')
            ->whereNotNull('due_at')
            ->whereBetween('due_at', [$now, $upper])
            ->orderBy('due_at')
            ->chunkById(200, function ($chunk) use (&$count, $now) {
                foreach ($chunk as $activity) {
                    $delayAt = optional($activity->due_at)->subMinutes(5);
                    $delayAt = $delayAt && $delayAt->greaterThan($now) ? $delayAt : $now;
                    SendActivityReminder::dispatch($activity->id)->delay($delayAt);
                    $activity->forceFill(['reminder_enqueued_at' => $now])->save();
                    $count++;
                }
            });

        $this->info("Enqueued {$count} reminders.");
        return self::SUCCESS;
    }
}


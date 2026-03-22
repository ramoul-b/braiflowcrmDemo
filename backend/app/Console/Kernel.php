<?php

namespace App\Console;

use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Console\Kernel as ConsoleKernel;

class Kernel extends ConsoleKernel
{
    /**
     * Define the application's command schedule.
     */
    protected function schedule(Schedule $schedule): void
    {
        // Run scheduler every minute via CRON: * * * * * php artisan schedule:run

        // Enqueue activity reminders every 5 minutes (looks ahead 60 minutes by default)
        $schedule->command('activities:reminders:enqueue --window=60')->everyFiveMinutes();

        // If you are not using a daemonized queue worker, you can uncomment the following
        // to process a small burst every minute. Prefer Supervisor or Horizon in production.
        // $schedule->command('queue:work --stop-when-empty')->everyMinute()->withoutOverlapping();

        // Automations v1: run active workflows hourly
        $schedule->command('workflows:run')->hourly();

        // Backups (enable via BACKUPS_ENABLED=true)
        if (env('BACKUPS_ENABLED', false)) {
            $schedule->command('ops:backup-db --out=./storage/app/backups --retain=7')->dailyAt('02:00');
            $schedule->command('ops:backup-storage --dir=./storage/app/public --out=./storage/app/backups --retain=7')->dailyAt('02:10');
        }

        // Ops health check hourly
        $schedule->command('ops:health-check')->hourly();

        // Purge expired client portal sessions hourly
        $schedule->command('portal:sessions:purge')->hourly();
    }

    /**
     * Register the commands for the application.
     */
    protected function commands(): void
    {
        $this->load(__DIR__.'/Commands');
    }
}

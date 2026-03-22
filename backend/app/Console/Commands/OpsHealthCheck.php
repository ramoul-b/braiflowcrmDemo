<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class OpsHealthCheck extends Command
{
    protected $signature = 'ops:health-check {--backups-dir=./storage/app/backups} {--backups-max-age=36} {--queue-threshold=100}';
    protected $description = 'Vérifications simples: fraicheur backups, backlog queue, failed jobs.';

    public function handle(): int
    {
        $ok = true;

        // Backups freshness
        $dir = base_path(trim((string) $this->option('backups-dir')));
        $maxHours = (int) $this->option('backups-max-age');
        $latest = $this->latestBackup($dir);
        if ($latest === null) {
            $msg = "OPS: Aucun backup trouvé dans {$dir}";
            Log::warning($msg);
            $this->warn($msg);
            $ok = false;
        } else {
            $ageH = (time() - $latest) / 3600;
            if ($ageH > $maxHours) {
                $msg = sprintf('OPS: Dernier backup trop ancien (%.1f h > %d h)', $ageH, $maxHours);
                Log::warning($msg);
                $this->warn($msg);
                $ok = false;
            } else {
                $this->info('Backups: OK');
            }
        }

        // Queue backlog / failed jobs
        try {
            $jobs = DB::table('jobs')->count();
        } catch (\Throwable) {
            $jobs = 0; // if queue not in DB driver
        }
        $failed = 0;
        try { $failed = DB::table('failed_jobs')->count(); } catch (\Throwable) {}
        $threshold = (int) $this->option('queue-threshold');
        if ($jobs > $threshold) {
            $msg = "OPS: Backlog queue élevé ({$jobs} > {$threshold})";
            Log::warning($msg);
            $this->warn($msg);
            $ok = false;
        } else {
            $this->info("Queue backlog: {$jobs}");
        }
        if ($failed > 0) {
            $msg = "OPS: {$failed} jobs en échec";
            Log::warning($msg);
            $this->warn($msg);
            $ok = false;
        }

        return $ok ? self::SUCCESS : self::FAILURE;
    }

    private function latestBackup(string $dir): ?int
    {
        $patterns = [
            rtrim($dir, '/').'/db-*.sql.gz',
            rtrim($dir, '/').'/storage-*.tar.gz',
        ];
        $mt = null;
        foreach ($patterns as $pat) {
            foreach (glob($pat) ?: [] as $f) {
                $t = @filemtime($f) ?: null;
                if ($t && ($mt === null || $t > $mt)) $mt = $t;
            }
        }
        return $mt;
    }
}

<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class OpsBackupDb extends Command
{
    protected $signature = 'ops:backup-db {--out=./storage/app/backups} {--retain=7}';
    protected $description = 'Backup MySQL database to a gzipped dump (uses mysqldump) with rotation';

    public function handle(): int
    {
        $host = config('database.connections.mysql.host');
        $db = config('database.connections.mysql.database');
        $user = config('database.connections.mysql.username');
        $pass = config('database.connections.mysql.password');
        $out = (string) $this->option('out');
        $retain = (int) $this->option('retain');

        if (! $host || ! $db || ! $user || ! $pass) {
            $this->error('Missing DB credentials in config.');
            return self::FAILURE;
        }

        $stamp = date('Ymd-His');
        @mkdir($out, 0775, true);
        $file = rtrim($out, '/')."/db-{$db}-{$stamp}.sql.gz";

        $cmd = [
            'bash','-lc',
            sprintf('mysqldump -h %s -u %s -p\"%s\" %s | gzip -9 > %s',
                escapeshellarg($host),
                escapeshellarg($user),
                addslashes($pass),
                escapeshellarg($db),
                escapeshellarg($file)
            ),
        ];
        $p = new Process($cmd, base_path());
        $p->setTimeout(3600);
        $p->run();
        if (! $p->isSuccessful()) {
            $this->error('Backup failed: '.$p->getErrorOutput());
            return self::FAILURE;
        }
        $this->info("Wrote {$file}");

        // Rotation
        $pattern = rtrim($out, '/')."/db-{$db}-*.sql.gz";
        $files = glob($pattern, GLOB_BRACE) ?: [];
        usort($files, fn($a,$b) => filemtime($b) <=> filemtime($a));
        if (count($files) > $retain) {
            foreach (array_slice($files, $retain) as $old) {
                @unlink($old);
            }
        }

        return self::SUCCESS;
    }
}

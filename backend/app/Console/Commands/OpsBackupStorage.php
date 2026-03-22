<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class OpsBackupStorage extends Command
{
    protected $signature = 'ops:backup-storage {--dir=./storage/app/public} {--out=./storage/app/backups} {--retain=7}';
    protected $description = 'Backup storage directory to a tar.gz archive with rotation';

    public function handle(): int
    {
        $dir = (string) $this->option('dir');
        $out = (string) $this->option('out');
        $retain = (int) $this->option('retain');

        if (! is_dir($dir)) {
            $this->error("Storage dir not found: {$dir}");
            return self::FAILURE;
        }
        @mkdir($out, 0775, true);
        $stamp = date('Ymd-His');
        $file = rtrim($out, '/')."/storage-{$stamp}.tar.gz";

        $cmd = ['bash','-lc', sprintf('tar -czf %s -C %s .', escapeshellarg($file), escapeshellarg($dir))];
        $p = new Process($cmd, base_path());
        $p->setTimeout(3600);
        $p->run();
        if (! $p->isSuccessful()) {
            $this->error('Backup failed: '.$p->getErrorOutput());
            return self::FAILURE;
        }
        $this->info("Wrote {$file}");

        $pattern = rtrim($out, '/')."/storage-*.tar.gz";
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

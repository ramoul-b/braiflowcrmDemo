<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;

class OpsRestoreDb extends Command
{
    protected $signature = 'ops:restore-db {file}';
    protected $description = 'Restore MySQL database from a gzipped dump (uses mysql)';

    public function handle(): int
    {
        $host = config('database.connections.mysql.host');
        $db = config('database.connections.mysql.database');
        $user = config('database.connections.mysql.username');
        $pass = config('database.connections.mysql.password');
        $file = (string) $this->argument('file');

        if (! is_file($file)) {
            $this->error("File not found: {$file}");
            return self::FAILURE;
        }
        if (! $host || ! $db || ! $user || ! $pass) {
            $this->error('Missing DB credentials in config.');
            return self::FAILURE;
        }
        $cmd = [
            'bash','-lc',
            sprintf('gunzip -c %s | mysql -h %s -u %s -p\"%s\" %s',
                escapeshellarg($file),
                escapeshellarg($host),
                escapeshellarg($user),
                addslashes($pass),
                escapeshellarg($db)
            ),
        ];
        $p = new Process($cmd, base_path());
        $p->setTimeout(3600);
        $p->run();
        if (! $p->isSuccessful()) {
            $this->error('Restore failed: '.$p->getErrorOutput());
            return self::FAILURE;
        }
        $this->info('Restore completed');
        return self::SUCCESS;
    }
}


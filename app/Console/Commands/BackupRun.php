<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupRun extends Command
{
    protected $signature = 'backup:run {--keep= : How many backups to keep (default from config)}';

    protected $description = 'Create a full backup (database dump + public files + .env) and prune old backups';

    public function handle(BackupService $backups): int
    {
        $result = $backups->create();

        if ($this->option('keep') !== null) {
            $backups->prune((int) $this->option('keep'));
        }

        $this->info("Backup created: {$result['filename']} (".$this->humanSize($result['size']).')');
        $this->line("Path: {$result['path']}");

        return self::SUCCESS;
    }

    private function humanSize(int $bytes): string
    {
        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 2).' MB';
        }
        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1).' KB';
        }

        return $bytes.' B';
    }
}

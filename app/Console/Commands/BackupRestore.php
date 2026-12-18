<?php

namespace App\Console\Commands;

use App\Services\BackupService;
use Illuminate\Console\Command;

class BackupRestore extends Command
{
    protected $signature = 'backup:restore
                            {filename : Backup zip filename, e.g. backup-20261218-220530.zip}
                            {--force-env : Also overwrite the current .env with the one from the backup}
                            {--force : Skip the confirmation prompt}';

    protected $description = 'Restore a backup (DESTRUCTIVE: replaces current database and public files)';

    public function handle(BackupService $backups): int
    {
        $filename = $this->argument('filename');

        try {
            $backups->pathFor($filename);
        } catch (\RuntimeException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->warn('This will REPLACE the current database and uploaded files with the contents of:');
        $this->line("  {$filename}");
        if ($this->option('force-env')) {
            $this->warn('The current .env will also be overwritten (--force-env).');
        }

        if (! $this->option('force') && ! $this->confirm('Are you sure you want to restore this backup?', false)) {
            $this->info('Restore cancelled. Nothing was changed.');

            return self::SUCCESS;
        }

        $backups->restore($filename, (bool) $this->option('force-env'));

        $this->info("Backup restored: {$filename}");
        $this->line('Tip: run `php artisan view:clear` and check the site.');

        return self::SUCCESS;
    }
}

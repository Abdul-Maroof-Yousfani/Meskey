<?php

namespace App\Console\Commands;

use App\Services\Backup\BackupService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class RunBackup extends Command
{
    protected $signature = 'backup:run';

    protected $description = 'Back up the database to Dropbox when a backup is due or was requested.';

    public function handle(): int
    {
        if (!Schema::hasTable('backup_logs')) {
            return self::SUCCESS; // migration not run yet
        }

        $log = app(BackupService::class)->runPending();

        if (!$log) {
            $this->info('No backup is due.');

            return self::SUCCESS;
        }

        $this->line("Backup #{$log->id}: {$log->status}" . ($log->error ? " - {$log->error}" : ''));

        return $log->status === 'success' ? self::SUCCESS : self::FAILURE;
    }
}

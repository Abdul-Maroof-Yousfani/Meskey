<?php

namespace App\Services\Backup;

use App\Models\BackupLog;
use App\Traits\DumpsDatabase;
use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use ZipArchive;

class BackupService
{
    use DumpsDatabase;

    public const MAX_TRIES = 3;
    private const RETRY_AFTER_MINUTES = 15;
    private const LOCK_SECONDS = 10800;

    public function __construct(private BackupSettings $settings, private DropboxService $dropbox)
    {
    }

    /** Called every minute. Runs a requested backup first, then the scheduled one when it is due. */
    public function runPending(): ?BackupLog
    {
        if (!$this->hasWork()) {
            return null;
        }

        // same lock as the manual ZIP download: never two dumps at once
        $lock = Cache::lock('db_backup_process_lock', self::LOCK_SECONDS);
        if (!$lock->get()) {
            return null;
        }

        try {
            // the lock is ours, so a row still "running" belongs to a process that died
            BackupLog::where('status', 'running')->update([
                'status' => 'failed',
                'finished_at' => now(),
                'error' => 'The backup was interrupted (server restarted or process stopped).',
            ]);

            $log = BackupLog::where('status', 'queued')->oldest('id')->first() ?? $this->newScheduledLog();

            return $log ? $this->run($log) : null;
        } finally {
            $lock->release();
        }
    }

    private function hasWork(): bool
    {
        return BackupLog::where('status', 'queued')->exists()
            || $this->nextDue() !== null
            || BackupLog::where('status', 'running')->where('started_at', '<', now()->subSeconds(self::LOCK_SECONDS))->exists();
    }

    /** Type and slot of the scheduled backup to run now. The ones after it run in the next minutes. */
    private function nextDue(): ?array
    {
        foreach (array_keys(BackupSettings::TYPES) as $type) {
            if ($slot = $this->dueSlot(now(), $type)) {
                return [$type, $slot];
            }
        }

        return null;
    }

    /** The slot to run now; null when not due, done, out of tries or waiting for the next try. */
    public function dueSlot(Carbon $now, string $type = 'daily'): ?Carbon
    {
        $slot = $this->settings->lastDue($now, $type);
        if (!$slot) {
            return null;
        }

        if (BackupLog::where('type', $type)->where('scheduled_for', $slot)->where('status', 'success')->exists()) {
            return null;
        }

        $failed = $this->failedTries($type, $slot, $now);
        if ($failed->count() >= self::MAX_TRIES
            || $failed->last()?->finished_at?->gt($now->copy()->subMinutes(self::RETRY_AFTER_MINUTES))) {
            return null;
        }

        return $slot;
    }

    /** Weekly and monthly get new tries every day until one succeeds. */
    private function failedTries(string $type, Carbon $slot, Carbon $now)
    {
        return BackupLog::where('type', $type)
            ->where('scheduled_for', $slot)
            ->where('status', 'failed')
            ->when($type !== 'daily', fn ($q) => $q->where('finished_at', '>=', $now->copy()->startOfDay()))
            ->orderBy('id')
            ->get();
    }

    private function newScheduledLog(): ?BackupLog
    {
        $due = $this->nextDue();

        return $due
            ? BackupLog::create(['type' => $due[0], 'status' => 'queued', 'scheduled_for' => $due[1]])
            : null;
    }

    private function run(BackupLog $log): BackupLog
    {
        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $log->update(['status' => 'running', 'started_at' => now()]);
        $zip = null;

        try {
            if ($missing = $this->settings->missing()) {
                throw new \RuntimeException('Backup settings are incomplete: ' . implode(', ', $missing));
            }

            $zip = $this->makeZip($log->type);
            $path = $this->dropbox->upload($zip, $this->settings->folder() . '/' . $log->type . '/' . basename($zip));

            $log->update([
                'status' => 'success',
                'finished_at' => now(),
                'file_name' => basename($zip),
                'file_size' => filesize($zip),
                'dropbox_path' => $path,
                'error' => null,
            ]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'finished_at' => now(), 'error' => mb_substr($e->getMessage(), 0, 1000)]);
            Log::error('Database backup failed: ' . $e->getMessage());
            $this->notifyFailure($log);
        } finally {
            if ($zip && file_exists($zip)) {
                @unlink($zip);
            }
        }

        // old backups are removed only after a new one is safely uploaded
        if ($log->status === 'success') {
            $this->prune($log->type);
        }

        return $log;
    }

    /** Dump + AES-256 password protected ZIP. Returns the ZIP path. */
    public function makeZip(string $type = 'manual'): string
    {
        $password = $this->settings->secret('backup_zip_password');
        if ($password === '') {
            throw new \RuntimeException('ZIP password is not set.');
        }

        // sub folder: the manual download clears old files in app/backups after 30 minutes
        $dir = storage_path('app/backups/auto');
        if (!is_dir($dir) && !@mkdir($dir, 0750, true) && !is_dir($dir)) {
            throw new \RuntimeException('Cannot create the backup folder on the server.');
        }
        foreach (glob($dir . '/*') ?: [] as $old) {
            @unlink($old); // left over from an interrupted run
        }

        $config = config('database.connections.' . config('database.default'));
        $this->checkDiskSpace($dir, $config['database']);

        $name = preg_replace('/[^A-Za-z0-9_-]/', '_', $config['database']) . "_{$type}_backup_" . now()->format('Y-m-d_H-i-s');
        $sql = "{$dir}/{$name}.sql";
        $zipPath = "{$dir}/{$name}.zip";

        try {
            if (!$this->dumpDatabase($config, $sql) || !$this->dumpIsComplete($sql)) {
                throw new \RuntimeException('The database dump is empty or incomplete.');
            }

            $zip = new ZipArchive();
            if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true
                || !$zip->addFile($sql, "{$name}.sql")
                || !$zip->setEncryptionName("{$name}.sql", ZipArchive::EM_AES_256, $password)
                || !$zip->close()) {
                throw new \RuntimeException('Cannot create the password protected ZIP file.');
            }
        } catch (\Throwable $e) {
            @unlink($zipPath);
            throw $e;
        } finally {
            @unlink($sql);
        }

        return $zipPath;
    }

    /** Both dump methods write a closing line; without it the dump was cut short. */
    private function dumpIsComplete(string $file): bool
    {
        clearstatcache(true, $file);
        if (!is_file($file) || filesize($file) === 0) {
            return false;
        }
        $handle = fopen($file, 'rb');
        fseek($handle, -min(1024, filesize($file)), SEEK_END);
        $tail = stream_get_contents($handle);
        fclose($handle);

        return str_contains($tail, '-- Dump completed') || str_ends_with(rtrim($tail), 'SET FOREIGN_KEY_CHECKS=1;');
    }

    private function checkDiskSpace(string $dir, string $database): void
    {
        $bytes = (int) (DB::selectOne(
            'select sum(data_length + index_length) as bytes from information_schema.tables where table_schema = ?',
            [$database]
        )->bytes ?? 0);
        $free = @disk_free_space($dir);

        if ($free !== false && $free < $bytes * 1.5 + 100 * 1024 * 1024) {
            throw new \RuntimeException('Not enough free disk space on the server to create the backup.');
        }
    }

    /** Keeps the newest N of each type. Touches only files this system uploaded. */
    private function prune(string $type): void
    {
        $keep = $this->settings->keep($type);
        if ($keep === null) {
            return; // this type is never deleted
        }

        $old = BackupLog::where('type', $type)
            ->where('status', 'success')
            ->whereNull('remote_deleted_at')
            ->whereNotNull('dropbox_path')
            ->orderByDesc('id')
            ->get()
            ->slice($keep);

        foreach ($old as $log) {
            try {
                $this->dropbox->delete($log->dropbox_path);
                $log->update(['remote_deleted_at' => now()]);
            } catch (\Throwable $e) {
                Log::warning('Old backup could not be deleted from Dropbox: ' . $e->getMessage());
            }
        }
    }

    /** Email after the last try of a scheduled backup, or at once for a manual one. */
    private function notifyFailure(BackupLog $log): void
    {
        $email = $this->settings->get('backup_notify_email');
        if ($email === '') {
            return;
        }
        if ($log->type !== 'manual') {
            if ($this->failedTries($log->type, $log->scheduled_for, now())->count() < self::MAX_TRIES) {
                return;
            }
        }

        try {
            Mail::raw(
                "The database backup failed.\n\nType: {$log->type}\nTime: {$log->finished_at}\nReason: {$log->error}",
                fn ($message) => $message->to($email)->subject(config('app.name') . ': database backup failed')
            );
        } catch (\Throwable $e) {
            Log::warning('Backup failure email could not be sent: ' . $e->getMessage());
        }
    }
}

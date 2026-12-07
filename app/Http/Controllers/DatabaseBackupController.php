<?php

namespace App\Http\Controllers;

use App\Traits\DumpsDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use ZipArchive;

class DatabaseBackupController extends Controller
{
    use DumpsDatabase;

    /** Show progress while the browser requests the generated backup. */
    public function downloadDatabaseZip(Request $request)
    {
        if (!$this->isAuthorized($request)) {
            abort(403, 'Unauthorized access. Please log in as Super Admin or provide a valid backup secret token (?token=...).');
        }

        return view('management.acl.backup.download-progress', [
            'downloadUrl' => route('database.download-zip.file', $request->only(['token', 'secret', 'key'])),
            'dashboardUrl' => route('home'),
        ]);
    }

    /** Generate and return the live database backup ZIP. */
    public function downloadDatabaseZipFile(Request $request)
    {
        // Browser users should open /download-database-zip for the progress page.
        // Automated clients can POST to this endpoint with the configured backup secret.

        // 1. Authorization check for live production safety
        if (!$this->isAuthorized($request)) {
            abort(403, 'Unauthorized access. Please log in as Super Admin or provide a valid backup secret token (?token=...).');
        }

        // 2. Concurrency lock to shield the live server from simultaneous heavy dumps
        $lock = Cache::lock('db_backup_process_lock', 600);
        if (!$lock->get()) {
            return response()->json([
                'status' => 'busy',
                'message' => 'Another backup process is currently in progress. Please wait a few moments and try again.',
            ], 429)->header('Retry-After', '5');
        }

        // Increase limits safely for background streaming
        @set_time_limit(600);
        @ini_set('memory_limit', '512M');

        $backupDir = storage_path('app/backups');
        if (!file_exists($backupDir)) {
            @mkdir($backupDir, 0755, true);
        }

        // Clean up stale backup files older than 30 minutes from aborted connections
        $this->cleanupOldBackups($backupDir);

        // Pre-flight disk space check (ensure at least 100MB free disk space)
        $freeDisk = @disk_free_space($backupDir);
        if ($freeDisk !== false && $freeDisk < 100 * 1024 * 1024) {
            $lock->release();
            return response()->json([
                'status' => 'error',
                'message' => 'Insufficient server disk space to safely generate database backup.',
            ], 507);
        }

        $dbConnection = config('database.default', 'mysql');
        $dbConfig = config("database.connections.{$dbConnection}");

        $database = $dbConfig['database'] ?? 'database';
        $timestamp = date('Y-m-d_H-i-s');
        $sqlFileName = "{$database}_{$timestamp}.sql";
        $zipFileName = "{$database}_{$timestamp}.zip";

        $sqlPath = $backupDir . DIRECTORY_SEPARATOR . $sqlFileName;
        $zipPath = $backupDir . DIRECTORY_SEPARATOR . $zipFileName;

        try {
            // Step 1: Dump database to SQL file using non-blocking, consistent snapshot read
            $dumpSuccess = $this->dumpDatabase($dbConfig, $sqlPath);

            if (!$dumpSuccess || !file_exists($sqlPath) || filesize($sqlPath) === 0) {
                throw new \Exception("Database dump could not be completed or the generated file is empty.");
            }

            // Step 2: Compress SQL into a ZIP archive
            if (!class_exists('ZipArchive')) {
                throw new \Exception("PHP ZipArchive extension is not enabled on this server.");
            }

            $zip = new ZipArchive();
            $zipStatus = $zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE);
            if ($zipStatus !== true) {
                throw new \Exception("Failed to initialize ZIP archive (code {$zipStatus}).");
            }

            $zip->addFile($sqlPath, $sqlFileName);
            $zip->close();

            // Immediately delete the uncompressed SQL file to free disk space
            if (file_exists($sqlPath)) {
                @unlink($sqlPath);
            }

            // Clear any stray cleanable output buffers to guarantee binary archive integrity
            while (ob_get_level() > 0) {
                $obStatus = ob_get_status();
                if (!empty($obStatus) && isset($obStatus['flags']) && !($obStatus['flags'] & PHP_OUTPUT_HANDLER_CLEANABLE)) {
                    break;
                }
                if (!@ob_end_clean()) {
                    break;
                }
            }

            // Release lock before streaming file to client
            $lock->release();

            // Step 3: Stream download to client and delete zip file automatically after sending
            return response()->download($zipPath, $zipFileName, [
                'Content-Type' => 'application/zip',
                'Content-Disposition' => 'attachment; filename="' . $zipFileName . '"',
                'Cache-Control' => 'no-cache, no-store, must-revalidate',
                'Pragma' => 'no-cache',
                'Expires' => '0',
            ])->deleteFileAfterSend(true);

        } catch (\Throwable $e) {
            $lock->release();

            Log::error("Live database backup failed: " . $e->getMessage(), [
                'exception' => $e,
            ]);

            if (file_exists($sqlPath)) {
                @unlink($sqlPath);
            }
            if (file_exists($zipPath)) {
                @unlink($zipPath);
            }

            return response()->json([
                'status' => 'error',
                'message' => 'Failed to generate live database backup: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Check authorization before allowing live database backup download.
     *
     * @param Request $request
     * @return bool
     */
    protected function isAuthorized(Request $request): bool
    {
        // 1. Local environment permits direct access for development
        if (app()->isLocal()) {
            return true;
        }

        // 2. Secret token check via query param (?token=... or ?secret=... or ?key=...) or header (X-Backup-Secret)
        $configuredSecret = env('DB_BACKUP_SECRET');
        if (!empty($configuredSecret)) {
            $providedSecret = $request->input('token')
                ?? $request->input('secret')
                ?? $request->input('key')
                ?? $request->header('X-Backup-Secret');

            if (!empty($providedSecret) && hash_equals((string) $configuredSecret, (string) $providedSecret)) {
                return true;
            }
        }

        // 3. Authenticated session check
        if (auth()->check()) {
            $user = auth()->user();
            if ($user->user_type === 'super-admin') {
                return true;
            }
            if (method_exists($user, 'hasRole') && ($user->hasRole('Admin') || $user->hasRole('Super Admin') || $user->hasRole('super-admin'))) {
                return true;
            }
        }

        return false;
    }

    /**
     * Clean up backup files older than 30 minutes in the backup directory.
     *
     * @param string $backupDir
     * @return void
     */
    protected function cleanupOldBackups(string $backupDir): void
    {
        try {
            $files = glob($backupDir . DIRECTORY_SEPARATOR . '*.*');
            $now = time();
            foreach ($files as $file) {
                if (is_file($file) && ($now - filemtime($file) > 1800)) {
                    @unlink($file);
                }
            }
        } catch (\Throwable $e) {
            // Silently ignore cleanup issues
        }
    }
}

<?php

namespace App\Http\Controllers;

use App\Services\Backup\BackupSettings;
use App\Traits\DumpsDatabase;
use GuzzleHttp\Client;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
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

    /** Machine-readable export endpoint protected by DB_BACKUP_SECRET. */
    public function downloadDatabaseZipForLivePull(Request $request)
    {
        $secret = (string) config('services.live_database_backup.remote_secret');
        $provided = (string) $request->header('X-Backup-Secret', '');
        abort_unless($secret !== '' && $provided !== '' && hash_equals($secret, $provided), 403, 'Invalid backup secret.');

        return $this->downloadDatabaseZipFile($request);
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

    /** Replace the local database with the SQL dump inside an uploaded ZIP. */
    public function restoreDatabaseZip(Request $request)
    {
        abort_unless(app()->isLocal(), 404);
        abort_unless(BackupSettings::canManage(), 403, 'You do not have permission to update the local database.');

        if (!$this->isAuthorized($request)) {
            abort(403, 'Unauthorized access.');
        }

        $validated = $request->validate([
            'backup_zip' => 'required|file|mimes:zip|max:1048576',
            'confirmation' => 'required|in:REPLACE DATABASE',
        ]);

        return $this->restoreUploadedZip($request, $validated['backup_zip']);
    }

    private function restoreUploadedZip(Request $request, UploadedFile $uploadedZip)
    {
        $lock = Cache::lock('db_backup_process_lock', 10800);
        if (!$lock->get()) {
            return $this->restoreResponse($request, false, 'A database backup or restore is already running. Please wait and try again.', 429);
        }

        @set_time_limit(0);
        @ini_set('memory_limit', '512M');

        $restoreDir = storage_path('app/restore-' . bin2hex(random_bytes(12)));
        $zip = null;
        $safetyPath = null;
        $importStarted = false;

        try {
            if (!class_exists(ZipArchive::class)) {
                throw new \RuntimeException('The PHP ZipArchive extension is not enabled.');
            }
            if (!@mkdir($restoreDir, 0700, true) && !is_dir($restoreDir)) {
                throw new \RuntimeException('Could not create a temporary restore directory.');
            }

            $zip = new ZipArchive();
            if ($zip->open($uploadedZip->getRealPath()) !== true) {
                throw new \RuntimeException('The uploaded file is not a valid ZIP archive.');
            }

            $sqlEntries = [];
            for ($index = 0; $index < $zip->numFiles; $index++) {
                $entry = $zip->statIndex($index);
                if (!$entry || !str_ends_with(strtolower($entry['name']), '.sql')) {
                    continue;
                }
                if (basename($entry['name']) !== $entry['name'] || str_starts_with($entry['name'], '.')) {
                    throw new \RuntimeException('The ZIP must contain a SQL file in its root directory.');
                }
                $sqlEntries[] = $entry;
            }

            if (count($sqlEntries) !== 1) {
                throw new \RuntimeException('The ZIP must contain exactly one SQL dump in its root directory.');
            }

            $sqlEntry = $sqlEntries[0];
            if (($sqlEntry['size'] ?? 0) < 1 || $sqlEntry['size'] > 10737418240) {
                throw new \RuntimeException('The SQL dump is empty or exceeds the 10 GB restore limit.');
            }
            if (!$zip->extractTo($restoreDir, [$sqlEntry['name']])) {
                throw new \RuntimeException('Could not extract the SQL dump from the ZIP archive.');
            }
            $zip->close();
            $zip = null;

            $sqlPath = $restoreDir . DIRECTORY_SEPARATOR . $sqlEntry['name'];
            if (!is_file($sqlPath) || filesize($sqlPath) !== $sqlEntry['size']) {
                throw new \RuntimeException('The extracted SQL dump is incomplete.');
            }

            $header = file_get_contents($sqlPath, false, null, 0, 8192);
            if ($header === false || !preg_match('/MySQL dump|MariaDB dump|Live Database Backup|phpMyAdmin SQL Dump/i', $header)) {
                throw new \RuntimeException('The ZIP does not appear to contain a supported database backup.');
            }

            $dbConfig = config('database.connections.' . config('database.default'));
            if (($dbConfig['driver'] ?? null) !== 'mysql') {
                throw new \RuntimeException('Local ZIP restore currently supports MySQL databases only.');
            }

            $databaseSize = (int) (DB::selectOne(
                'select sum(data_length + index_length) as bytes from information_schema.tables where table_schema = ?',
                [$dbConfig['database']]
            )->bytes ?? 0);
            $freeSpace = @disk_free_space($restoreDir);
            if ($freeSpace !== false && $freeSpace < $databaseSize * 1.5 + 104857600) {
                throw new \RuntimeException('Not enough disk space to create a safety copy before replacing the database.');
            }

            $safetyDir = storage_path('app/backups/restore-safety');
            if (!is_dir($safetyDir) && !@mkdir($safetyDir, 0750, true) && !is_dir($safetyDir)) {
                throw new \RuntimeException('Could not create the private pre-restore safety folder.');
            }
            $safetyPath = $safetyDir . DIRECTORY_SEPARATOR . 'before_restore_' . now()->format('Y-m-d_H-i-s') . '_' . bin2hex(random_bytes(3)) . '.sql';
            if (!$this->dumpDatabase($dbConfig, $safetyPath) || !is_file($safetyPath) || filesize($safetyPath) === 0) {
                throw new \RuntimeException('Could not create a safety copy, so the existing database was not changed.');
            }

            $sqlPath = $this->prependExistingObjectsCleanup($sqlPath, $restoreDir);
            $importStarted = true;
            $this->importSqlFile($sqlPath, $dbConfig, $restoreDir);

            return $this->restoreResponse($request, true, 'Database replaced successfully. Pre-restore safety copy: ' . $safetyPath);
        } catch (\Throwable $e) {
            Log::error('Local database restore failed: ' . $e->getMessage(), ['exception' => $e]);
            if ($importStarted && $safetyPath && is_file($safetyPath)) {
                try {
                    $rollbackPath = $this->prependExistingObjectsCleanup($safetyPath, $restoreDir);
                    $this->importSqlFile($rollbackPath, $dbConfig, $restoreDir);
                    Log::warning('The pre-restore safety copy was re-imported after the uploaded restore failed.');
                } catch (\Throwable $rollbackError) {
                    Log::critical('Automatic database restore rollback failed: ' . $rollbackError->getMessage(), [
                        'safety_copy' => $safetyPath,
                        'exception' => $rollbackError,
                    ]);
                }
            } elseif ($safetyPath && is_file($safetyPath)) {
                @unlink($safetyPath);
            }

            $message = 'Database restore failed: ' . $e->getMessage();
            if ($safetyPath && is_file($safetyPath)) {
                $message .= ' Pre-restore safety copy: ' . $safetyPath;
            }

            return $this->restoreResponse($request, false, $message, 422);
        } finally {
            if ($zip instanceof ZipArchive) {
                $zip->close();
            }
            $lock->release();
            $this->removeRestoreDirectory($restoreDir);
        }
    }

    /** Pull the live ZIP on the server and run it through the guarded local restore flow. */
    public function updateDatabaseFromLive(Request $request)
    {
        abort_unless(app()->isLocal(), 404);
        abort_unless(BackupSettings::canManage(), 403, 'You do not have permission to update the local database.');

        $request->validate(['confirmation' => 'required|in:REPLACE DATABASE']);
        $secret = (string) config('services.live_database_backup.secret');
        $url = (string) config('services.live_database_backup.url');
        $caBundle = $this->locateLiveBackupCaBundle();
        if ($secret === '' || $url === '') {
            return $this->restoreResponse($request, false, 'Configure LIVE_DB_BACKUP_SECRET and LIVE_DATABASE_BACKUP_URL in the local .env file.', 503);
        }
        if (strtolower((string) parse_url($url, PHP_URL_SCHEME)) !== 'https') {
            return $this->restoreResponse($request, false, 'The live backup URL must use HTTPS.', 503);
        }
        if (!$caBundle) {
            return $this->restoreResponse($request, false, 'PHP could not find a trusted CA bundle. Set LIVE_DATABASE_CA_BUNDLE in the local .env file.', 503);
        }

        $zipPath = tempnam(storage_path('app'), 'live-database-');
        if ($zipPath === false) {
            return $this->restoreResponse($request, false, 'Could not create a temporary live-backup file.', 500);
        }

        @set_time_limit(0);

        try {
            $client = new Client();
            $response = $client->request('GET', $url, [
                'headers' => [
                    'Accept' => 'application/zip',
                    'X-Backup-Secret' => $secret,
                ],
                'verify' => $caBundle,
                'sink' => $zipPath,
                'connect_timeout' => 15,
                'timeout' => 0,
                'allow_redirects' => false,
                'http_errors' => false,
                'on_headers' => static function ($response) {
                    $length = (int) $response->getHeaderLine('Content-Length');
                    if ($length > 1073741824) {
                        throw new \RuntimeException('The live backup is larger than the 1 GB pull limit.');
                    }
                },
                'progress' => static function ($downloadTotal, $downloadedTotal) {
                    if ($downloadedTotal > 1073741824) {
                        throw new \RuntimeException('The live backup exceeded the 1 GB pull limit.');
                    }
                },
            ]);

            $contentType = strtolower($response->getHeaderLine('Content-Type'));
            if ($response->getStatusCode() !== 200 || !str_starts_with($contentType, 'application/zip')) {
                $message = $response->getStatusCode() === 403
                    ? 'The live server rejected the backup request. Verify DB_BACKUP_SECRET matches LIVE_DB_BACKUP_SECRET.'
                    : 'The live server did not return a ZIP backup (HTTP ' . $response->getStatusCode() . ').';
                return $this->restoreResponse($request, false, $message, 502);
            }
            if (!is_file($zipPath) || filesize($zipPath) === 0) {
                return $this->restoreResponse($request, false, 'The live server returned an empty backup ZIP.', 502);
            }

            $uploadedZip = new UploadedFile($zipPath, 'live-database-backup.zip', 'application/zip', UPLOAD_ERR_OK, true);
            return $this->restoreUploadedZip($request, $uploadedZip);
        } catch (\Throwable $e) {
            Log::error('Live database pull failed: ' . $e->getMessage(), ['exception' => $e]);

            return $this->restoreResponse($request, false, 'Could not update from the live database: ' . $e->getMessage(), 502);
        } finally {
            @unlink($zipPath);
        }
    }

    private function importSqlFile(string $sqlPath, array $dbConfig, string $restoreDir): void
    {
        $mysqlPath = $this->locateMysqlBinary();
        if (!$mysqlPath) {
            throw new \RuntimeException('Could not find mysql.exe. Set MYSQL_PATH or add the MySQL client to PATH.');
        }

        $defaultsPath = $restoreDir . DIRECTORY_SEPARATOR . 'mysql-client.cnf';
        $escapeOption = static fn ($value) => str_replace(
            ["\\", '"', "\r", "\n"],
            ["\\\\", '\\"', '\\r', '\\n'],
            (string) $value
        );
        $defaults = "[client]\n" .
            'host="' . $escapeOption($dbConfig['host'] ?? '127.0.0.1') . "\"\n" .
            'port="' . $escapeOption($dbConfig['port'] ?? '3306') . "\"\n" .
            'user="' . $escapeOption($dbConfig['username'] ?? 'root') . "\"\n" .
            'password="' . $escapeOption($dbConfig['password'] ?? '') . "\"\n";
        if (file_put_contents($defaultsPath, $defaults, LOCK_EX) === false) {
            throw new \RuntimeException('Could not create temporary MySQL client settings.');
        }
        @chmod($defaultsPath, 0600);

        $input = fopen($sqlPath, 'rb');
        $stdout = fopen($restoreDir . DIRECTORY_SEPARATOR . 'mysql-stdout.log', 'wb');
        $stderr = fopen($restoreDir . DIRECTORY_SEPARATOR . 'mysql-stderr.log', 'wb');
        if (!$input || !$stdout || !$stderr) {
            throw new \RuntimeException('Could not open temporary files for database restore.');
        }

        $command = [
            $mysqlPath,
            '--defaults-extra-file=' . $defaultsPath,
            '--default-character-set=utf8mb4',
            (string) ($dbConfig['database'] ?? ''),
        ];
        $process = proc_open($command, [0 => $input, 1 => $stdout, 2 => $stderr], $pipes, null, null, ['bypass_shell' => true]);
        fclose($input);
        fclose($stdout);
        fclose($stderr);

        if (!is_resource($process)) {
            throw new \RuntimeException('Could not start the MySQL client.');
        }

        $exitCode = proc_close($process);
        if ($exitCode !== 0) {
            $details = trim((string) file_get_contents($restoreDir . DIRECTORY_SEPARATOR . 'mysql-stderr.log'));
            throw new \RuntimeException('MySQL rejected the backup' . ($details !== '' ? ': ' . mb_substr($details, -1500) : '.'));
        }
    }

    private function prependExistingObjectsCleanup(string $sqlPath, string $restoreDir): string
    {
        $objects = DB::select('SHOW FULL TABLES');
        $views = [];
        $tables = [];

        foreach ($objects as $object) {
            $values = array_values((array) $object);
            $name = (string) ($values[0] ?? '');
            $type = strtoupper((string) ($values[1] ?? 'BASE TABLE'));
            if ($name === '') {
                continue;
            }
            $quotedName = '`' . str_replace('`', '``', $name) . '`';
            if ($type === 'VIEW') {
                $views[] = $quotedName;
            } else {
                $tables[] = $quotedName;
            }
        }

        $combinedPath = $restoreDir . DIRECTORY_SEPARATOR . 'restore.sql';
        $output = fopen($combinedPath, 'wb');
        if (!$output) {
            throw new \RuntimeException('Could not prepare the database replacement script.');
        }

        fwrite($output, "SET FOREIGN_KEY_CHECKS=0;\n");
        foreach ($views as $view) {
            fwrite($output, "DROP VIEW IF EXISTS {$view};\n");
        }
        foreach ($tables as $table) {
            fwrite($output, "DROP TABLE IF EXISTS {$table};\n");
        }

        $input = fopen($sqlPath, 'rb');
        if (!$input) {
            fclose($output);
            throw new \RuntimeException('Could not read the extracted SQL dump.');
        }
        stream_copy_to_stream($input, $output);
        fclose($input);
        fclose($output);

        return $combinedPath;
    }

    private function locateMysqlBinary(): ?string
    {
        $customPath = env('MYSQL_PATH');
        if ($customPath && is_file($customPath)) {
            return $customPath;
        }

        // Prefer the client shipped with the running server, so client and server versions match
        // (e.g. a MariaDB client cannot log in to MySQL 8 with caching_sha2_password).
        try {
            $baseDir = (string) (DB::selectOne('SELECT @@basedir AS b')->b ?? '');
            if ($baseDir !== '') {
                foreach (['mysql.exe', 'mysql'] as $binary) {
                    $candidate = rtrim($baseDir, '/\\') . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . $binary;
                    if (is_file($candidate)) {
                        return $candidate;
                    }
                }
            }
        } catch (\Throwable $e) {
            // fall through to the other lookups
        }

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            $where = @shell_exec('where mysql.exe 2>NUL');
            foreach (array_filter(array_map('trim', explode("\n", (string) $where))) as $path) {
                if (is_file($path)) {
                    return $path;
                }
            }
            // XAMPP layout: <root>/php/php.exe next to <root>/mysql/bin/mysql.exe (any drive)
            // (PHP_BINARY may be php.exe or apache's httpd.exe; htdocs/<project> also sits under the root)
            $roots = array_filter([
                PHP_BINARY ? dirname(PHP_BINARY, 2) : null,
                PHP_BINARY ? dirname(PHP_BINARY, 3) : null,
                dirname(base_path(), 2),
            ]);
            foreach (array_unique($roots) as $root) {
                $sibling = $root . DIRECTORY_SEPARATOR . 'mysql' . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'mysql.exe';
                if (is_file($sibling)) {
                    return $sibling;
                }
            }

            $patterns = [];
            foreach (['C', 'D', 'E', 'F'] as $drive) {
                $patterns[] = "{$drive}:/xampp/mysql/bin/mysql.exe";
                $patterns[] = "{$drive}:/wamp64/bin/mysql/*/bin/mysql.exe";
                $patterns[] = "{$drive}:/laragon/bin/mysql/*/bin/mysql.exe";
            }
            $patterns[] = 'C:/Program Files/MySQL/MySQL Server */bin/mysql.exe';
            $patterns[] = 'C:/Program Files/MariaDB */bin/mysql.exe';
            foreach ($patterns as $pattern) {
                $matches = glob($pattern) ?: [];
                rsort($matches);
                if ($matches) {
                    return $matches[0];
                }
            }
        } else {
            $path = trim((string) @shell_exec('which mysql 2>/dev/null'));
            if ($path !== '' && is_file($path)) {
                return $path;
            }
        }

        return null;
    }

    private function locateLiveBackupCaBundle(): ?string
    {
        $candidates = [
            config('services.live_database_backup.ca_bundle'),
            ini_get('curl.cainfo'),
            ini_get('openssl.cafile'),
            base_path('vendor/composer/ca-bundle/res/cacert.pem'),
        ];

        if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
            foreach (['D:/wamp64/apps/phpmyadmin*/vendor/composer/ca-bundle/res/cacert.pem', 'C:/wamp64/apps/phpmyadmin*/vendor/composer/ca-bundle/res/cacert.pem'] as $pattern) {
                $matches = glob($pattern) ?: [];
                rsort($matches);
                $candidates = array_merge($candidates, $matches);
            }
        }

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && is_file($candidate) && is_readable($candidate)) {
                return $candidate;
            }
        }

        return null;
    }

    private function restoreResponse(Request $request, bool $success, string $message, int $status = 200)
    {
        if ($request->expectsJson()) {
            return response()->json(['success' => $success, 'message' => $message], $status);
        }

        return $success
            ? redirect()->route('database-backup.index')->with('status', $message)
            : back()->withErrors(['backup_zip' => $message]);
    }

    private function removeRestoreDirectory(string $directory): void
    {
        if (!is_dir($directory)) {
            return;
        }
        foreach (new \FilesystemIterator($directory) as $item) {
            $item->isDir() ? $this->removeRestoreDirectory($item->getPathname()) : @unlink($item->getPathname());
        }
        @rmdir($directory);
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
        $configuredSecret = config('services.live_database_backup.remote_secret') ?: env('DB_BACKUP_SECRET');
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

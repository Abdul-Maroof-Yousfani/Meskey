<?php

namespace App\Http\Controllers\Acl;

use App\Http\Controllers\Controller;
use App\Models\BackupLog;
use App\Services\Backup\BackupSettings;
use App\Services\Backup\DropboxService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class BackupController extends Controller
{
    public function __construct()
    {
        $this->middleware(function ($request, $next) {
            // view only: page and list. Every other action needs the manage permission.
            $allowed = in_array($request->route()->getActionMethod(), ['index', 'getList'], true)
                ? BackupSettings::canView()
                : BackupSettings::canManage();
            abort_unless($allowed, 403, 'You do not have permission to do this.');
            abort_unless(Schema::hasTable('backup_logs'), 503, 'Please run the migrations first.');

            return $next($request);
        });
    }

    public function index(BackupSettings $settings, DropboxService $dropbox)
    {
        return view('management.acl.backup.index', [
            'settings' => $settings,
            'canManage' => BackupSettings::canManage(),
            'missing' => $settings->missing(),
            'authorizeUrl' => $settings->has('dropbox_app_key') ? $dropbox->authorizeUrl() : null,
            'liveUpdateConfigured' => (string) config('services.live_database_backup.secret') !== '',
        ]);
    }

    public function getList(Request $request)
    {
        $logs = BackupLog::with('requester:id,name')
            ->when($request->filled('search'), function ($q) use ($request) {
                $term = '%' . $request->search . '%';
                $q->where(fn ($sq) => $sq->where('file_name', 'like', $term)->orWhere('status', 'like', $term)->orWhere('type', 'like', $term));
            })
            ->latest('id')
            ->paginate(request('per_page', 25));

        return view('management.acl.backup.getList', ['logs' => $logs, 'canManage' => BackupSettings::canManage()]);
    }

    /** Only queues it: the scheduler runs it within a minute, so the browser does not wait. */
    public function run(BackupSettings $settings): JsonResponse
    {
        if ($missing = $settings->missing()) {
            return $this->fail('Backup settings are incomplete: ' . implode(', ', $missing));
        }

        $queued = Cache::lock('db_backup_queue_lock', 10)->get(function () {
            if (BackupLog::whereIn('status', ['queued', 'running'])->exists()) {
                return false;
            }
            BackupLog::create(['type' => 'manual', 'status' => 'queued', 'requested_by' => auth()->user()->id]);

            return true;
        });

        return $queued
            ? response()->json(['success' => 'Backup requested. It will start within a minute.'])
            : $this->fail('A backup is already waiting or running.');
    }

    public function test(BackupSettings $settings, DropboxService $dropbox): JsonResponse
    {
        if ($missing = array_diff($settings->missing(), ['backup_zip_password'])) {
            return $this->fail('Backup settings are incomplete: ' . implode(', ', $missing));
        }

        try {
            $dropbox->test();
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }

        return response()->json(['success' => 'Dropbox is connected and files can be uploaded.']);
    }

    /** The browser downloads straight from Dropbox, the file does not pass through this server. */
    public function download(BackupLog $backupLog, DropboxService $dropbox): JsonResponse
    {
        if (!$backupLog->downloadable()) {
            return $this->fail('This backup is not available in Dropbox.');
        }

        try {
            $url = $dropbox->temporaryLink($backupLog->dropbox_path);
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }

        Log::info("Database backup {$backupLog->file_name} downloaded by user " . auth()->user()->id);

        return response()->json(['success' => 'Download started.', 'url' => $url]);
    }

    public function connect(Request $request, BackupSettings $settings, DropboxService $dropbox): JsonResponse
    {
        $request->validate(['code' => 'required|string|max:500']);

        if (!$settings->has('dropbox_app_key') || !$settings->has('dropbox_app_secret')) {
            return $this->fail('Save the Dropbox App Key and App Secret first.');
        }

        try {
            $settings->saveRefreshToken($dropbox->refreshTokenFromCode($request->code));
        } catch (\Throwable $e) {
            return $this->fail($e->getMessage());
        }

        return response()->json(['success' => 'Dropbox connected.']);
    }

    public function disconnect(BackupSettings $settings, DropboxService $dropbox): JsonResponse
    {
        if (BackupLog::whereIn('status', ['queued', 'running'])->exists()) {
            return $this->fail('A backup is waiting or running. Please disconnect after it finishes.');
        }

        $message = 'Dropbox disconnected. The automatic backup is now off.';
        try {
            $dropbox->revoke();
        } catch (\Throwable $e) {
            // still forget the token here, e.g. when it was already cancelled at Dropbox
            Log::warning('Dropbox access could not be revoked: ' . $e->getMessage());
            $message .= ' Access could not be cancelled at Dropbox, please check Connected apps in the Dropbox account.';
        }
        $settings->disconnect();

        return response()->json(['success' => $message]);
    }

    private function fail(string $message): JsonResponse
    {
        return response()->json(['message' => $message], 422);
    }
}

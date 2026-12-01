{{--
    Database backup list - MOBILE card (sirf < 768px; desktop par table).
    getList.blade.php isay $logs ke loop me include karta hai.
    Styling: mobile-ui.css section 6 (tkc-*) + Database Backup section (bk-*).
    Table me column / action badle to yahan bhi badlo.
--}}
@php
    $statusClass = ['success' => 'is-completed', 'failed' => 'is-rejected', 'queued' => 'is-pending'][$log->status] ?? '';
    $typeClass = ['daily' => '', 'weekly' => 'is-auto', 'monthly' => 'is-inner', 'manual' => 'is-warn'][$log->type] ?? '';
@endphp

<div class="tkc bk-card">
    <div class="tkc-main">
        <div class="tkc-top">
            <div class="tkc-no">{{ ($log->started_at ?? $log->created_at)->format('d M Y, h:i A') }}</div>
            <span class="tkc-qc {{ $statusClass }}">{{ ucfirst($log->status) }}</span>
        </div>

        <div class="tkc-tags">
            <span class="tkc-tag {{ $typeClass }}">{{ ucfirst($log->type) }}</span>
            @if ($log->requester)
                <span class="tkc-tag"><i class="ft-user"></i>{{ $log->requester->name }}</span>
            @endif
        </div>

        <div class="tkc-grid">
            <div>
                <span class="tkc-label">Size</span>
                <span class="tkc-val">{{ $log->file_size ? number_format($log->file_size / 1048576, 2) . ' MB' : '--' }}</span>
            </div>
            <div>
                <span class="tkc-label">Time Taken</span>
                <span class="tkc-val">{{ $log->started_at && $log->finished_at ? $log->started_at->diffInSeconds($log->finished_at) . ' sec' : '--' }}</span>
            </div>
            @if ($log->file_name)
                <div class="bk-full">
                    <span class="tkc-label">File</span>
                    <span class="tkc-val">{{ $log->file_name }}</span>
                </div>
            @endif
            @if ($log->error || $log->remote_deleted_at || $log->dropbox_path)
                <div class="bk-full">
                    <span class="tkc-label">Details</span>
                    @if ($log->error)
                        <span class="tkc-val text-danger">{{ $log->error }}</span>
                    @elseif ($log->remote_deleted_at)
                        <span class="tkc-val">Removed from Dropbox on {{ $log->remote_deleted_at->format('d-m-Y') }}</span>
                    @else
                        <span class="tkc-val">{{ $log->dropbox_path }}</span>
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if ($canManage && $log->downloadable())
        <div class="tkc-actions">
            <button type="button" class="tkc-btn backup-download" data-url="{{ route('database-backup.download', $log->id) }}">
                <i class="ft-download"></i><span>Download</span>
            </button>
        </div>
    @endif
</div>

@php
    $typeBadges = ['daily' => 'primary', 'weekly' => 'info', 'monthly' => 'success', 'manual' => 'secondary'];
    $badges = ['success' => 'success', 'failed' => 'danger', 'running' => 'info', 'queued' => 'warning'];
@endphp
{{-- ===== MOBILE: cards (wahi $logs) - mobile-ui.css section 6 ===== --}}
<div class="tkc-list">
    @forelse ($logs as $log)
        @include('management.acl.backup.partials.mobile-card', ['log' => $log])
    @empty
        <div class="tkc-empty">
            <i class="ft-inbox"></i>
            No backups yet
        </div>
    @endforelse
</div>

{{-- ===== DESKTOP: table (mobile par chhupa; pagination dono par) ===== --}}
<div class="tk-table-wrap">
<table class="table m-0">
    <thead>
        <tr>
            <th>Date</th>
            <th>Type</th>
            <th>Status</th>
            <th>File</th>
            <th>Size</th>
            <th>Time Taken</th>
            <th>Details</th>
            @if ($canManage)
                <th>Action</th>
            @endif
        </tr>
    </thead>
    <tbody>
        @forelse ($logs as $log)
            <tr>
                <td>{{ ($log->started_at ?? $log->created_at)->format('d-m-Y h:i A') }}</td>
                <td>
                    <span class="badge badge-{{ $typeBadges[$log->type] ?? 'secondary' }}">{{ ucfirst($log->type) }}</span>
                    @if ($log->requester)
                        <br><small>{{ $log->requester->name }}</small>
                    @endif
                </td>
                <td><span class="badge badge-{{ $badges[$log->status] ?? 'secondary' }}">{{ ucfirst($log->status) }}</span></td>
                <td>{{ $log->file_name ?? '--' }}</td>
                <td>{{ $log->file_size ? number_format($log->file_size / 1048576, 2) . ' MB' : '--' }}</td>
                <td>{{ $log->started_at && $log->finished_at ? $log->started_at->diffInSeconds($log->finished_at) . ' sec' : '--' }}</td>
                <td>
                    @if ($log->error)
                        <span class="text-danger">{{ $log->error }}</span>
                    @elseif ($log->remote_deleted_at)
                        Removed from Dropbox on {{ $log->remote_deleted_at->format('d-m-Y') }}
                    @else
                        {{ $log->dropbox_path ?? '--' }}
                    @endif
                </td>
                @if ($canManage)
                <td>
                    @if ($log->downloadable())
                        <button type="button" class="btn btn-sm btn-outline-primary mb-0 backup-download" title="Download from Dropbox"
                            data-url="{{ route('database-backup.download', $log->id) }}"><i class="ft-download"></i></button>
                    @else
                        --
                    @endif
                </td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="{{ $canManage ? 8 : 7 }}" class="text-center text-muted py-4">No backups yet.</td>
            </tr>
        @endforelse
    </tbody>
</table>
</div>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $logs->links() }}
    </div>
</div>

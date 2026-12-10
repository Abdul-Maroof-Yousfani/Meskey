<style>
    .ls-table{margin:0}
    .ls-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .ls-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .ls-table tbody tr{transition:background .15s}
    .ls-table tbody tr:hover{background:#f8faff}
    .ls-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .ls-muted{font-size:11.5px;color:#94a3b8}
    .ls-buyer{display:flex;align-items:center;gap:10px}
    .ls-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .ls-name{font-weight:600;color:#1e293b}
    .ls-ship{white-space:nowrap}
    .ls-ship i{color:#94a3b8;margin-right:4px}
    .ls-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .ls-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .ls-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .ls-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .ls-pill.pending{background:#fff6e5;color:#d97706}
    .ls-pill.approved{background:#e7f8f1;color:#059669}
    .ls-pill.rejected{background:#fdecec;color:#dc2626}
    .ls-pill.reverted{background:#e8f4fd;color:#0284c7}
    .ls-act{display:inline-flex;gap:6px}
    .ls-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .ls-act a i{font-size:15px}
    .ls-act .v{background:#eef1fe;color:#4a6cf7}.ls-act .v:hover{background:#dfe5fd}
    .ls-act .e{background:#e7f8f1;color:#059669}.ls-act .e:hover{background:#d3f2e5}
    .ls-act .d{background:#fdecec;color:#dc2626}.ls-act .d:hover{background:#fbdada}
    .ls-empty{padding:50px 0;text-align:center}
    .ls-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .ls-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .ls-empty p{color:#94a3b8;margin:0}
    .ls-truck{display:inline-flex;align-items:center;gap:6px;background:#f1f5f9;color:#334155;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:700;white-space:nowrap}
    .ls-pill.accept{background:#e7f8f1;color:#059669}
    .ls-pill.reject{background:#fdecec;color:#dc2626}
    .ls-pill.none{background:#f1f5f9;color:#64748b}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table ls-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="14%">Ticket</th>
            <th width="11%">Truck</th>
            <th width="18%">Customer</th>
            <th width="18%">Commodity</th>
            <th width="13%" class="text-right">Bags / Weight</th>
            <th width="10%">Dispatch QC</th>
            <th width="12%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($LoadingSlips as $key => $loadingSlip)
            @php
                $customerName = $loadingSlip->customer ?? 'N/A';
                $dispatchQc = $loadingSlip->loadingProgramItem->exportDispatchQc;
                if ($dispatchQc) {
                    $isEditedAfterRejection = $dispatchQc->status === 'reject' && $loadingSlip->logs->where('dispatch_qc_id', $dispatchQc->id)->isNotEmpty();
                    if ($dispatchQc->status === 'accept') {
                        [$qcLabel, $qcPill] = ['Accepted', 'accept'];
                    } elseif ($dispatchQc->status === 'reject' && $isEditedAfterRejection) {
                        [$qcLabel, $qcPill] = ['Pending', 'pending'];
                    } elseif ($dispatchQc->status === 'reject') {
                        [$qcLabel, $qcPill] = ['Rejected', 'reject'];
                    } else {
                        [$qcLabel, $qcPill] = [ucfirst($dispatchQc->status), 'none'];
                    }
                } else {
                    [$qcLabel, $qcPill] = ['Pending', 'pending'];
                }
            @endphp
            <tr>
                <td class="text-muted">{{ ($LoadingSlips->firstItem() ?? 1) + $key }}</td>
                <td>
                    <div class="ls-ref">{{ $loadingSlip->loadingProgramItem->transaction_number ?? 'N/A' }}</div>
                    <div class="ls-muted">{{ $loadingSlip->created_at->format('d M Y, h:i A') }}</div>
                </td>
                <td><span class="ls-truck"><i class="ft-truck"></i>{{ $loadingSlip->loadingProgramItem->truck_number ?? 'N/A' }}</span></td>
                <td>
                    <div class="ls-buyer">
                        <div class="ls-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                        <div class="ls-name" title="{{ $customerName }}">{{ Str::limit($customerName, 28) }}</div>
                    </div>
                </td>
                <td title="{{ $loadingSlip->commodity }}">{{ Str::limit($loadingSlip->commodity ?? 'N/A', 30) }}</td>
                <td class="text-right">
                    <div><span class="ls-num">{{ number_format((float) $loadingSlip->no_of_bags) }}</span> <span class="ls-muted">Bags</span></div>
                    <div><span class="ls-num">{{ number_format((float) $loadingSlip->kilogram, 2) }}</span> <span class="ls-muted">KG</span></div>
                </td>
                <td><span class="ls-pill {{ $qcPill }}">{{ $qcLabel }}</span></td>
                <td class="text-center">
                    <div class="ls-act">
                        <a class="v" title="View"
                            onclick="openModal(this,'{{ route('export-loading-slip.show', $loadingSlip->id) }}','View Export Loading Slip', true)">
                            <i class="ft-eye"></i>
                        </a>
                        @if ($loadingSlip->canBeEdited())
                            <a class="e" title="Edit"
                                onclick="openModal(this,'{{ route('export-loading-slip.edit', $loadingSlip->id) }}','Edit Export Loading Slip', false)">
                                <i class="ft-edit-2"></i>
                            </a>
                            <a class="d" title="Delete"
                                onclick="deletemodal('{{ route('export-loading-slip.destroy', $loadingSlip->id) }}', '{{ route('get.export-loading-slip') }}')">
                                <i class="ft-trash-2"></i>
                            </a>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">
                    <div class="ls-empty">
                        <div class="ic"><i class="ft-file-text"></i></div>
                        <h6>No Export Loading Slip records found</h6>
                        <p>Try a different search, or create a new loading slip.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $LoadingSlips->links() }}
    </div>
</div>

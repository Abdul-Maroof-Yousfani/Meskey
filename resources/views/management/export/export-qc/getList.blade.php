<style>
    .qc-table{margin:0}
    .qc-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .qc-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .qc-table tbody tr{transition:background .15s}
    .qc-table tbody tr:hover{background:#f8faff}
    .qc-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .qc-muted{font-size:11.5px;color:#94a3b8}
    .qc-buyer{display:flex;align-items:center;gap:10px}
    .qc-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .qc-name{font-weight:600;color:#1e293b}
    .qc-ship{white-space:nowrap}
    .qc-ship i{color:#94a3b8;margin-right:4px}
    .qc-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .qc-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .qc-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .qc-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .qc-pill.pending{background:#fff6e5;color:#d97706}
    .qc-pill.approved{background:#e7f8f1;color:#059669}
    .qc-pill.rejected{background:#fdecec;color:#dc2626}
    .qc-pill.reverted{background:#e8f4fd;color:#0284c7}
    .qc-act{display:inline-flex;gap:6px}
    .qc-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .qc-act a i{font-size:15px}
    .qc-act .v{background:#eef1fe;color:#4a6cf7}.qc-act .v:hover{background:#dfe5fd}
    .qc-act .e{background:#e7f8f1;color:#059669}.qc-act .e:hover{background:#d3f2e5}
    .qc-act .d{background:#fdecec;color:#dc2626}.qc-act .d:hover{background:#fbdada}
    .qc-empty{padding:50px 0;text-align:center}
    .qc-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .qc-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .qc-empty p{color:#94a3b8;margin:0}
    .qc-truck{display:inline-flex;align-items:center;gap:6px;background:#f1f5f9;color:#334155;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:700;white-space:nowrap}
    .qc-pill.accept{background:#e7f8f1;color:#059669}
    .qc-pill.reject{background:#fdecec;color:#dc2626}
    .qc-pill.none{background:#f1f5f9;color:#64748b}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table qc-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="13%">Ticket</th>
            <th width="10%">Truck</th>
            <th width="17%">Customer</th>
            <th width="15%">Commodity</th>
            <th width="13%">Delivery Order</th>
            <th width="9%">QC Status</th>
            <th width="10%">Approval</th>
            <th width="7%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($ExportQcs as $key => $exportQc)
            @php
                $item = $exportQc->loadingProgramItem;
                $customerName = $exportQc->customer ?? 'N/A';
                $doRefs = $item?->deliveryOrders?->pluck('reference_no')->filter()->unique() ?? collect();
                if ($doRefs->isEmpty() && $item?->exportLoadingProgram) {
                    $doRefs = $item->exportLoadingProgram->deliveryOrders
                        ->when($item->delivery_order_id, fn($c) => $c->where('id', $item->delivery_order_id))
                        ->pluck('reference_no')->filter()->unique();
                }
                $isAccept = $exportQc->status === 'accept';
            @endphp
            <tr>
                <td class="text-muted">{{ ($ExportQcs->firstItem() ?? 1) + $key }}</td>
                <td>
                    <div class="qc-ref">{{ $item->transaction_number ?? 'N/A' }}</div>
                    <div class="qc-muted">{{ $exportQc->created_at->format('d M Y, h:i A') }}</div>
                </td>
                <td><span class="qc-truck"><i class="ft-truck"></i>{{ $item->truck_number ?? 'N/A' }}</span></td>
                <td>
                    <div class="qc-buyer">
                        <div class="qc-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                        <div class="qc-name" title="{{ $customerName }}">{{ Str::limit($customerName, 28) }}</div>
                    </div>
                </td>
                <td title="{{ $exportQc->commodity }}">{{ Str::limit($exportQc->commodity ?? 'N/A', 30) }}</td>
                <td>
                    @forelse ($doRefs as $ref)
                        <span class="qc-tag" style="margin:0 4px 4px 0;font-size:11.5px;padding:2px 8px">{{ $ref }}</span>
                    @empty
                        <span class="text-muted">-</span>
                    @endforelse
                </td>
                <td>
                    <span class="qc-pill {{ $isAccept ? 'accept' : 'reject' }}">{{ $isAccept ? 'Accepted' : 'Rejected' }}</span>
                </td>
                <td>
                    @if ($exportQc->status === 'reject')
                        @php
                            $apprStatus = strtolower((string) ($exportQc->am_approval_status ?? 'pending'));
                            $apprPill = in_array($apprStatus, ['approved', 'rejected', 'reverted']) ? $apprStatus : 'pending';
                        @endphp
                        <span class="qc-pill {{ $apprPill }}">{{ ucfirst($apprStatus) }}</span>
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </td>
                <td class="text-center">
                    <div class="qc-act">
                        <a class="v" title="View"
                            onclick="openModal(this,'{{ route('export-qc.show', $exportQc->id) }}','View Export QC', true)">
                            <i class="ft-eye"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9">
                    <div class="qc-empty">
                        <div class="ic"><i class="ft-clipboard"></i></div>
                        <h6>No Export QC records found</h6>
                        <p>Try a different search or status, or create a new export QC.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $ExportQcs->links() }}
    </div>
</div>

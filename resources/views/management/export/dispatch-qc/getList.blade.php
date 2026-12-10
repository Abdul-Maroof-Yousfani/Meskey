<style>
    .dq-table{margin:0}
    .dq-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .dq-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .dq-table tbody tr{transition:background .15s}
    .dq-table tbody tr:hover{background:#f8faff}
    .dq-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .dq-muted{font-size:11.5px;color:#94a3b8}
    .dq-buyer{display:flex;align-items:center;gap:10px}
    .dq-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .dq-name{font-weight:600;color:#1e293b}
    .dq-ship{white-space:nowrap}
    .dq-ship i{color:#94a3b8;margin-right:4px}
    .dq-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .dq-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .dq-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .dq-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .dq-pill.pending{background:#fff6e5;color:#d97706}
    .dq-pill.approved{background:#e7f8f1;color:#059669}
    .dq-pill.rejected{background:#fdecec;color:#dc2626}
    .dq-pill.reverted{background:#e8f4fd;color:#0284c7}
    .dq-act{display:inline-flex;gap:6px}
    .dq-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .dq-act a i{font-size:15px}
    .dq-act .v{background:#eef1fe;color:#4a6cf7}.dq-act .v:hover{background:#dfe5fd}
    .dq-act .e{background:#e7f8f1;color:#059669}.dq-act .e:hover{background:#d3f2e5}
    .dq-act .d{background:#fdecec;color:#dc2626}.dq-act .d:hover{background:#fbdada}
    .dq-empty{padding:50px 0;text-align:center}
    .dq-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .dq-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .dq-empty p{color:#94a3b8;margin:0}
    .dq-truck{display:inline-flex;align-items:center;gap:6px;background:#f1f5f9;color:#334155;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:700;white-space:nowrap}
    .dq-pill.accept{background:#e7f8f1;color:#059669}
    .dq-pill.reject{background:#fdecec;color:#dc2626}
    .dq-pill.none{background:#f1f5f9;color:#64748b}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table dq-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="14%">Ticket</th>
            <th width="11%">Truck</th>
            <th width="19%">Customer</th>
            <th width="18%">Commodity</th>
            <th width="14%">Delivery Order</th>
            <th width="10%">QC Status</th>
            <th width="10%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($DispatchQcs as $key => $dispatchQc)
            @php
                $item = $dispatchQc->loadingProgramItem;
                $customerName = $dispatchQc->customer ?? 'N/A';
                $program = $item?->exportLoadingProgram;
                $doRefs = $program
                    ? $program->deliveryOrders
                        ->when($item->delivery_order_id, fn($c) => $c->where('id', $item->delivery_order_id))
                        ->pluck('reference_no')->filter()->unique()
                    : collect();
                if ($doRefs->isEmpty() && $program?->deliveryOrder) {
                    $doRefs = collect([$program->deliveryOrder->reference_no])->filter();
                }
                $isAccept = $dispatchQc->status === 'accept';
            @endphp
            <tr>
                <td class="text-muted">{{ ($DispatchQcs->firstItem() ?? 1) + $key }}</td>
                <td>
                    <div class="dq-ref">{{ $item->transaction_number ?? 'N/A' }}</div>
                    <div class="dq-muted">{{ $dispatchQc->created_at->format('d M Y, h:i A') }}</div>
                </td>
                <td><span class="dq-truck"><i class="ft-truck"></i>{{ $item->truck_number ?? 'N/A' }}</span></td>
                <td>
                    <div class="dq-buyer">
                        <div class="dq-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                        <div class="dq-name" title="{{ $customerName }}">{{ Str::limit($customerName, 28) }}</div>
                    </div>
                </td>
                <td title="{{ $dispatchQc->commodity }}">{{ Str::limit($dispatchQc->commodity ?? 'N/A', 30) }}</td>
                <td>
                    @forelse ($doRefs as $ref)
                        <span class="dq-tag" style="margin:0 4px 4px 0;font-size:11.5px;padding:2px 8px">{{ $ref }}</span>
                    @empty
                        <span class="text-muted">-</span>
                    @endforelse
                </td>
                <td>
                    <span class="dq-pill {{ $isAccept ? 'accept' : 'reject' }}">{{ $isAccept ? 'Accepted' : ucfirst($dispatchQc->status === 'reject' ? 'Rejected' : $dispatchQc->status) }}</span>
                </td>
                <td class="text-center">
                    <div class="dq-act">
                        <a class="v" title="View"
                            onclick="openModal(this,'{{ route('export-dispatch-qc.show', $dispatchQc->id) }}','View Export Dispatch QC', true)">
                            <i class="ft-eye"></i>
                        </a>
                        @if ($dispatchQc->status !== 'accept')
                            <a class="e" title="Edit"
                                onclick="openModal(this,'{{ route('export-dispatch-qc.edit', $dispatchQc->id) }}','Edit Export Dispatch QC')">
                                <i class="ft-edit-2"></i>
                            </a>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">
                    <div class="dq-empty">
                        <div class="ic"><i class="ft-clipboard"></i></div>
                        <h6>No Export Dispatch QC records found</h6>
                        <p>Try a different search or status, or create a new dispatch QC.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $DispatchQcs->links() }}
    </div>
</div>

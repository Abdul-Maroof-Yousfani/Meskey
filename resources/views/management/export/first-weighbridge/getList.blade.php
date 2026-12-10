<style>
    .fw-table{margin:0}
    .fw-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .fw-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .fw-table tbody tr{transition:background .15s}
    .fw-table tbody tr:hover{background:#f8faff}
    .fw-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .fw-muted{font-size:11.5px;color:#94a3b8}
    .fw-buyer{display:flex;align-items:center;gap:10px}
    .fw-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .fw-name{font-weight:600;color:#1e293b}
    .fw-ship{white-space:nowrap}
    .fw-ship i{color:#94a3b8;margin-right:4px}
    .fw-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .fw-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .fw-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .fw-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .fw-pill.pending{background:#fff6e5;color:#d97706}
    .fw-pill.approved{background:#e7f8f1;color:#059669}
    .fw-pill.rejected{background:#fdecec;color:#dc2626}
    .fw-pill.reverted{background:#e8f4fd;color:#0284c7}
    .fw-act{display:inline-flex;gap:6px}
    .fw-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .fw-act a i{font-size:15px}
    .fw-act .v{background:#eef1fe;color:#4a6cf7}.fw-act .v:hover{background:#dfe5fd}
    .fw-act .e{background:#e7f8f1;color:#059669}.fw-act .e:hover{background:#d3f2e5}
    .fw-act .d{background:#fdecec;color:#dc2626}.fw-act .d:hover{background:#fbdada}
    .fw-empty{padding:50px 0;text-align:center}
    .fw-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .fw-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .fw-empty p{color:#94a3b8;margin:0}
    .fw-truck{display:inline-flex;align-items:center;gap:6px;background:#f1f5f9;color:#334155;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:700;white-space:nowrap}
    .fw-pill.accept{background:#e7f8f1;color:#059669}
    .fw-pill.reject{background:#fdecec;color:#dc2626}
    .fw-pill.none{background:#f1f5f9;color:#64748b}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table fw-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="14%">Ticket</th>
            <th width="11%">Truck</th>
            <th width="15%">Order</th>
            <th width="18%">Buyer</th>
            <th width="18%">Commodity</th>
            <th width="12%" class="text-right">Weight (KG)</th>
            <th width="8%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($FirstWeighbridges as $key => $firstWeighbridge)
            @php
                $ticket = $firstWeighbridge->loadingProgramItem;
                $deliveryOrder = $ticket->exportLoadingProgram?->deliveryOrders?->where('am_approval_status', 'approved')->first()
                    ?? (($ticket->exportLoadingProgram?->deliveryOrder && $ticket->exportLoadingProgram->deliveryOrder->am_approval_status === 'approved')
                        ? $ticket->exportLoadingProgram->deliveryOrder
                        : null)
                    ?? $ticket->deliveryOrders->where('type', 'export_order')->where('am_approval_status', 'approved')->first();
                $exportOrder = $deliveryOrder?->exportOrder
                    ?? $ticket->exportOrders->where('am_approval_status', 'approved')->first()
                    ?? $ticket->exportLoadingProgram?->exportOrders?->where('am_approval_status', 'approved')->first()
                    ?? $ticket->exportLoadingProgram?->exportOrder;
                $buyerName = $deliveryOrder?->customer?->name ?? 'N/A';
                $commodity = $deliveryOrder?->exportOrder?->product?->name ?? $exportOrder?->product?->name ?? 'N/A';
            @endphp
            <tr>
                <td class="text-muted">{{ ($FirstWeighbridges->firstItem() ?? 1) + $key }}</td>
                <td>
                    <div class="fw-ref">{{ $ticket->transaction_number ?? 'N/A' }}</div>
                    <div class="fw-muted">{{ $firstWeighbridge->created_at->format('d M Y, h:i A') }}</div>
                </td>
                <td><span class="fw-truck"><i class="ft-truck"></i>{{ $ticket->truck_number ?? 'N/A' }}</span></td>
                <td>
                    <div class="fw-name">{{ $deliveryOrder?->reference_no ?? '-' }}</div>
                    <div class="fw-muted">{{ $exportOrder?->voucher_no ? 'EO: ' . $exportOrder->voucher_no : '' }}</div>
                </td>
                <td>
                    <div class="fw-buyer">
                        <div class="fw-av">{{ strtoupper(mb_substr($buyerName, 0, 1)) }}</div>
                        <div class="fw-name" title="{{ $buyerName }}">{{ Str::limit($buyerName, 28) }}</div>
                    </div>
                </td>
                <td title="{{ $commodity }}">{{ Str::limit($commodity, 30) }}</td>
                <td class="text-right">
                    @if ($firstWeighbridge->first_weight !== null)
                        <span class="fw-num">{{ number_format((float) $firstWeighbridge->first_weight, 2) }}</span>
                        <span class="fw-muted">KG</span>
                    @else
                        <span class="text-muted">N/A</span>
                    @endif
                </td>
                <td class="text-center">
                    <div class="fw-act">
                        <a class="v" title="View"
                            onclick="openModal(this,'{{ route('export-first-weighbridge.edit', $firstWeighbridge->id) }}','View Export First Weighbridge', true)">
                            <i class="ft-eye"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">
                    <div class="fw-empty">
                        <div class="ic"><i class="ft-truck"></i></div>
                        <h6>No Export First Weighbridges found</h6>
                        <p>Try a different search, or create a new first weighbridge.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $FirstWeighbridges->links() }}
    </div>
</div>

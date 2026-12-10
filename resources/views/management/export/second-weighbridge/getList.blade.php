<style>
    .sw-table{margin:0}
    .sw-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .sw-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .sw-table tbody tr{transition:background .15s}
    .sw-table tbody tr:hover{background:#f8faff}
    .sw-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .sw-muted{font-size:11.5px;color:#94a3b8}
    .sw-buyer{display:flex;align-items:center;gap:10px}
    .sw-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .sw-name{font-weight:600;color:#1e293b}
    .sw-ship{white-space:nowrap}
    .sw-ship i{color:#94a3b8;margin-right:4px}
    .sw-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .sw-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .sw-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .sw-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .sw-pill.pending{background:#fff6e5;color:#d97706}
    .sw-pill.approved{background:#e7f8f1;color:#059669}
    .sw-pill.rejected{background:#fdecec;color:#dc2626}
    .sw-pill.reverted{background:#e8f4fd;color:#0284c7}
    .sw-act{display:inline-flex;gap:6px}
    .sw-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .sw-act a i{font-size:15px}
    .sw-act .v{background:#eef1fe;color:#4a6cf7}.sw-act .v:hover{background:#dfe5fd}
    .sw-act .e{background:#e7f8f1;color:#059669}.sw-act .e:hover{background:#d3f2e5}
    .sw-act .d{background:#fdecec;color:#dc2626}.sw-act .d:hover{background:#fbdada}
    .sw-empty{padding:50px 0;text-align:center}
    .sw-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .sw-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .sw-empty p{color:#94a3b8;margin:0}
    .sw-truck{display:inline-flex;align-items:center;gap:6px;background:#f1f5f9;color:#334155;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:700;white-space:nowrap}
    .sw-pill.accept{background:#e7f8f1;color:#059669}
    .sw-pill.reject{background:#fdecec;color:#dc2626}
    .sw-pill.none{background:#f1f5f9;color:#64748b}
    .sw-w{display:flex;justify-content:flex-end;gap:8px;font-size:12px;white-space:nowrap;color:#64748b}
    .sw-w b{color:#1e293b;font-weight:600}
    .sw-net{display:inline-block;margin-top:3px;background:#e7f8f1;color:#059669;border-radius:6px;padding:2px 8px;font-weight:700;font-size:12.5px;white-space:nowrap}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table sw-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="13%">Ticket</th>
            <th width="11%">Truck</th>
            <th width="15%">Order</th>
            <th width="17%">Customer</th>
            <th width="16%">Commodity</th>
            <th width="16%" class="text-right">Weights (KG)</th>
            <th width="8%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($SecondWeighbridges as $key => $secondWeighbridge)
            @php
                $slip = $secondWeighbridge->loadingSlip;
                $ticket = $slip?->loadingProgramItem;
                $customerName = $slip->customer ?? 'N/A';
                $do = $slip?->deliveryOrder;
            @endphp
            <tr>
                <td class="text-muted">{{ ($SecondWeighbridges->firstItem() ?? 1) + $key }}</td>
                <td>
                    <div class="sw-ref">{{ $ticket->transaction_number ?? 'N/A' }}</div>
                    <div class="sw-muted">{{ $secondWeighbridge->created_at->format('d M Y, h:i A') }}</div>
                </td>
                <td><span class="sw-truck"><i class="ft-truck"></i>{{ $ticket->truck_number ?? 'N/A' }}</span></td>
                <td>
                    <div class="sw-name">{{ $do?->reference_no ?? '-' }}</div>
                    <div class="sw-muted">{{ $do?->exportOrder?->voucher_no ? 'EO: ' . $do->exportOrder->voucher_no : '' }}</div>
                </td>
                <td>
                    <div class="sw-buyer">
                        <div class="sw-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                        <div class="sw-name" title="{{ $customerName }}">{{ Str::limit($customerName, 28) }}</div>
                    </div>
                </td>
                <td title="{{ $slip->commodity ?? '' }}">{{ Str::limit($slip->commodity ?? 'N/A', 30) }}</td>
                <td class="text-right">
                    <div class="sw-w"><span>1st</span><b>{{ $secondWeighbridge->first_weight !== null ? number_format((float) $secondWeighbridge->first_weight, 2) : '-' }}</b></div>
                    <div class="sw-w"><span>2nd</span><b>{{ $secondWeighbridge->second_weight !== null ? number_format((float) $secondWeighbridge->second_weight, 2) : '-' }}</b></div>
                    <span class="sw-net">Net {{ $secondWeighbridge->net_weight !== null ? number_format((float) $secondWeighbridge->net_weight, 2) : 'N/A' }}</span>
                </td>
                <td class="text-center">
                    <div class="sw-act">
                        <a class="v" title="View"
                            onclick="openModal(this,'{{ route('export-second-weighbridge.edit', $secondWeighbridge->id) }}','View Export Second Weighbridge', true)">
                            <i class="ft-eye"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">
                    <div class="sw-empty">
                        <div class="ic"><i class="ft-truck"></i></div>
                        <h6>No Export Second Weighbridges found</h6>
                        <p>Try a different search, or create a new second weighbridge.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $SecondWeighbridges->links() }}
    </div>
</div>

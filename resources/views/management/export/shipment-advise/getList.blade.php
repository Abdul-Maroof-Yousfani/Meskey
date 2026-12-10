<style>
    .sa-table{margin:0}
    .sa-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .sa-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .sa-table tbody tr{transition:background .15s}
    .sa-table tbody tr:hover{background:#f8faff}
    .sa-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .sa-muted{font-size:11.5px;color:#94a3b8}
    .sa-buyer{display:flex;align-items:center;gap:10px}
    .sa-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .sa-name{font-weight:600;color:#1e293b}
    .sa-ship{white-space:nowrap}
    .sa-ship i{color:#94a3b8;margin-right:4px}
    .sa-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .sa-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .sa-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .sa-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .sa-pill.pending{background:#fff6e5;color:#d97706}
    .sa-pill.approved{background:#e7f8f1;color:#059669}
    .sa-pill.rejected{background:#fdecec;color:#dc2626}
    .sa-pill.reverted{background:#e8f4fd;color:#0284c7}
    .sa-act{display:inline-flex;gap:6px}
    .sa-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .sa-act a i{font-size:15px}
    .sa-act .v{background:#eef1fe;color:#4a6cf7}.sa-act .v:hover{background:#dfe5fd}
    .sa-act .e{background:#e7f8f1;color:#059669}.sa-act .e:hover{background:#d3f2e5}
    .sa-act .d{background:#fdecec;color:#dc2626}.sa-act .d:hover{background:#fbdada}
    .sa-empty{padding:50px 0;text-align:center}
    .sa-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .sa-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .sa-empty p{color:#94a3b8;margin:0}
    .sa-flag{display:inline-block;margin-top:4px;border-radius:20px;padding:2px 9px;font-size:11px;font-weight:600}
    .sa-flag.cancel{background:#fdecec;color:#dc2626}
    .sa-flag.cont{background:#eef1fe;color:#4a6cf7}
    .sa-act .g{background:#e7f8f1;color:#059669}.sa-act .g:hover{background:#d3f2e5}
    .sa-chip{display:inline-block;border-radius:6px;padding:2px 8px;font-size:11.5px;font-weight:600;margin:0 4px 4px 0;background:#f1f5f9;color:#334155}
    .sa-amt{font-weight:700;color:#1e293b;white-space:nowrap;font-size:14px}
    .sa-cur{font-size:11px;color:#94a3b8;font-weight:700;margin-right:3px}
    .sa-act .c{background:#f1f5f9;color:#475569}.sa-act .c:hover{background:#e2e8f0}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table sa-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="18%">Packing List</th>
            <th width="20%">Export Order</th>
            <th width="28%">Customer</th>
            <th width="14%" class="text-right">Qty (MT)</th>
            <th width="12%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($shipmentAdvises as $key => $shipmentAdvise)
            @php
                $computedPreview = $shipmentAdvise->computed_preview ?? [];
                $customerName = !empty($computedPreview['buyer_block']) ? strtok($computedPreview['buyer_block'], "\n") : 'N/A';
                $eo = optional($shipmentAdvise->commercialInvoice)->exportOrder
                    ?? optional(optional($shipmentAdvise->packingList)->commercialInvoice)->exportOrder;
                $ci = $shipmentAdvise->commercialInvoice ?? optional($shipmentAdvise->packingList)->commercialInvoice;
            @endphp
            <tr>
                <td class="text-muted">{{ $shipmentAdvises->firstItem() + $key }}</td>
                <td>
                    <div class="sa-ref">PL-{{ str_pad($shipmentAdvise->packing_list_id, 4, '0', STR_PAD_LEFT) }}</div>
                    <div class="sa-muted">{{ $shipmentAdvise->created_at ? $shipmentAdvise->created_at->format('d M Y') : 'N/A' }}</div>
                </td>
                <td>
                    <div class="sa-name">{{ $eo->voucher_no ?? 'N/A' }}</div>
                    @if ($ci)
                        <div class="sa-muted">Invoice: {{ $ci->invoice_no ?? $ci->commercial_invoice_no }}</div>
                    @endif
                </td>
                <td>
                    <div class="sa-buyer">
                        <div class="sa-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                        <div class="sa-name" title="{{ $customerName }}">{{ Str::limit($customerName, 34) }}</div>
                    </div>
                </td>
                <td class="text-right">
                    <span class="sa-amt">{{ number_format((float) ($computedPreview['total_quantity_mt'] ?? 0), 3) }}</span>
                    <span class="sa-muted">MT</span>
                </td>
                <td class="text-center">
                    <div class="sa-act">
                        <a class="v" title="View"
                            onclick="openModal(this,'{{ route('shipment-advise.show', $shipmentAdvise->id) }}','Show Shipment Advice',true,'95%')">
                            <i class="ft-eye"></i>
                        </a>
                        <a class="g" title="Print"
                            onclick="openModal(this,'{{ route('shipment-advise.show', $shipmentAdvise->id) }}?print=1','Print Shipment Advice',true,'95%')">
                            <i class="ft-printer"></i>
                        </a>
                        {{-- Delete: same rule as before (creator, pending or reverted) --}}
                        @if (auth()->user()->id == $shipmentAdvise->created_by)
                            @if ($shipmentAdvise->am_approval_status === 'pending' || $shipmentAdvise->am_approval_status === 'reverted')
                                <a class="d" title="Delete"
                                    onclick="deletemodal('{{ route('shipment-advise.destroy', $shipmentAdvise->id) }}','{{ route('get.shipment-advise') }}')">
                                    <i class="ft-trash-2"></i>
                                </a>
                            @endif
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="6">
                    <div class="sa-empty">
                        <div class="ic"><i class="ft-send"></i></div>
                        <h6>No shipment advises found</h6>
                        <p>Try a different search, or create a new shipment advise.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $shipmentAdvises->links() }}
    </div>
</div>

<style>
    .pl-table{margin:0}
    .pl-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .pl-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .pl-table tbody tr{transition:background .15s}
    .pl-table tbody tr:hover{background:#f8faff}
    .pl-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .pl-muted{font-size:11.5px;color:#94a3b8}
    .pl-buyer{display:flex;align-items:center;gap:10px}
    .pl-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .pl-name{font-weight:600;color:#1e293b}
    .pl-ship{white-space:nowrap}
    .pl-ship i{color:#94a3b8;margin-right:4px}
    .pl-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .pl-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .pl-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .pl-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .pl-pill.pending{background:#fff6e5;color:#d97706}
    .pl-pill.approved{background:#e7f8f1;color:#059669}
    .pl-pill.rejected{background:#fdecec;color:#dc2626}
    .pl-pill.reverted{background:#e8f4fd;color:#0284c7}
    .pl-act{display:inline-flex;gap:6px}
    .pl-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .pl-act a i{font-size:15px}
    .pl-act .v{background:#eef1fe;color:#4a6cf7}.pl-act .v:hover{background:#dfe5fd}
    .pl-act .e{background:#e7f8f1;color:#059669}.pl-act .e:hover{background:#d3f2e5}
    .pl-act .d{background:#fdecec;color:#dc2626}.pl-act .d:hover{background:#fbdada}
    .pl-empty{padding:50px 0;text-align:center}
    .pl-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .pl-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .pl-empty p{color:#94a3b8;margin:0}
    .pl-flag{display:inline-block;margin-top:4px;border-radius:20px;padding:2px 9px;font-size:11px;font-weight:600}
    .pl-flag.cancel{background:#fdecec;color:#dc2626}
    .pl-flag.cont{background:#eef1fe;color:#4a6cf7}
    .pl-act .g{background:#e7f8f1;color:#059669}.pl-act .g:hover{background:#d3f2e5}
    .pl-chip{display:inline-block;border-radius:6px;padding:2px 8px;font-size:11.5px;font-weight:600;margin:0 4px 4px 0;background:#f1f5f9;color:#334155}
    .pl-amt{font-weight:700;color:#1e293b;white-space:nowrap;font-size:14px}
    .pl-cur{font-size:11px;color:#94a3b8;font-weight:700;margin-right:3px}
    .pl-act .c{background:#f1f5f9;color:#475569}.pl-act .c:hover{background:#e2e8f0}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table pl-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="17%">Invoice No</th>
            <th width="17%">Export Order</th>
            <th width="22%">Customer</th>
            <th width="12%" class="text-right">Qty (MT)</th>
            <th width="10%">Status</th>
            <th width="14%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($packingLists as $key => $packingList)
            @php
                $computedPreview = $packingList->computed_preview ?? [];
                $status = strtolower((string) ($packingList->am_approval_status ?? 'pending'));
                $pill = in_array($status, ['approved', 'rejected', 'reverted']) ? $status : 'pending';
                $customerName = !empty($computedPreview['buyer_block']) ? strtok($computedPreview['buyer_block'], "\n") : 'N/A';
                $eo = optional($packingList->commercialInvoice)->exportOrder;
            @endphp
            <tr>
                <td class="text-muted">{{ $packingLists->firstItem() + $key }}</td>
                <td>
                    <div class="pl-ref">{{ $computedPreview['commercial_invoice_no'] ?? 'N/A' }}</div>
                    <div class="pl-muted">{{ !empty($computedPreview['commercial_invoice_date']) ? \Carbon\Carbon::parse($computedPreview['commercial_invoice_date'])->format('d M Y') : 'N/A' }}</div>
                </td>
                <td>
                    <div class="pl-name">{{ $eo->voucher_no ?? 'N/A' }}</div>
                    @if ($eo?->contract_no)
                        <div class="pl-muted">Contract: {{ $eo->contract_no }}</div>
                    @endif
                </td>
                <td>
                    <div class="pl-buyer">
                        <div class="pl-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                        <div class="pl-name" title="{{ $customerName }}">{{ Str::limit($customerName, 30) }}</div>
                    </div>
                </td>
                <td class="text-right">
                    <span class="pl-amt">{{ number_format((float) ($computedPreview['total_quantity_mt'] ?? 0), 3) }}</span>
                    <span class="pl-muted">MT</span>
                </td>
                <td><span class="pl-pill {{ $pill }}">{{ ucfirst($status) }}</span></td>
                <td class="text-center">
                    <div class="pl-act">
                        <a class="v" title="View"
                            onclick="openModal(this,'{{ route('packing-list.show', $packingList->id) }}','Show Packing List',false,'95%')">
                            <i class="ft-eye"></i>
                        </a>
                        @if ($packingList->am_approval_status === 'approved')
                            <a class="g" title="Print"
                                onclick="openModal(this,'{{ route('packing-list.show', $packingList->id) }}?print=1','Print Packing List',true,'95%')">
                                <i class="ft-printer"></i>
                            </a>
                            <a class="c" title="Container List"
                                onclick="openModal(this,'{{ route('packing-list.container-list', $packingList->id) }}','Container List',true,'95%')">
                                <i class="ft-box"></i>
                            </a>
                        @endif
                        @if (auth()->user()->id == $packingList->created_by)
                            @if ($packingList->am_approval_status === 'pending' || $packingList->am_approval_status === 'reverted')
                                <a class="e" title="Edit"
                                    onclick="openModal(this,'{{ route('packing-list.edit', $packingList->id) }}','Edit Packing List',false,'95%')">
                                    <i class="ft-edit-2"></i>
                                </a>
                                <a class="d" title="Delete"
                                    onclick="deletemodal('{{ route('packing-list.destroy', $packingList->id) }}','{{ route('get.packing-list') }}')">
                                    <i class="ft-trash-2"></i>
                                </a>
                            @endif
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <div class="pl-empty">
                        <div class="ic"><i class="ft-package"></i></div>
                        <h6>No packing lists found</h6>
                        <p>Try a different search or status, or create a new packing list.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $packingLists->links() }}
    </div>
</div>

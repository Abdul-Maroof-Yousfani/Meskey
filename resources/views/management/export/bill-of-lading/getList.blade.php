<style>
    .bl-table{margin:0}
    .bl-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .bl-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .bl-table tbody tr{transition:background .15s}
    .bl-table tbody tr:hover{background:#f8faff}
    .bl-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .bl-muted{font-size:11.5px;color:#94a3b8}
    .bl-buyer{display:flex;align-items:center;gap:10px}
    .bl-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .bl-name{font-weight:600;color:#1e293b}
    .bl-ship{white-space:nowrap}
    .bl-ship i{color:#94a3b8;margin-right:4px}
    .bl-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .bl-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .bl-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .bl-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .bl-pill.pending{background:#fff6e5;color:#d97706}
    .bl-pill.approved{background:#e7f8f1;color:#059669}
    .bl-pill.rejected{background:#fdecec;color:#dc2626}
    .bl-pill.reverted{background:#e8f4fd;color:#0284c7}
    .bl-act{display:inline-flex;gap:6px}
    .bl-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .bl-act a i{font-size:15px}
    .bl-act .v{background:#eef1fe;color:#4a6cf7}.bl-act .v:hover{background:#dfe5fd}
    .bl-act .e{background:#e7f8f1;color:#059669}.bl-act .e:hover{background:#d3f2e5}
    .bl-act .d{background:#fdecec;color:#dc2626}.bl-act .d:hover{background:#fbdada}
    .bl-empty{padding:50px 0;text-align:center}
    .bl-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .bl-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .bl-empty p{color:#94a3b8;margin:0}
    .bl-flag{display:inline-block;margin-top:4px;border-radius:20px;padding:2px 9px;font-size:11px;font-weight:600}
    .bl-flag.cancel{background:#fdecec;color:#dc2626}
    .bl-flag.cont{background:#eef1fe;color:#4a6cf7}
    .bl-act .g{background:#e7f8f1;color:#059669}.bl-act .g:hover{background:#d3f2e5}
    .bl-chip{display:inline-block;border-radius:6px;padding:2px 8px;font-size:11.5px;font-weight:600;margin:0 4px 4px 0;background:#f1f5f9;color:#334155}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table bl-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="14%">Bill No</th>
            <th width="14%">Export Order</th>
            <th width="17%">Delivery Challan / DO</th>
            <th width="17%">Customer</th>
            <th width="14%">Carrier</th>
            <th width="8%">Status</th>
            <th width="12%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($billOfLadings as $key => $billOfLading)
            @php
                $status = strtolower((string) ($billOfLading->am_approval_status ?? 'pending'));
                $pill = in_array($status, ['approved', 'rejected', 'reverted']) ? $status : 'pending';
                $snap = $billOfLading->snapshot_data ?? [];
                $dcNo = $snap['delivery_challan_no'] ?? ($billOfLading->exportDeliveryChallan->dc_no ?? null);
                $doNo = $snap['delivery_order_no'] ?? ($billOfLading->deliveryOrder->reference_no ?? null);
                $customerName = $snap['consignee_name'] ?? ($billOfLading->exportDeliveryChallan->customer->name ?? 'N/A');
            @endphp
            <tr>
                <td class="text-muted">{{ $billOfLadings->firstItem() + $key }}</td>
                <td>
                    <div class="bl-ref">{{ $billOfLading->bill_no }}</div>
                    <div class="bl-muted">{{ $billOfLading->bill_date ? \Carbon\Carbon::parse($billOfLading->bill_date)->format('d M Y') : 'N/A' }}</div>
                </td>
                <td>
                    <div class="bl-name">{{ $billOfLading->exportOrder->voucher_no ?? '-' }}</div>
                    @if ($billOfLading->exportOrder?->contract_no)
                        <div class="bl-muted">Contract: {{ $billOfLading->exportOrder->contract_no }}</div>
                    @endif
                </td>
                <td>
                    @if ($dcNo)
                        <div><span class="bl-chip"><i class="ft-file-text mr-1"></i>{{ $dcNo }}</span></div>
                    @endif
                    @if ($doNo)
                        <div><span class="bl-chip"><i class="ft-truck mr-1"></i>{{ $doNo }}</span></div>
                    @endif
                    @if (!$dcNo && !$doNo)
                        <span class="text-muted">N/A</span>
                    @endif
                </td>
                <td>
                    <div class="bl-buyer">
                        <div class="bl-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                        <div class="bl-name" title="{{ $customerName }}">{{ Str::limit($customerName, 28) }}</div>
                    </div>
                </td>
                <td>
                    <div class="bl-name"><i class="ft-anchor mr-1 text-muted"></i>{{ $billOfLading->carrier_name ?? 'N/A' }}</div>
                    @if ($billOfLading->shipped_on_board_date)
                        <div class="bl-muted">On board: {{ \Carbon\Carbon::parse($billOfLading->shipped_on_board_date)->format('d M Y') }}</div>
                    @endif
                </td>
                <td><span class="bl-pill {{ $pill }}">{{ ucfirst($status) }}</span></td>
                <td class="text-center">
                    <div class="bl-act">
                        <a class="v" title="Show"
                            onclick="openModal(this,'{{ route('bill-of-lading.show', $billOfLading->id) }}','Show Bill Of Lading',false,'95%')">
                            <i class="ft-eye"></i>
                        </a>
                        @if ($billOfLading->am_approval_status === 'approved')
                            <a class="g" title="Print"
                                onclick="openModal(this,'{{ route('bill-of-lading.show', $billOfLading->id) }}?print=1','Print Bill Of Lading',true,'95%')">
                                <i class="ft-printer"></i>
                            </a>
                        @endif
                        @if (auth()->user()->id == $billOfLading->created_by)
                            @if ($billOfLading->am_approval_status === 'pending' || $billOfLading->am_approval_status === 'reverted')
                                <a class="e" title="Edit"
                                    onclick="openModal(this,'{{ route('bill-of-lading.edit', $billOfLading->id) }}','Edit Bill Of Lading',false,'95%')">
                                    <i class="ft-edit-2"></i>
                                </a>
                                <a class="d" title="Delete"
                                    onclick="deletemodal('{{ route('bill-of-lading.destroy', $billOfLading->id) }}','{{ route('get.bill-of-lading') }}')">
                                    <i class="ft-trash-2"></i>
                                </a>
                            @endif
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">
                    <div class="bl-empty">
                        <div class="ic"><i class="ft-anchor"></i></div>
                        <h6>No bills of lading found</h6>
                        <p>Try a different search or status, or create a new bill of lading.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $billOfLadings->links() }}
    </div>
</div>

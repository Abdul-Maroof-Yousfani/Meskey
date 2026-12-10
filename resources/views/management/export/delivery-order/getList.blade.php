<style>
    .do-table{margin:0}
    .do-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .do-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .do-table tbody tr{transition:background .15s}
    .do-table tbody tr:hover{background:#f8faff}
    .do-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .do-muted{font-size:11.5px;color:#94a3b8}
    .do-buyer{display:flex;align-items:center;gap:10px}
    .do-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .do-name{font-weight:600;color:#1e293b}
    .do-ship{white-space:nowrap}
    .do-ship i{color:#94a3b8;margin-right:4px}
    .do-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .do-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .do-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .do-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .do-pill.pending{background:#fff6e5;color:#d97706}
    .do-pill.approved{background:#e7f8f1;color:#059669}
    .do-pill.rejected{background:#fdecec;color:#dc2626}
    .do-pill.reverted{background:#e8f4fd;color:#0284c7}
    .do-act{display:inline-flex;gap:6px}
    .do-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .do-act a i{font-size:15px}
    .do-act .v{background:#eef1fe;color:#4a6cf7}.do-act .v:hover{background:#dfe5fd}
    .do-act .e{background:#e7f8f1;color:#059669}.do-act .e:hover{background:#d3f2e5}
    .do-act .d{background:#fdecec;color:#dc2626}.do-act .d:hover{background:#fbdada}
    .do-empty{padding:50px 0;text-align:center}
    .do-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .do-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .do-empty p{color:#94a3b8;margin:0}
    .do-flag{display:inline-block;margin-top:4px;border-radius:20px;padding:2px 9px;font-size:11px;font-weight:600}
    .do-flag.cancel{background:#fdecec;color:#dc2626}
    .do-flag.cont{background:#eef1fe;color:#4a6cf7}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table do-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="15%">Delivery Order</th>
            <th width="15%">Export Order</th>
            <th width="17%">Customer</th>
            <th width="16%">Product</th>
            <th width="10%">Dispatch</th>
            <th width="8%" class="text-right">Qty (MT)</th>
            <th width="7%">Status</th>
            <th width="8%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($delivery_orders) != 0)
            @foreach ($delivery_orders as $key => $do)
                @php
                    $totalMt = $do->exportPackingItems->sum('metric_tons');
                    $eo = $do->exportOrder;
                    $status = $do->am_approval_status ?? 'pending';
                    $pill = in_array(strtolower($status), ['approved', 'rejected', 'reverted']) ? strtolower($status) : 'pending';
                    $customerName = $do->customer->name ?? '-';
                @endphp
                <tr>
                    <td class="text-muted">{{ ($delivery_orders->firstItem() ?? 1) + $key }}</td>
                    <td>
                        <div class="do-ref">{{ $do->reference_no ?? '-' }}</div>
                        <div class="do-muted">{{ optional($do->created_at)->format('d M Y') }}</div>
                    </td>
                    <td>
                        <div class="do-name">{{ $eo->voucher_no ?? '-' }}</div>
                        <div class="do-muted">
                            @if ($do->exportFormE)
                                Form-E: {{ $do->exportFormE->form_e_no ?? 'FE-' . str_pad($do->exportFormE->id, 5, '0', STR_PAD_LEFT) }}
                            @elseif ($eo?->contract_no)
                                Contract: {{ $eo->contract_no }}
                            @endif
                        </div>
                    </td>
                    <td>
                        <div class="do-buyer">
                            <div class="do-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                            <div class="do-name" title="{{ $customerName }}">{{ Str::limit($customerName, 28) }}</div>
                        </div>
                    </td>
                    <td>
                        <div title="{{ $eo->product->name ?? '' }}">{{ Str::limit($eo->product->name ?? ($eo->visual_name ?? '-'), 30) }}</div>
                        <div class="do-muted">{{ collect([$eo?->incoterm?->name, $eo?->currency?->currency_code])->filter()->implode(' · ') }}</div>
                    </td>
                    <td class="do-ship">
                        @if ($do->dispatch_date)
                            <i class="ft-calendar"></i>{{ \Carbon\Carbon::parse($do->dispatch_date)->format('d M Y') }}
                        @else
                            <span class="text-muted">-</span>
                        @endif
                        @if ($do->vessel_name)
                            <div class="do-muted">Vessel: {{ $do->vessel_name }}</div>
                        @endif
                    </td>
                    <td class="text-right">
                        <span class="do-num">{{ number_format($totalMt, 3) }}</span>
                        <span class="do-muted">MT</span>
                    </td>
                    <td>
                        <span class="do-pill {{ $pill }}">{{ ucfirst($status) }}</span>
                        @if ($do->cancel)
                            <div><span class="do-flag cancel" title="{{ $do->cancel_reason ? 'Reason: ' . $do->cancel_reason : '' }}">Cancelled</span></div>
                        @elseif ($do->continue_at)
                            <div><span class="do-flag cont" title="{{ $do->continue_reason ? 'Continue Reason: ' . $do->continue_reason : '' }}">Continued</span></div>
                        @endif
                    </td>
                    <td class="text-center">
                        <div class="do-act">
                            <a class="v" title="View"
                                onclick="openModal(this,'{{ route('export-delivery-order.show', $do->id) }}','Show Delivery Order',false,'90%')">
                                <i class="ft-eye"></i>
                            </a>
                            @if (auth()->user()->id == $do->created_by)
                                @if ($status === 'pending' || $status === 'reverted' || $status === 'approved')
                                    <a class="e" title="Edit"
                                        onclick="openModal(this,'{{ route('export-delivery-order.edit', $do->id) }}','Edit Delivery Order',false,'90%')">
                                        <i class="ft-edit-2"></i>
                                    </a>
                                @endif
                                @if ($status === 'pending' || $status === 'reverted')
                                    <a class="d" title="Delete"
                                        onclick="deletemodal('{{ route('export-delivery-order.destroy', $do->id) }}','{{ route('get.export-delivery-order') }}')">
                                        <i class="ft-trash-2"></i>
                                    </a>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        @else
            <tr>
                <td colspan="9">
                    <div class="do-empty">
                        <div class="ic"><i class="ft-truck"></i></div>
                        <h6>No delivery orders found</h6>
                        <p>Try a different search or status, or create a new delivery order.</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $delivery_orders->links() }}
    </div>
</div>

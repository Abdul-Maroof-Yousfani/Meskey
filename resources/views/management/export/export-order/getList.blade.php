<style>
    .eo-table{margin:0}
    .eo-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .eo-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .eo-table tbody tr{transition:background .15s}
    .eo-table tbody tr:hover{background:#f8faff}
    .eo-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .eo-muted{font-size:11.5px;color:#94a3b8}
    .eo-buyer{display:flex;align-items:center;gap:10px}
    .eo-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .eo-name{font-weight:600;color:#1e293b}
    .eo-ship{white-space:nowrap}
    .eo-ship i{color:#94a3b8;margin-right:4px}
    .eo-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .eo-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .eo-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .eo-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .eo-pill.pending{background:#fff6e5;color:#d97706}
    .eo-pill.approved{background:#e7f8f1;color:#059669}
    .eo-pill.rejected{background:#fdecec;color:#dc2626}
    .eo-pill.reverted{background:#e8f4fd;color:#0284c7}
    .eo-act{display:inline-flex;gap:6px}
    .eo-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .eo-act a i{font-size:15px}
    .eo-act .v{background:#eef1fe;color:#4a6cf7}.eo-act .v:hover{background:#dfe5fd}
    .eo-act .e{background:#e7f8f1;color:#059669}.eo-act .e:hover{background:#d3f2e5}
    .eo-act .d{background:#fdecec;color:#dc2626}.eo-act .d:hover{background:#fbdada}
    .eo-empty{padding:50px 0;text-align:center}
    .eo-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .eo-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .eo-empty p{color:#94a3b8;margin:0}
    .eo-act .p{background:#f1f5f9;color:#475569}.eo-act .p:hover{background:#e2e8f0}
    .eo-flag{display:inline-block;margin-top:4px;border-radius:20px;padding:2px 9px;font-size:11px;font-weight:600}
    .eo-flag.cancel{background:#fdecec;color:#dc2626}
    .eo-flag.cont{background:#eef1fe;color:#4a6cf7}
    #paginationLinks{padding:12px 16px 0}
    .eo-qty{min-width:170px}
    .eo-qty-top{display:flex;justify-content:space-between;align-items:baseline;gap:6px;font-size:12px;white-space:nowrap}
    .eo-qty-top b{color:#1e293b;font-size:13px}
    .eo-bar{height:7px;border-radius:6px;background:#eef0f4;overflow:hidden;margin:5px 0 4px}
    .eo-bar span{display:block;height:100%;border-radius:6px;background:linear-gradient(90deg,#4a6cf7,#6d8bff);transition:width .4s}
    .eo-qty.done .eo-bar span{background:linear-gradient(90deg,#10b981,#34d399)}
    .eo-qty.over .eo-bar span{background:linear-gradient(90deg,#ef4444,#f87171)}
    .eo-left{font-size:11.5px;font-weight:700;white-space:nowrap}
    .eo-left.rem{color:#d97706}
    .eo-left.done{color:#059669}
    .eo-left.over{color:#dc2626}
    .eo-row.has-child{cursor:pointer}
    .eo-table tbody tr.eo-row.open,.eo-table tbody tr.eo-row.open:hover{background:#dbe3ff}
    .eo-row.open>td{border-top:2px solid #4a6cf7 !important;border-bottom:0 !important;font-weight:600}
    .eo-row.open>td:first-child{box-shadow:inset 4px 0 0 #4a6cf7}
    .eo-caret{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:5px;background:#eef1fe;color:#4a6cf7;font-size:11px;margin-right:4px;transition:transform .2s}
    .eo-row.open .eo-caret{transform:rotate(90deg)}
    .eo-do-count{display:inline-flex;align-items:center;margin-top:4px;font-size:11px;font-weight:700;color:#4a6cf7}
    .eo-table tbody tr.eo-child:hover{background:transparent}
    .eo-child>td{padding:0 !important;border-top:0 !important;background:transparent}
    .eo-table tbody tr.eo-child.open>td{background:#dbe3ff;box-shadow:inset 4px 0 0 #4a6cf7;border-bottom:2px solid #4a6cf7 !important}
    .eo-child-box{margin:0 14px 14px 52px;border-left:3px solid #4a6cf7;background:#fff;border-radius:0 8px 8px 0;box-shadow:0 2px 8px rgba(30,41,59,.06);overflow:hidden;display:none}
    .eo-child-title{font-size:12px;font-weight:700;color:#4a6cf7;text-transform:uppercase;letter-spacing:.5px;padding:10px 14px 6px}
    .eo-sub-table{width:100%;margin:0}
    .eo-sub-table th{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;padding:7px 14px;background:#f8fafc;border-bottom:1px solid #eef0f4;white-space:nowrap}
    .eo-sub-table td{font-size:13px;padding:9px 14px;border-top:1px solid #f1f3f7;vertical-align:middle}
</style>
@include('management.layouts.partials.expand-list-dark', ['p' => 'eo'])
<table class="table eo-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="15%">Export Order</th>
            <th width="19%">Buyer</th>
            <th width="15%">Product</th>
            <th width="12%">Export Sauda</th>
            <th width="9%">Voucher Date</th>
            <th width="14%">Quantity (DO / EO)</th>
            <th width="7%">Status</th>
            <th width="10%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($export_orders) != 0)
            @foreach ($export_orders as $key => $export)
                @php
                    $status = strtolower($export->am_approval_status ?? 'pending');
                    $pill = in_array($status, ['approved', 'rejected', 'reverted']) ? $status : 'pending';
                    $buyerName = $export->buyer->name ?? '-';
                    $soda = $export->exportSoda ?? $export->quotation?->exportSoda ?? $export->quotation?->sodaByQuotation;
                    $approvalColumn = $export->getApprovalModule()->approval_column ?? 'am_approval_status';
                    $approvalStatus = strtolower($export->{$approvalColumn} ?? '');
                    $dos = $export->deliveryOrders->sortByDesc('id')->values();
                    // Same rule as DO create: cancelled DOs do not consume EO qty
                    $eoMt = (float) $export->packingItems->sum('metric_tons');
                    $doMt = (float) $dos->reject(fn($d) => (bool) $d->cancel)->sum(fn($d) => $d->exportPackingItems->sum('metric_tons'));
                    $leftMt = round($eoMt - $doMt, 3);
                    $donePct = $eoMt > 0 ? min(100, round($doMt / $eoMt * 100, 1)) : 0;
                    $qtyState = $leftMt < 0 ? 'over' : ($leftMt == 0 && $eoMt > 0 ? 'done' : 'rem');
                @endphp
                <tr class="eo-row {{ $dos->isNotEmpty() ? 'has-child' : '' }}" data-child="eo-child-{{ $export->id }}">
                    <td class="text-muted">{{ ($export_orders->firstItem() ?? 1) + $key }}</td>
                    <td>
                        <div class="eo-ref">{{ $export->voucher_no }}</div>
                        @if ($export->contract_no)
                            <div class="eo-muted">Contract: {{ $export->contract_no }}</div>
                        @endif
                        @if ($dos->isNotEmpty())
                            <div class="eo-do-count"><span class="eo-caret"><i class="ft-chevron-right"></i></span>{{ $dos->count() }} Delivery Order{{ $dos->count() > 1 ? 's' : '' }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="eo-buyer">
                            <div class="eo-av">{{ strtoupper(mb_substr($buyerName, 0, 1)) }}</div>
                            <div>
                                <div class="eo-name" title="{{ $buyerName }}">{{ Str::limit($buyerName, 30) }}</div>
                                <div class="eo-muted">{{ $export->quotation_id ? 'Quotation #' . $export->quotation_id : 'No quotation' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div title="{{ $export->product->name ?? '' }}">{{ Str::limit($export->product->name ?? 'N/A', 30) }}</div>
                        <div class="eo-muted">{{ collect([$export->incoterm->name ?? null, $export->currency->currency_code ?? null])->filter()->implode(' · ') }}</div>
                    </td>
                    <td>
                        @if ($soda)
                            <span class="eo-tag" style="margin-left:0;font-size:12px;padding:3px 8px">{{ $soda->reference ?: '#' . $soda->id }}</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="eo-ship">
                        <i class="ft-calendar"></i>{{ $export->voucher_date ? \Carbon\Carbon::parse($export->voucher_date)->format('d M Y') : '-' }}
                    </td>
                    <td>
                        <div class="eo-qty {{ $qtyState }}" title="DO: {{ number_format($doMt, 3) }} MT of {{ number_format($eoMt, 3) }} MT ({{ $donePct }}%)">
                            <div class="eo-qty-top">
                                <span><b>{{ number_format($doMt, 3) }}</b> <span class="eo-muted">/ {{ number_format($eoMt, 3) }} MT</span></span>
                                <span class="eo-muted">{{ $donePct }}%</span>
                            </div>
                            <div class="eo-bar"><span style="width:{{ $donePct }}%"></span></div>
                            @if ($qtyState === 'over')
                                <div class="eo-left over"><i class="ft-alert-triangle"></i> Exceeded by {{ number_format(abs($leftMt), 3) }} MT</div>
                            @elseif ($qtyState === 'done')
                                <div class="eo-left done"><i class="ft-check-circle"></i> Fully delivered</div>
                            @else
                                <div class="eo-left rem"><i class="ft-plus-circle"></i> {{ number_format($leftMt, 3) }} MT left for DO</div>
                            @endif
                        </div>
                    </td>
                    <td>
                        <span class="eo-pill {{ $pill }}">{{ ucfirst($status) }}</span>
                        @if ($export->cancel)
                            <div><span class="eo-flag cancel" title="{{ $export->cancel_reason ? 'Reason: ' . $export->cancel_reason : '' }}">Cancelled</span></div>
                        @elseif ($export->continue_at)
                            <div><span class="eo-flag cont" title="{{ $export->continue_reason ? 'Continue Reason: ' . $export->continue_reason : '' }}">Continued</span></div>
                        @endif
                    </td>
                    <td class="text-center">
                        <div class="eo-act">
                            <a class="v btn-action-show" title="Show"
                                onclick="openModal(this,'{{ route('export-order.show', $export->id) }}','Show Export Order',false,'90%')">
                                <i class="ft-eye"></i>
                            </a>
                            @if (strtolower($export->am_approval_status ?? '') === 'approved')
                                <a class="p" title="Print" href="{{ route('export-order.print', $export->id) }}" target="_blank">
                                    <i class="ft-printer"></i>
                                </a>
                            @endif
                            @if (auth()->user()->id == $export->created_by)
                                @if ($approvalStatus === 'pending' || $approvalStatus === 'reverted' || $approvalStatus === 'approved')
                                    <a class="e btn-action-edit" title="Edit"
                                        onclick="openModal(this,'{{ route('export-order.edit', $export->id) }}','Edit Export Order',false,'90%')">
                                        <i class="ft-edit-2"></i>
                                    </a>
                                @endif
                                @if ($approvalStatus === 'pending' || $approvalStatus === 'reverted')
                                    <a class="d" title="Delete"
                                        onclick="deletemodal('{{ route('export-order.destroy', $export->id) }}','{{ route('get.export-order') }}')">
                                        <i class="ft-trash-2"></i>
                                    </a>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
                @if ($dos->isNotEmpty())
                    <tr class="eo-child" id="eo-child-{{ $export->id }}">
                        <td colspan="9">
                            <div class="eo-child-box">
                                <div class="eo-child-title"><i class="ft-truck mr-1"></i>Delivery Orders ({{ $dos->count() }})</div>
                                <table class="eo-sub-table">
                                    <thead>
                                        <tr>
                                            <th>DO No</th>
                                            <th>Dispatch Date</th>
                                            <th>Vessel</th>
                                            <th class="text-right">Qty (MT)</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th class="text-center">View</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($dos as $do)
                                            @php
                                                $doStatus = strtolower($do->am_approval_status ?? 'pending');
                                                $doPill = in_array($doStatus, ['approved', 'rejected', 'reverted']) ? $doStatus : 'pending';
                                            @endphp
                                            <tr>
                                                <td><span class="eo-ref">{{ $do->reference_no ?? '#' . $do->id }}</span></td>
                                                <td>{{ $do->dispatch_date ? \Carbon\Carbon::parse($do->dispatch_date)->format('d M Y') : '-' }}</td>
                                                <td>{{ $do->vessel_name ?: '-' }}</td>
                                                <td class="text-right"><span class="eo-num">{{ number_format($do->exportPackingItems->sum('metric_tons'), 3) }}</span></td>
                                                <td>
                                                    <span class="eo-pill {{ $doPill }}">{{ ucfirst($doStatus) }}</span>
                                                    @if ($do->cancel)
                                                        <span class="eo-flag cancel">Cancelled</span>
                                                    @elseif ($do->continue_at)
                                                        <span class="eo-flag cont">Continued</span>
                                                    @endif
                                                </td>
                                                <td>{{ optional($do->created_at)->format('d M Y') }}</td>
                                                <td class="text-center">
                                                    <div class="eo-act">
                                                        <a class="v" title="View Delivery Order"
                                                            onclick="openModal(this,'{{ route('export-delivery-order.show', $do->id) }}','Show Delivery Order',false,'90%')">
                                                            <i class="ft-eye"></i>
                                                        </a>
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </td>
                    </tr>
                @endif
            @endforeach
        @else
            <tr>
                <td colspan="9">
                    <div class="eo-empty">
                        <div class="ic"><i class="ft-package"></i></div>
                        <h6>No export orders found</h6>
                        <p>Try a different search or status, or create a new export order.</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $export_orders->links() }}
    </div>
</div>

<script>
    // Click an export order row to expand its delivery orders
    $(document).off('click.eoChild').on('click.eoChild', '.eo-row.has-child', function(e) {
        if ($(e.target).closest('a, button, input, select').length) return;
        $(this).toggleClass('open');
        var opening = $(this).hasClass('open');
        var $child = $('#' + $(this).data('child'));
        // Parent and child share one highlight block
        if (opening) $child.addClass('open');
        $child.find('.eo-child-box').stop(true, true).slideToggle(200, function() {
            if (!opening) $child.removeClass('open');
        });
    });
</script>

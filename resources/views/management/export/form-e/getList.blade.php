<style>
    .fe-table{margin:0}
    .fe-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .fe-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .fe-table tbody tr{transition:background .15s}
    .fe-table tbody tr:hover{background:#f8faff}
    .fe-table tbody tr.fe-child:hover{background:transparent}
    .fe-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .fe-eo{font-weight:600;color:#1e293b;white-space:nowrap}
    .fe-muted{font-size:11.5px;color:#94a3b8}
    .fe-buyer{display:flex;align-items:center;gap:10px}
    .fe-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .fe-name{font-weight:600;color:#1e293b}
    .fe-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .fe-tag{display:inline-block;background:#f1f5f9;color:#334155;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:600}
    .fe-qty{min-width:180px}
    .fe-qty-top{display:flex;justify-content:space-between;align-items:baseline;gap:6px;font-size:12px;white-space:nowrap}
    .fe-qty-top b{color:#1e293b;font-size:13px}
    .fe-bar{height:7px;border-radius:6px;background:#eef0f4;overflow:hidden;margin:5px 0 4px}
    .fe-bar span{display:block;height:100%;border-radius:6px;background:linear-gradient(90deg,#4a6cf7,#6d8bff)}
    .fe-qty.done .fe-bar span{background:linear-gradient(90deg,#10b981,#34d399)}
    .fe-qty.over .fe-bar span{background:linear-gradient(90deg,#ef4444,#f87171)}
    .fe-left{font-size:11.5px;font-weight:700;white-space:nowrap}
    .fe-left.rem{color:#d97706}
    .fe-left.done{color:#059669}
    .fe-left.over{color:#dc2626}
    .fe-do-count{display:inline-flex;align-items:center;margin-top:4px;font-size:11px;font-weight:700;color:#4a6cf7}
    .fe-caret{display:inline-flex;align-items:center;justify-content:center;width:18px;height:18px;border-radius:5px;background:#eef1fe;color:#4a6cf7;font-size:11px;margin-right:4px;transition:transform .2s}
    .fe-row.has-child{cursor:pointer}
    .fe-table tbody tr.fe-row.open,.fe-table tbody tr.fe-row.open:hover{background:#dbe3ff}
    .fe-row.open>td{border-top:2px solid #4a6cf7 !important;border-bottom:0 !important;font-weight:600}
    .fe-row.open>td:first-child{box-shadow:inset 4px 0 0 #4a6cf7}
    .fe-row.open .fe-caret{transform:rotate(90deg)}
    .fe-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .fe-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .fe-pill.pending{background:#fff6e5;color:#d97706}
    .fe-pill.approved{background:#e7f8f1;color:#059669}
    .fe-pill.rejected{background:#fdecec;color:#dc2626}
    .fe-pill.reverted{background:#e8f4fd;color:#0284c7}
    .fe-flag{display:inline-block;border-radius:20px;padding:2px 9px;font-size:11px;font-weight:600;background:#fdecec;color:#dc2626}
    .fe-act{display:inline-flex;gap:6px}
    .fe-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .fe-act a i{font-size:15px}
    .fe-act .v{background:#eef1fe;color:#4a6cf7}.fe-act .v:hover{background:#dfe5fd}
    .fe-act .e{background:#e7f8f1;color:#059669}.fe-act .e:hover{background:#d3f2e5}
    .fe-act .d{background:#fdecec;color:#dc2626}.fe-act .d:hover{background:#fbdada}
    .fe-child>td{padding:0 !important;border-top:0 !important;background:transparent}
    .fe-table tbody tr.fe-child.open>td{background:#dbe3ff;box-shadow:inset 4px 0 0 #4a6cf7;border-bottom:2px solid #4a6cf7 !important}
    .fe-child-box{margin:0 14px 14px 52px;border-left:3px solid #4a6cf7;background:#fff;border-radius:0 8px 8px 0;box-shadow:0 2px 8px rgba(30,41,59,.06);overflow:hidden;display:none}
    .fe-child-title{font-size:12px;font-weight:700;color:#4a6cf7;text-transform:uppercase;letter-spacing:.5px;padding:10px 14px 6px}
    .fe-sub-table{width:100%;margin:0}
    .fe-sub-table th{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;padding:7px 14px;background:#f8fafc;border-bottom:1px solid #eef0f4;white-space:nowrap}
    .fe-sub-table td{font-size:13px;padding:9px 14px;border-top:1px solid #f1f3f7;vertical-align:middle}
    .fe-empty{padding:50px 0;text-align:center}
    .fe-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .fe-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .fe-empty p{color:#94a3b8;margin:0}
    #paginationLinks{padding:12px 16px 0}
</style>
@include('management.layouts.partials.expand-list-dark', ['p' => 'fe'])
<table class="table fe-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="14%">Form-E</th>
            <th width="15%">Export Order</th>
            <th width="19%">Buyer</th>
            <th width="12%">Job Order</th>
            <th width="22%">Quantity (DO / Input)</th>
            <th width="12%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($form_es) != 0)
            @foreach ($form_es as $key => $formE)
                @php
                    $buyerName = $formE->buyer->name ?? '-';
                    $dos = $formE->deliveryOrders->sortByDesc('id')->values();
                    // Same rule as DO create: Form-E input qty minus non-cancelled DO qty
                    $inputMt = (float) ($formE->input_quantity ?? 0);
                    $doMt = (float) $dos->reject(fn($d) => (bool) $d->cancel)->sum(fn($d) => $d->exportPackingItems->sum('metric_tons'));
                    $leftMt = round($inputMt - $doMt, 3);
                    $donePct = $inputMt > 0 ? min(100, round($doMt / $inputMt * 100, 1)) : 0;
                    $qtyState = $leftMt < 0 ? 'over' : ($leftMt == 0 && $inputMt > 0 ? 'done' : 'rem');
                @endphp
                <tr class="fe-row {{ $dos->isNotEmpty() ? 'has-child' : '' }}" data-child="fe-child-{{ $formE->id }}">
                    <td class="text-muted">{{ ($form_es->firstItem() ?? 1) + $key }}</td>
                    <td>
                        <div class="fe-ref">{{ $formE->form_e_no ?? 'FE-' . str_pad($formE->id, 5, '0', STR_PAD_LEFT) }}</div>
                        <div class="fe-muted">{{ $formE->form_e_date ? \Carbon\Carbon::parse($formE->form_e_date)->format('d M Y') : '' }}</div>
                        @if ($dos->isNotEmpty())
                            <div class="fe-do-count"><span class="fe-caret"><i class="ft-chevron-right"></i></span>{{ $dos->count() }} Delivery Order{{ $dos->count() > 1 ? 's' : '' }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="fe-eo">{{ $formE->exportOrder->voucher_no ?? '-' }}</div>
                        @if ($formE->exportOrder?->contract_no)
                            <div class="fe-muted">Contract: {{ $formE->exportOrder->contract_no }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="fe-buyer">
                            <div class="fe-av">{{ strtoupper(mb_substr($buyerName, 0, 1)) }}</div>
                            <div class="fe-name" title="{{ $buyerName }}">{{ Str::limit($buyerName, 30) }}</div>
                        </div>
                    </td>
                    <td>
                        @if ($formE->jobOrder?->job_order_no)
                            <span class="fe-tag">{{ $formE->jobOrder->job_order_no }}</span>
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td>
                        <div class="fe-qty {{ $qtyState }}" title="DO: {{ number_format($doMt, 3) }} MT of {{ number_format($inputMt, 3) }} MT input qty ({{ $donePct }}%). Total qty: {{ $formE->total_quantity ?? 0 }} MT">
                            <div class="fe-qty-top">
                                <span><b>{{ number_format($doMt, 3) }}</b> <span class="fe-muted">/ {{ number_format($inputMt, 3) }} MT</span></span>
                                <span class="fe-muted">{{ $donePct }}%</span>
                            </div>
                            <div class="fe-bar"><span style="width:{{ $donePct }}%"></span></div>
                            @if ($qtyState === 'over')
                                <div class="fe-left over"><i class="ft-alert-triangle"></i> Exceeded by {{ number_format(abs($leftMt), 3) }} MT</div>
                            @elseif ($qtyState === 'done')
                                <div class="fe-left done"><i class="ft-check-circle"></i> Fully used</div>
                            @else
                                <div class="fe-left rem"><i class="ft-plus-circle"></i> {{ number_format($leftMt, 3) }} MT left for DO</div>
                            @endif
                            <div class="fe-muted">Total Qty: {{ number_format((float) ($formE->total_quantity ?? 0), 3) }} MT</div>
                        </div>
                    </td>
                    <td class="text-center">
                        <div class="fe-act">
                            <a class="v" title="Show"
                                onclick="openModal(this,'{{ route('export-form-e.show', $formE->id) }}','Show Form-E',false,'90%')">
                                <i class="ft-eye"></i>
                            </a>
                            <a class="e" title="Edit"
                                onclick="openModal(this,'{{ route('export-form-e.edit', $formE->id) }}','Edit Form-E',false,'90%')">
                                <i class="ft-edit-2"></i>
                            </a>
                            <a class="d" title="Delete"
                                onclick="deletemodal('{{ route('export-form-e.destroy', $formE->id) }}','{{ route('get.export-form-e') }}')">
                                <i class="ft-trash-2"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                @if ($dos->isNotEmpty())
                    <tr class="fe-child" id="fe-child-{{ $formE->id }}">
                        <td colspan="7">
                            <div class="fe-child-box">
                                <div class="fe-child-title"><i class="ft-truck mr-1"></i>Delivery Orders ({{ $dos->count() }})</div>
                                <table class="fe-sub-table">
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
                                                <td><span class="fe-ref">{{ $do->reference_no ?? '#' . $do->id }}</span></td>
                                                <td>{{ $do->dispatch_date ? \Carbon\Carbon::parse($do->dispatch_date)->format('d M Y') : '-' }}</td>
                                                <td>{{ $do->vessel_name ?: '-' }}</td>
                                                <td class="text-right"><span class="fe-num">{{ number_format($do->exportPackingItems->sum('metric_tons'), 3) }}</span></td>
                                                <td>
                                                    <span class="fe-pill {{ $doPill }}">{{ ucfirst($doStatus) }}</span>
                                                    @if ($do->cancel)
                                                        <span class="fe-flag">Cancelled</span>
                                                    @endif
                                                </td>
                                                <td>{{ optional($do->created_at)->format('d M Y') }}</td>
                                                <td class="text-center">
                                                    <div class="fe-act">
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
                <td colspan="7">
                    <div class="fe-empty">
                        <div class="ic"><i class="ft-file-text"></i></div>
                        <h6>No Form-E found</h6>
                        <p>Try a different search, or create a new Form-E.</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $form_es->links() }}
    </div>
</div>

<script>
    // Click a Form-E row to expand its delivery orders
    $(document).off('click.feChild').on('click.feChild', '.fe-row.has-child', function(e) {
        if ($(e.target).closest('a, button, input, select').length) return;
        $(this).toggleClass('open');
        var opening = $(this).hasClass('open');
        var $child = $('#' + $(this).data('child'));
        // Parent and child share one highlight block
        if (opening) $child.addClass('open');
        $child.find('.fe-child-box').stop(true, true).slideToggle(200, function() {
            if (!opening) $child.removeClass('open');
        });
    });
</script>

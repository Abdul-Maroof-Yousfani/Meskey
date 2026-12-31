<style>
    .oi-table{margin:0}
    .oi-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .oi-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .oi-table tbody tr{transition:background .15s}
    .oi-table tbody tr:hover{background:#f8faff}
    .oi-table tbody tr.oi-child:hover{background:transparent}
    .oi-ref{font-weight:700;color:#4a6cf7}
    .oi-muted{font-size:11.5px;color:#94a3b8}
    .oi-buyer{display:flex;align-items:center;gap:10px}
    .oi-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .oi-name{font-weight:600;color:#1e293b}
    .oi-caret{display:inline-flex;transition:transform .2s}
    .oi-row.has-child{cursor:pointer}
    .oi-table tbody tr.oi-row.open,.oi-table tbody tr.oi-row.open:hover{background:#dbe3ff}
    .oi-row.open>td{border-top:2px solid #4a6cf7 !important;border-bottom:0 !important;font-weight:600}
    .oi-row.open>td:first-child{box-shadow:inset 4px 0 0 #4a6cf7}
    .oi-row.open .oi-caret{transform:rotate(90deg)}
    .oi-act{display:inline-flex;gap:6px}
    .oi-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .oi-act a i{font-size:15px}
    .oi-act .v{background:#eef1fe;color:#4a6cf7}.oi-act .v:hover{background:#dfe5fd}
    .oi-act .e{background:#e7f8f1;color:#059669}.oi-act .e:hover{background:#d3f2e5}
    .oi-act .d{background:#fdecec;color:#dc2626}.oi-act .d:hover{background:#fbdada}
    .oi-child>td{padding:0 !important;border-top:0 !important;background:transparent}
    .oi-table tbody tr.oi-child.open>td{background:#dbe3ff;box-shadow:inset 4px 0 0 #4a6cf7;border-bottom:2px solid #4a6cf7 !important}
    .oi-child-box{margin:0 14px 14px 52px;border-left:3px solid #4a6cf7;background:#fff;border-radius:0 8px 8px 0;box-shadow:0 2px 8px rgba(30,41,59,.06);overflow:hidden;display:none}
    .oi-child-title{font-size:12px;font-weight:700;color:#4a6cf7;text-transform:uppercase;letter-spacing:.5px;padding:10px 14px 6px}
    .oi-sub-table{width:100%;margin:0}
    .oi-sub-table th{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;padding:7px 14px;background:#f8fafc;border-bottom:1px solid #eef0f4;white-space:nowrap}
    .oi-sub-table td{font-size:13px;padding:9px 14px;border-top:1px solid #f1f3f7;vertical-align:middle}
    .oi-empty{padding:50px 0;text-align:center}
    .oi-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .oi-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .oi-empty p{color:#94a3b8;margin:0}
    .oi-truck{display:inline-flex;align-items:center;gap:6px;background:#f1f5f9;color:#334155;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:700;white-space:nowrap}
    .oi-items{display:inline-flex;align-items:center;gap:6px;background:#eef1fe;color:#4a6cf7;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:700;white-space:nowrap}
    .oi-num{font-weight:700;color:#1e293b;white-space:nowrap}
    #paginationLinks{padding:12px 16px 0}
</style>
@include('management.layouts.partials.expand-list-dark', ['p' => 'oi'])
<table class="table oi-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="16%">Ticket</th>
            <th width="13%">Truck</th>
            <th width="24%">Customer</th>
            <th width="14%">Items</th>
            <th width="15%" class="text-right">Total Weight (KG)</th>
            <th width="14%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($tickets as $key => $ticket)
            @php
                $items = $ticket->outerItems;
                $slip = $ticket->exportLoadingSlip;
                $customerName = $slip->customer ?? '-';
            @endphp
            <tr class="oi-row has-child" data-child="oi-child-{{ $ticket->id }}">
                <td class="text-muted">{{ ($tickets->firstItem() ?? 1) + $key }}</td>
                <td>
                    <div class="oi-ref">{{ $ticket->transaction_number }}</div>
                    <div class="oi-muted">{{ optional($items->max('created_at'))->format('d M Y') }}</div>
                </td>
                <td><span class="oi-truck"><i class="ft-truck"></i>{{ $ticket->truck_number }}</span></td>
                <td>
                    <div class="oi-buyer">
                        <div class="oi-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                        <div>
                            <div class="oi-name" title="{{ $customerName }}">{{ Str::limit($customerName, 28) }}</div>
                            @if ($slip?->commodity)
                                <div class="oi-muted" title="{{ $slip->commodity }}">{{ Str::limit($slip->commodity, 30) }}</div>
                            @endif
                        </div>
                    </div>
                </td>
                <td>
                    <span class="oi-items">
                        <span class="oi-caret"><i class="ft-chevron-right"></i></span>
                        <i class="ft-list"></i> {{ $items->count() }} {{ $items->count() == 1 ? 'Item' : 'Items' }}
                    </span>
                </td>
                <td class="text-right">
                    <span class="oi-num">{{ number_format($items->sum('total_weight'), 2) }}</span>
                    <span class="oi-muted">KG</span>
                </td>
                <td class="text-center">
                    <div class="oi-act">
                        <a class="e" title="Edit"
                            onclick="openModal(this,'{{ route('export-outer-item.edit', $ticket->id) }}','Edit Export Outer Items', false)">
                            <i class="ft-edit-2"></i>
                        </a>
                        <a class="d" title="Delete"
                            onclick="deletemodal('{{ route('export-outer-item.destroy', $ticket->id) }}', '{{ route('get.export-outer-item') }}')">
                            <i class="ft-trash-2"></i>
                        </a>
                    </div>
                </td>
            </tr>
            <tr class="oi-child" id="oi-child-{{ $ticket->id }}">
                <td colspan="7">
                    <div class="oi-child-box">
                        <div class="oi-child-title"><i class="ft-list mr-1"></i>Outer Items ({{ $items->count() }})</div>
                        <table class="oi-sub-table">
                            <thead>
                                <tr>
                                    <th>#</th>
                                    <th>Item</th>
                                    <th class="text-right">Weight (KG)</th>
                                    <th class="text-right">Qty</th>
                                    <th class="text-right">Total Weight (KG)</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($items as $i => $item)
                                    <tr>
                                        <td class="text-muted">{{ $i + 1 }}</td>
                                        <td class="oi-name">{{ $item->item_name }}</td>
                                        <td class="text-right">{{ number_format((float) $item->weight, 3) }}</td>
                                        <td class="text-right">{{ number_format((float) $item->qty, 3) }}</td>
                                        <td class="text-right"><span class="oi-num">{{ number_format((float) $item->total_weight, 2) }}</span></td>
                                    </tr>
                                @endforeach
                                <tr>
                                    <td></td>
                                    <td class="oi-name">Total</td>
                                    <td></td>
                                    <td class="text-right oi-num">{{ number_format((float) $items->sum('qty'), 3) }}</td>
                                    <td class="text-right"><span class="oi-num">{{ number_format((float) $items->sum('total_weight'), 2) }}</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7">
                    <div class="oi-empty">
                        <div class="ic"><i class="ft-list"></i></div>
                        <h6>No Export Outer Item records found</h6>
                        <p>Try a different search, or add outer items to a ticket.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $tickets->links() }}
    </div>
</div>

<script>
    // Click a ticket row to expand its outer items
    $(document).off('click.oiChild').on('click.oiChild', '.oi-row.has-child', function(e) {
        if ($(e.target).closest('a, button, input, select').length) return;
        $(this).toggleClass('open');
        var opening = $(this).hasClass('open');
        var $child = $('#' + $(this).data('child'));
        // Parent and child share one highlight block
        if (opening) $child.addClass('open');
        $child.find('.oi-child-box').stop(true, true).slideToggle(200, function() {
            if (!opening) $child.removeClass('open');
        });
    });
</script>

<style>
    .qt-table{margin:0}
    .qt-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .qt-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .qt-table tbody tr{transition:background .15s}
    .qt-table tbody tr:hover{background:#f8faff}
    .qt-id{font-weight:700;color:#4a6cf7}
    .qt-date{font-size:11.5px;color:#94a3b8}
    .qt-buyer{display:flex;align-items:center;gap:10px}
    .qt-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .qt-name{font-weight:600;color:#1e293b}
    .qt-muted{font-size:11.5px;color:#94a3b8}
    .qt-sauda{display:inline-block;background:#f1f5f9;color:#334155;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:600}
    .qt-amt{font-weight:700;color:#1e293b;white-space:nowrap}
    .qt-cur{font-size:11px;color:#94a3b8;font-weight:600;margin-left:3px}
    .qt-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600}
    .qt-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .qt-pill.pending{background:#fff6e5;color:#d97706}
    .qt-pill.approved{background:#e7f8f1;color:#059669}
    .qt-pill.rejected{background:#fdecec;color:#dc2626}
    .qt-pill.other{background:#f1f5f9;color:#64748b}
    .qt-act{display:inline-flex;gap:6px}
    .qt-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .qt-act a i{font-size:15px}
    .qt-act .v{background:#eef1fe;color:#4a6cf7}.qt-act .v:hover{background:#dfe5fd}
    .qt-act .e{background:#e7f8f1;color:#059669}.qt-act .e:hover{background:#d3f2e5}
    .qt-act .d{background:#fdecec;color:#dc2626}.qt-act .d:hover{background:#fbdada}
    .qt-empty{padding:50px 0;text-align:center}
    .qt-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .qt-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .qt-empty p{color:#94a3b8;margin:0}
    #paginationLinks{padding:12px 16px 0}
    .qt-row.has-child{cursor:pointer}
    .qt-table tbody tr.qt-row.open,.qt-table tbody tr.qt-row.open:hover{background:#dbe3ff}
    .qt-row.open>td{border-top:2px solid #4a6cf7 !important;border-bottom:0 !important;font-weight:600}
    .qt-row.open>td:first-child{box-shadow:inset 4px 0 0 #4a6cf7}
    .qt-caret{display:inline-flex;align-items:center;justify-content:center;width:20px;height:20px;border-radius:5px;background:#eef1fe;color:#4a6cf7;font-size:12px;margin-right:6px;transition:transform .2s}
    .qt-row.open .qt-caret{transform:rotate(90deg)}
    .qt-count{display:inline-block;background:#4a6cf7;color:#fff;border-radius:10px;font-size:10.5px;font-weight:700;padding:1px 7px;margin-left:4px}
    .qt-table tbody tr.qt-child:hover{background:transparent}
    .qt-child>td{padding:0 !important;border-top:0 !important;background:transparent}
    .qt-table tbody tr.qt-child.open>td{background:#dbe3ff;box-shadow:inset 4px 0 0 #4a6cf7;border-bottom:2px solid #4a6cf7 !important}
    .qt-child-box{margin:0 14px 14px 52px;border-left:3px solid #4a6cf7;background:#fff;border-radius:0 8px 8px 0;box-shadow:0 2px 8px rgba(30,41,59,.06);overflow:hidden;display:none}
    .qt-child-box .qt-child-title{font-size:12px;font-weight:700;color:#4a6cf7;text-transform:uppercase;letter-spacing:.5px;padding:10px 14px 6px}
    .qt-sub-table{width:100%;margin:0}
    .qt-sub-table th{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;padding:7px 14px;background:#f8fafc;border-bottom:1px solid #eef0f4;white-space:nowrap}
    .qt-sub-table td{font-size:13px;padding:9px 14px;border-top:1px solid #f1f3f7;vertical-align:middle}
</style>
@include('management.layouts.partials.expand-list-dark', ['p' => 'qt'])
<table class="table qt-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="11%">Quotation</th>
            <th width="22%">Buyer</th>
            <th width="18%">Product</th>
            <th width="11%">Exp. Sauda</th>
            <th width="13%" class="text-right">Total Amount</th>
            <th width="10%">Status</th>
            <th width="11%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($quotations) != 0)
            @foreach ($quotations as $key => $quotation)
                @php
                    $status = strtolower($quotation->am_approval_status ?: 'pending');
                    $pill = in_array($status, ['pending', 'approved', 'rejected']) ? $status : 'other';
                    $buyerName = $quotation->buyer->name ?? 'N/A';
                    // All saudas linked to this quotation (both link directions)
                    $sodas = $quotation->exportSodas->toBase()
                        ->when($quotation->exportSoda, fn($c) => $c->push($quotation->exportSoda))
                        ->unique('id')->sortByDesc('id')->values();
                    $soda = $sodas->first();
                @endphp
                <tr class="qt-row {{ $sodas->isNotEmpty() ? 'has-child' : '' }}" data-child="qt-child-{{ $quotation->id }}">
                    <td class="text-muted">{{ ($quotations->firstItem() ?? 1) + $key }}</td>
                    <td>
                        <div class="qt-id">#{{ $quotation->id }}</div>
                        <div class="qt-date">{{ optional($quotation->created_at)->format('d M Y') }}</div>
                    </td>
                    <td>
                        <div class="qt-buyer">
                            <div class="qt-av">{{ strtoupper(mb_substr($buyerName, 0, 1)) }}</div>
                            <div>
                                <div class="qt-name">{{ $buyerName }}</div>
                                <div class="qt-muted">{{ $quotation->company->name ?? 'N/A' }}</div>
                            </div>
                        </div>
                    </td>
                    <td title="{{ $quotation->product->name ?? '' }}">{{ Str::limit($quotation->product->name ?? 'N/A', 30) }}</td>
                    <td>
                        @if ($soda)
                            <span class="qt-caret"><i class="ft-chevron-right"></i></span><span class="qt-sauda">{{ $soda->reference ?: '#' . $soda->id }}</span>
                            @if ($sodas->count() > 1)
                                <span class="qt-count" title="{{ $sodas->count() }} export saudas">+{{ $sodas->count() - 1 }}</span>
                            @endif
                        @else
                            <span class="text-muted">-</span>
                        @endif
                    </td>
                    <td class="text-right">
                        <span class="qt-amt">{{ number_format($quotation->total_amount, 2) }}</span><span class="qt-cur">{{ $quotation->currency->currency_code ?? '' }}</span>
                    </td>
                    <td><span class="qt-pill {{ $pill }}">{{ ucfirst($status) }}</span></td>
                    <td class="text-center">
                        <div class="qt-act">
                            <a class="v" title="View"
                                onclick="openModal(this,'{{ route('quotation.show', $quotation->id) }}','Show Quotation',false,'90%')">
                                <i class="ft-eye"></i>
                            </a>
                            @if (auth()->user()->id == $quotation->created_by)
                                @if ($quotation->am_approval_status === 'pending' || $quotation->am_approval_status === 'reverted')
                                    <a class="e" title="Edit"
                                        onclick="openModal(this,'{{ route('quotation.edit', $quotation->id) }}','Edit Quotation',false,'90%')">
                                        <i class="ft-edit-2"></i>
                                    </a>
                                    <a class="d" title="Delete"
                                        onclick="deletemodal('{{ route('quotation.destroy', $quotation->id) }}','{{ route('get.quotation') }}')">
                                        <i class="ft-trash-2"></i>
                                    </a>
                                @endif
                            @endif
                        </div>
                    </td>
                </tr>
                @if ($sodas->isNotEmpty())
                    <tr class="qt-child" id="qt-child-{{ $quotation->id }}">
                        <td colspan="8">
                            <div class="qt-child-box">
                                <div class="qt-child-title"><i class="ft-git-branch mr-1"></i>Export Saudas ({{ $sodas->count() }})</div>
                                <table class="qt-sub-table">
                                    <thead>
                                        <tr>
                                            <th>Reference</th>
                                            <th>Shipment Period</th>
                                            <th>Incoterm</th>
                                            <th class="text-right">Qty (MT)</th>
                                            <th>Status</th>
                                            <th>Created</th>
                                            <th class="text-center">View</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($sodas as $s)
                                            @php
                                                $sStatus = strtolower($s->am_approval_status ?: 'pending');
                                                $sPill = in_array($sStatus, ['pending', 'approved', 'rejected']) ? $sStatus : 'other';
                                            @endphp
                                            <tr>
                                                <td><span class="qt-sauda">{{ $s->reference ?: '#' . $s->id }}</span></td>
                                                <td>
                                                    {{ $s->shipment_date_from ? \Carbon\Carbon::parse($s->shipment_date_from)->format('d M Y') : '-' }}
                                                    <span class="text-muted">to</span>
                                                    {{ $s->shipment_date_to ? \Carbon\Carbon::parse($s->shipment_date_to)->format('d M Y') : '-' }}
                                                </td>
                                                <td>{{ $s->incoterm->name ?? '-' }}</td>
                                                <td class="text-right">{{ number_format((float) $s->total_qty_mt, 3) }}</td>
                                                <td><span class="qt-pill {{ $sPill }}">{{ ucfirst($sStatus) }}</span></td>
                                                <td>{{ optional($s->created_at)->format('d M Y') }}</td>
                                                <td class="text-center">
                                                    <div class="qt-act">
                                                        <a class="v" title="View Export Sauda"
                                                            onclick="openModal(this,'{{ route('export-soda-field.show', $s->id) }}','Show Export Sauda',false,'90%')">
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
                <td colspan="8">
                    <div class="qt-empty">
                        <div class="ic"><i class="ft-file-text"></i></div>
                        <h6>No quotations found</h6>
                        <p>Try a different search or status, or create a new quotation.</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $quotations->links() }}
    </div>
</div>

<script>
    // Click a quotation row to expand its export saudas
    $(document).off('click.qtChild').on('click.qtChild', '.qt-row.has-child', function(e) {
        if ($(e.target).closest('a, button, input, select').length) return;
        var $row = $(this);
        var $box = $('#' + $row.data('child')).find('.qt-child-box');
        $row.toggleClass('open');
        var opening = $row.hasClass('open');
        var $child = $('#' + $row.data('child'));
        // Parent and child share one highlight block
        if (opening) $child.addClass('open');
        $box.stop(true, true).slideToggle(200, function() {
            if (!opening) $child.removeClass('open');
        });
    });
</script>

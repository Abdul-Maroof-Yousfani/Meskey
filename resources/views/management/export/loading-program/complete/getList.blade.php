<style>
    .lp-table{margin:0}
    .lp-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .lp-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .lp-table tbody tr{transition:background .15s}
    .lp-table tbody tr:hover{background:#f8faff}
    .lp-table tbody tr.lp-child:hover{background:transparent}
    .lp-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .lp-muted{font-size:11.5px;color:#94a3b8}
    .lp-name{font-weight:600;color:#1e293b}
    .lp-chip{display:inline-block;border-radius:6px;padding:2px 8px;font-size:11.5px;font-weight:600;margin:0 4px 4px 0;white-space:nowrap}
    .lp-chip.eo{background:#f1f5f9;color:#334155}
    .lp-chip.do{background:#e7f8f1;color:#059669}
    .lp-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:3px 10px;font-size:11.5px;font-weight:600;white-space:nowrap;margin-top:4px}
    .lp-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .lp-pill.pending{background:#fff6e5;color:#d97706}
    .lp-pill.completed,.lp-pill.accept{background:#e7f8f1;color:#059669}
    .lp-pill.reject{background:#fdecec;color:#dc2626}
    .lp-pill.none{background:#f1f5f9;color:#64748b}
    .lp-trucks.zero{background:#fdecec;color:#dc2626}
    .lp-trucks{display:inline-flex;align-items:center;gap:6px;background:#eef1fe;color:#4a6cf7;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:700;white-space:nowrap}
    .lp-caret{display:inline-flex;transition:transform .2s}
    .lp-row.has-child{cursor:pointer}
    .lp-table tbody tr.lp-row.open,.lp-table tbody tr.lp-row.open:hover{background:#dbe3ff}
    .lp-row.open>td{border-top:2px solid #4a6cf7 !important;border-bottom:0 !important;font-weight:600}
    .lp-row.open>td:first-child{box-shadow:inset 4px 0 0 #4a6cf7}
    .lp-row.open .lp-caret{transform:rotate(90deg)}
    .lp-act{display:inline-flex;gap:6px}
    .lp-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .lp-act a i{font-size:15px}
    .lp-act .v{background:#eef1fe;color:#4a6cf7}.lp-act .v:hover{background:#dfe5fd}
    .lp-act .m{background:#fff6e5;color:#d97706}.lp-act .m:hover{background:#ffedc7}
    .lp-child>td{padding:0 !important;border-top:0 !important;background:transparent}
    .lp-table tbody tr.lp-child.open>td{background:#dbe3ff;box-shadow:inset 4px 0 0 #4a6cf7;border-bottom:2px solid #4a6cf7 !important}
    .lp-child-box{margin:0 14px 14px 52px;border-left:3px solid #4a6cf7;background:#fff;border-radius:0 8px 8px 0;box-shadow:0 2px 8px rgba(30,41,59,.06);overflow:hidden;display:none}
    .lp-child-title{font-size:12px;font-weight:700;color:#4a6cf7;text-transform:uppercase;letter-spacing:.5px;padding:10px 14px 6px}
    .lp-sub-table{width:100%;margin:0}
    .lp-sub-table th{font-size:11px;color:#64748b;text-transform:uppercase;font-weight:600;padding:7px 14px;background:#f8fafc;border-bottom:1px solid #eef0f4;white-space:nowrap}
    .lp-sub-table td{font-size:13px;padding:9px 14px;border-top:1px solid #f1f3f7;vertical-align:middle}
    .lp-empty{padding:50px 0;text-align:center}
    .lp-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .lp-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .lp-empty p{color:#94a3b8;margin:0}
    #paginationLinks{padding:12px 16px 0}
</style>
@include('management.layouts.partials.expand-list-dark', ['p' => 'lp'])
<table class="table lp-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="10%">Program</th>
            <th width="17%">Export Orders</th>
            <th width="17%">Delivery Orders</th>
            <th width="12%">Vessel</th>
            <th width="11%">Trucks</th>
            <th width="15%">Created</th>
            <th width="10%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @if ($loadingPrograms->count() > 0)
            @foreach ($loadingPrograms as $key => $loadingProgram)
                @php
                    $eoReferences = $loadingProgram->exportOrders->map(function ($eo) {
                        return $eo->voucher_no ?? $eo->contract_no ?? 'EO-' . $eo->id;
                    })->toArray();
                    $eoReferences = array_unique(array_filter($eoReferences));

                    $doReferences = $loadingProgram->deliveryOrders->pluck('reference_no')->toArray();
                    $doReferences = array_unique(array_filter($doReferences));

                    $doById = $loadingProgram->deliveryOrders->keyBy('id');
                    $items = $loadingProgram->loadingProgramItems;
                    $lpStatus = strtolower($loadingProgram->status ?? '');
                @endphp
                <tr class="lp-row {{ $items->isNotEmpty() ? 'has-child' : '' }}" data-child="lp-child-{{ $loadingProgram->id }}">
                    <td class="text-muted">{{ ($loadingPrograms->firstItem() ?? 1) + $key }}</td>
                    <td>
                        <div class="lp-ref">#{{ $loadingProgram->id }}</div>
                        @if (in_array($lpStatus, ['pending', 'completed']))
                            <span class="lp-pill {{ $lpStatus }}">{{ ucfirst($lpStatus) }}</span>
                        @endif
                    </td>
                    <td>
                        @forelse ($eoReferences as $ref)
                            <span class="lp-chip eo">{{ $ref }}</span>
                        @empty
                            <span class="text-muted">N/A</span>
                        @endforelse
                    </td>
                    <td>
                        @forelse ($doReferences as $ref)
                            <span class="lp-chip do">{{ $ref }}</span>
                        @empty
                            <span class="text-muted">N/A</span>
                        @endforelse
                    </td>
                    <td>
                        @if ($loadingProgram->vessel_name)
                            <span class="lp-name"><i class="ft-anchor mr-1 text-muted"></i>{{ $loadingProgram->vessel_name }}</span>
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </td>
                    <td>
                        <span class="lp-trucks {{ $items->isEmpty() ? 'zero' : '' }}">
                            @if ($items->isNotEmpty())
                                <span class="lp-caret"><i class="ft-chevron-right"></i></span>
                            @endif
                            <i class="ft-truck"></i> {{ $items->count() }} {{ $items->count() == 1 ? 'Truck' : 'Trucks' }}
                        </span>
                    </td>
                    <td>
                        <div class="lp-name">{{ $loadingProgram->createdBy->name ?? 'N/A' }}</div>
                        <div class="lp-muted">{{ $loadingProgram->created_at->format('d M Y, h:i A') }}</div>
                    </td>
                    <td class="text-center">
                        <div class="lp-act">
                            <a class="v" title="View"
                                onclick="openModal(this,'{{ route('export-loading-program-complete.show', $loadingProgram->id) }}','View Loading Program', false, '90%')">
                                <i class="ft-eye"></i>
                            </a>
                            <a class="m" title="Add Items"
                                onclick="openModal(this,'{{ route('export-loading-program-complete.edit', $loadingProgram->id) }}','Complete Loading Program', false, '90%')">
                                <i class="ft-edit-2"></i>
                            </a>
                        </div>
                    </td>
                </tr>
                @if ($items->isNotEmpty())
                    <tr class="lp-child" id="lp-child-{{ $loadingProgram->id }}">
                        <td colspan="8">
                            <div class="lp-child-box">
                                <div class="lp-child-title"><i class="ft-truck mr-1"></i>Trucks ({{ $items->count() }})</div>
                                <table class="lp-sub-table">
                                    <thead>
                                        <tr>
                                            <th>Ticket No</th>
                                            <th>Truck No</th>
                                            <th>Container No</th>
                                            <th>Driver</th>
                                            <th>Delivery Order</th>
                                            <th>Location</th>
                                            <th class="text-right">Qty</th>
                                            <th>Dispatch QC</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach ($items as $item)
                                            @php
                                                $qc = $item->exportDispatchQc;
                                                $qcStatus = $qc ? strtolower($qc->status) : null;
                                            @endphp
                                            <tr>
                                                <td><span class="lp-ref">{{ $item->transaction_number ?? '-' }}</span></td>
                                                <td class="lp-name">{{ $item->truck_number ?? '-' }}</td>
                                                <td>{{ $item->container_number ?: '-' }}</td>
                                                <td>
                                                    <div>{{ $item->driver_name ?: '-' }}</div>
                                                    @if ($item->contact_details)
                                                        <div class="lp-muted">{{ $item->contact_details }}</div>
                                                    @endif
                                                </td>
                                                <td>{{ $doById->get($item->delivery_order_id)?->reference_no ?? '-' }}</td>
                                                <td>{{ $item->arrivalLocation->name ?? '-' }}</td>
                                                <td class="text-right">{{ $item->qty !== null ? number_format((float) $item->qty, 3) : '-' }}</td>
                                                <td>
                                                    @if ($qcStatus === 'accept')
                                                        <span class="lp-pill accept" style="margin-top:0">Accepted</span>
                                                    @elseif ($qcStatus === 'reject')
                                                        <span class="lp-pill reject" style="margin-top:0">Rejected</span>
                                                    @elseif ($qcStatus)
                                                        <span class="lp-pill none" style="margin-top:0">{{ ucfirst($qcStatus) }}</span>
                                                    @else
                                                        <span class="lp-pill pending" style="margin-top:0">Pending</span>
                                                    @endif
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
                    <div class="lp-empty">
                        <div class="ic"><i class="ft-clipboard"></i></div>
                        <h6>No Pending Loading Programs found</h6>
                        <p>Try a different search. All loading programs may already be completed.</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $loadingPrograms->links() }}
    </div>
</div>

<script>
    // Click a loading program row to expand its trucks
    $(document).off('click.lpcChild').on('click.lpcChild', '.lp-row.has-child', function(e) {
        if ($(e.target).closest('a, button, input, select').length) return;
        $(this).toggleClass('open');
        var opening = $(this).hasClass('open');
        var $child = $('#' + $(this).data('child'));
        // Parent and child share one highlight block
        if (opening) $child.addClass('open');
        $child.find('.lp-child-box').stop(true, true).slideToggle(200, function() {
            if (!opening) $child.removeClass('open');
        });
    });
</script>

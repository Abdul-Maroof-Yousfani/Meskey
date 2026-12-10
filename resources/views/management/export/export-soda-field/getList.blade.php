<style>
    .sf-table{margin:0}
    .sf-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .sf-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .sf-table tbody tr{transition:background .15s}
    .sf-table tbody tr:hover{background:#f8faff}
    .sf-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .sf-muted{font-size:11.5px;color:#94a3b8}
    .sf-buyer{display:flex;align-items:center;gap:10px}
    .sf-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .sf-name{font-weight:600;color:#1e293b}
    .sf-ship{white-space:nowrap}
    .sf-ship i{color:#94a3b8;margin-right:4px}
    .sf-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .sf-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .sf-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .sf-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .sf-pill.pending{background:#fff6e5;color:#d97706}
    .sf-pill.approved{background:#e7f8f1;color:#059669}
    .sf-pill.rejected{background:#fdecec;color:#dc2626}
    .sf-pill.reverted{background:#e8f4fd;color:#0284c7}
    .sf-act{display:inline-flex;gap:6px}
    .sf-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .sf-act a i{font-size:15px}
    .sf-act .v{background:#eef1fe;color:#4a6cf7}.sf-act .v:hover{background:#dfe5fd}
    .sf-act .e{background:#e7f8f1;color:#059669}.sf-act .e:hover{background:#d3f2e5}
    .sf-act .d{background:#fdecec;color:#dc2626}.sf-act .d:hover{background:#fbdada}
    .sf-empty{padding:50px 0;text-align:center}
    .sf-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .sf-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .sf-empty p{color:#94a3b8;margin:0}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table sf-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="13%">Reference</th>
            <th width="20%">Buyer</th>
            <th width="16%">Commodity</th>
            <th width="13%">Shipment</th>
            <th width="9%" class="text-right">Price</th>
            <th width="9%" class="text-right">Quantity</th>
            <th width="7%">Status</th>
            <th width="9%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($export_soda_fields) != 0)
            @foreach ($export_soda_fields as $key => $exportSoda)
                @php
                    $rawStatus = strtolower($exportSoda->am_approval_status ?? $exportSoda->status ?? 'pending');
                    $stage = method_exists($exportSoda, 'getCurrentPendingStage') ? $exportSoda->getCurrentPendingStage() : null;
                    if ($rawStatus === 'approved') {
                        $displayStatus = 'Approved';
                        $pill = 'approved';
                    } elseif ($rawStatus === 'rejected') {
                        $displayStatus = 'Rejected';
                        $pill = 'rejected';
                    } elseif ($rawStatus === 'reverted') {
                        $displayStatus = 'Reverted';
                        $pill = 'reverted';
                    } elseif ($stage && $stage > 1) {
                        $displayStatus = 'Pending Stage ' . $stage;
                        $pill = 'pending';
                    } elseif (str_starts_with($rawStatus, 'pending stage')) {
                        $displayStatus = ucwords($rawStatus);
                        $pill = 'pending';
                    } else {
                        $displayStatus = 'Pending';
                        $pill = 'pending';
                    }
                    $buyerName = ucfirst($exportSoda->buyer->name ?? 'N/A');
                    $firstPacking = $exportSoda->packingItems->first();
                    $packCount = $exportSoda->packingItems->count();
                    $linkedQuotationId = $exportSoda->quotation_id ?? $exportSoda->quotationBySoda?->id;
                @endphp
                <tr>
                    <td class="text-muted">{{ ($export_soda_fields->firstItem() ?? 1) + $key }}</td>
                    <td>
                        <div class="sf-ref">{{ $exportSoda->reference }}</div>
                        <div class="sf-muted">{{ optional($exportSoda->created_at)->format('d M Y') }}</div>
                    </td>
                    <td>
                        <div class="sf-buyer">
                            <div class="sf-av">{{ strtoupper(mb_substr($buyerName, 0, 1)) }}</div>
                            <div>
                                <div class="sf-name" title="{{ $buyerName }}">{{ Str::limit($buyerName, 30) }}</div>
                                <div class="sf-muted">{{ $linkedQuotationId ? 'Quotation #' . $linkedQuotationId : 'No quotation' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div title="{{ $exportSoda->product->name ?? '' }}">{{ Str::limit($exportSoda->product->name ?? 'N/A', 30) }}</div>
                        <div class="sf-muted">
                            {{ $firstPacking->bagPacking->name ?? 'N/A' }}
                            @if ($packCount > 1)
                                <span class="sf-tag" title="{{ $packCount }} packing items">+{{ $packCount - 1 }}</span>
                            @endif
                        </div>
                    </td>
                    <td class="sf-ship">
                        <i class="ft-calendar"></i>{{ $exportSoda->shipment_date_from ? $exportSoda->shipment_date_from->format('d M') : 'N/A' }} -
                        {{ $exportSoda->shipment_date_to ? $exportSoda->shipment_date_to->format('d M Y') : 'N/A' }}
                    </td>
                    <td class="text-right">
                        <div class="sf-num">{{ number_format($firstPacking->rate ?? 0, 2) }}</div>
                        <div class="sf-muted">{{ $exportSoda->incoterm->name ?? '' }}</div>
                    </td>
                    <td class="text-right">
                        <span class="sf-num">{{ number_format($exportSoda->packingItems->sum('metric_tons'), 3) }}</span>
                        <span class="sf-muted">MT</span>
                    </td>
                    <td><span class="sf-pill {{ $pill }}">{{ $displayStatus }}</span></td>
                    <td class="text-center">
                        <div class="sf-act">
                            <a class="v" title="Show"
                                onclick="openModal(this,'{{ route('export-soda-field.show', $exportSoda->id) }}','Show Export Sauda',false,'90%')">
                                <i class="ft-eye"></i>
                            </a>
                            @if(in_array(strtolower($exportSoda->am_approval_status ?? 'pending'), ['pending', 'reverted']) || str_starts_with(strtolower($exportSoda->am_approval_status ?? ''), 'pending'))
                                <a class="e" title="Edit"
                                    onclick="openModal(this,'{{ route('export-soda-field.edit', $exportSoda->id) }}','Edit Export Sauda',false,'90%')">
                                    <i class="ft-edit-2"></i>
                                </a>
                                <a class="d" title="Delete"
                                    onclick="deletemodal('{{ route('export-soda-field.destroy', $exportSoda->id) }}','{{ route('get.export-soda-field') }}')">
                                    <i class="ft-trash-2"></i>
                                </a>
                            @endif
                        </div>
                    </td>
                </tr>
            @endforeach
        @else
            <tr>
                <td colspan="9">
                    <div class="sf-empty">
                        <div class="ic"><i class="ft-briefcase"></i></div>
                        <h6>No export saudas found</h6>
                        <p>Try a different search or status, or create a new export sauda.</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $export_soda_fields->links() }}
    </div>
</div>

<script>
    function updateSaudaStatus(url, status) {
        let title = status === 'rejected' ? 'Are you sure you want to reject?' : 'Are you sure you want to approve?';

        Swal.fire({
            title: title,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#3085d6',
            cancelButtonColor: '#d33',
            confirmButtonText: 'Yes, proceed!'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: url,
                    type: 'POST',
                    data: {
                        _token: '{{ csrf_token() }}',
                        status: status
                    },
                    success: function (response) {
                        if (response.success) {
                            location.reload();
                        } else {
                            toastr.error(response.message);
                        }
                    },
                    error: function (xhr) {
                        toastr.error('Something went wrong');
                    }
                });
            }
        });
    }
</script>

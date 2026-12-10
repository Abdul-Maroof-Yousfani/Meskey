<style>
    .dc-table{margin:0}
    .dc-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .dc-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .dc-table tbody tr{transition:background .15s}
    .dc-table tbody tr:hover{background:#f8faff}
    .dc-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .dc-muted{font-size:11.5px;color:#94a3b8}
    .dc-buyer{display:flex;align-items:center;gap:10px}
    .dc-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .dc-name{font-weight:600;color:#1e293b}
    .dc-ship{white-space:nowrap}
    .dc-ship i{color:#94a3b8;margin-right:4px}
    .dc-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .dc-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .dc-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .dc-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .dc-pill.pending{background:#fff6e5;color:#d97706}
    .dc-pill.approved{background:#e7f8f1;color:#059669}
    .dc-pill.rejected{background:#fdecec;color:#dc2626}
    .dc-pill.reverted{background:#e8f4fd;color:#0284c7}
    .dc-act{display:inline-flex;gap:6px}
    .dc-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .dc-act a i{font-size:15px}
    .dc-act .v{background:#eef1fe;color:#4a6cf7}.dc-act .v:hover{background:#dfe5fd}
    .dc-act .e{background:#e7f8f1;color:#059669}.dc-act .e:hover{background:#d3f2e5}
    .dc-act .d{background:#fdecec;color:#dc2626}.dc-act .d:hover{background:#fbdada}
    .dc-empty{padding:50px 0;text-align:center}
    .dc-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .dc-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .dc-empty p{color:#94a3b8;margin:0}
    .dc-flag{display:inline-block;margin-top:4px;border-radius:20px;padding:2px 9px;font-size:11px;font-weight:600}
    .dc-flag.cancel{background:#fdecec;color:#dc2626}
    .dc-flag.cont{background:#eef1fe;color:#4a6cf7}
    .dc-act .g{background:#e7f8f1;color:#059669}.dc-act .g:hover{background:#d3f2e5}
    .dc-chip{display:inline-block;border-radius:6px;padding:2px 8px;font-size:11.5px;font-weight:600;margin:0 4px 4px 0;background:#f1f5f9;color:#334155}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table dc-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="15%">DC No</th>
            <th width="17%">Customer</th>
            <th width="22%">Commodity / Product</th>
            <th width="14%">Delivery Order</th>
            <th width="10%">Dispatch Date</th>
            <th width="8%">Status</th>
            <th width="10%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($groupedDeliveryChallans as $key => $group)
            @php
                $status = strtolower((string) ($group['status'] ?? 'pending'));
                $pill = in_array($status, ['approved', 'rejected', 'reverted']) ? $status : 'pending';
                $customerName = get_customer_name($group['customer_id']) ?: '-';
                $acceptedQcId = collect($group['items'])->pluck('accepted_qc_id')->filter()->unique()->first();
            @endphp
            <tr>
                <td class="text-muted">{{ ($DeliveryChallans->firstItem() ?? 1) + $key }}</td>
                <td>
                    <div class="dc-ref">{{ $group['so_no'] }}</div>
                    <div class="dc-muted">{{ \Carbon\Carbon::parse($group['created_at'])->format('d M Y, h:i A') }}</div>
                </td>
                <td>
                    <div class="dc-buyer">
                        <div class="dc-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                        <div class="dc-name" title="{{ $customerName }}">{{ Str::limit($customerName, 28) }}</div>
                    </div>
                </td>
                <td>
                    @foreach ($group['items'] as $itemRow)
                        <span class="dc-chip" title="{{ $itemRow['name'] }}">{{ Str::limit($itemRow['name'], 32) }}</span>
                    @endforeach
                </td>
                <td>
                    @forelse ($group['do_refs'] ?? [] as $ref)
                        <span class="dc-chip">{{ $ref }}</span>
                    @empty
                        <span class="text-muted">-</span>
                    @endforelse
                </td>
                <td class="dc-ship">
                    <i class="ft-calendar"></i>{{ $group['delivery_date'] ? \Carbon\Carbon::parse($group['delivery_date'])->format('d M Y') : '-' }}
                </td>
                <td><span class="dc-pill {{ $pill }}">{{ ucfirst($status) }}</span></td>
                <td class="text-center">
                    <div class="dc-act">
                        <a class="v" title="View"
                            onclick="openModal(this,'{{ route('export-delivery-challan.view', ['delivery_challan' => $group['id']]) }}','View Export Delivery Challan', false, '60%')">
                            <i class="ft-eye"></i>
                        </a>
                        @if ($status === 'approved' && $acceptedQcId)
                            <a class="g" title="Gate Out Pass"
                                onclick="openModal(this,'{{ route('export.get.dispatch-qc.gate-out', $acceptedQcId) }}?delivery_challan_id={{ $group['id'] }}', 'Export Gate Out', true, '100%')">
                                <i class="ft-log-out"></i>
                            </a>
                        @endif
                        @if (auth()->user()->id == $group['created_by_id'])
                            @if ($group['status'] === 'pending' || $group['status'] === 'reverted')
                                <a class="e" title="Edit"
                                    onclick="openModal(this,'{{ route('export-delivery-challan.edit', ['export_delivery_challan' => $group['id']]) }}','Edit Export Delivery Challan', false, '60%')">
                                    <i class="ft-edit-2"></i>
                                </a>
                                <a class="d" title="Delete"
                                    onclick="deletemodal('{{ route('export-delivery-challan.destroy', ['export_delivery_challan' => $group['id']]) }}', '{{ route('get.export-delivery-challan.list') }}')">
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
                    <div class="dc-empty">
                        <div class="ic"><i class="ft-file-text"></i></div>
                        <h6>No Export Delivery Challan found</h6>
                        <p>Try a different search or status, or create a new delivery challan.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $DeliveryChallans->links() }}
    </div>
</div>

<script>
    function confirmDelete(form) {
        Swal.fire({
            title: 'Are you sure?',
            text: "This inquiry will be deleted permanently!",
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Yes, delete it!',
            cancelButtonText: 'Cancel',
            reverseButtons: true
        }).then((result) => {
            if (result.isConfirmed) {
                form.submit();
            }
        });
    }
</script>

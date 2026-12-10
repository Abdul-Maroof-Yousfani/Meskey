<style>
    .ci-table{margin:0}
    .ci-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .ci-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .ci-table tbody tr{transition:background .15s}
    .ci-table tbody tr:hover{background:#f8faff}
    .ci-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .ci-muted{font-size:11.5px;color:#94a3b8}
    .ci-buyer{display:flex;align-items:center;gap:10px}
    .ci-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .ci-name{font-weight:600;color:#1e293b}
    .ci-ship{white-space:nowrap}
    .ci-ship i{color:#94a3b8;margin-right:4px}
    .ci-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .ci-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .ci-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .ci-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .ci-pill.pending{background:#fff6e5;color:#d97706}
    .ci-pill.approved{background:#e7f8f1;color:#059669}
    .ci-pill.rejected{background:#fdecec;color:#dc2626}
    .ci-pill.reverted{background:#e8f4fd;color:#0284c7}
    .ci-act{display:inline-flex;gap:6px}
    .ci-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .ci-act a i{font-size:15px}
    .ci-act .v{background:#eef1fe;color:#4a6cf7}.ci-act .v:hover{background:#dfe5fd}
    .ci-act .e{background:#e7f8f1;color:#059669}.ci-act .e:hover{background:#d3f2e5}
    .ci-act .d{background:#fdecec;color:#dc2626}.ci-act .d:hover{background:#fbdada}
    .ci-empty{padding:50px 0;text-align:center}
    .ci-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .ci-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .ci-empty p{color:#94a3b8;margin:0}
    .ci-flag{display:inline-block;margin-top:4px;border-radius:20px;padding:2px 9px;font-size:11px;font-weight:600}
    .ci-flag.cancel{background:#fdecec;color:#dc2626}
    .ci-flag.cont{background:#eef1fe;color:#4a6cf7}
    .ci-act .g{background:#e7f8f1;color:#059669}.ci-act .g:hover{background:#d3f2e5}
    .ci-chip{display:inline-block;border-radius:6px;padding:2px 8px;font-size:11.5px;font-weight:600;margin:0 4px 4px 0;background:#f1f5f9;color:#334155}
    .ci-amt{font-weight:700;color:#1e293b;white-space:nowrap;font-size:14px}
    .ci-cur{font-size:11px;color:#94a3b8;font-weight:700;margin-right:3px}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table ci-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="15%">Invoice No</th>
            <th width="15%">Export Order</th>
            <th width="14%">Bill Of Lading</th>
            <th width="18%">Customer</th>
            <th width="12%" class="text-right">Amount</th>
            <th width="8%">Status</th>
            <th width="12%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($invoices as $key => $invoice)
            @php
                $computedPreview = $invoice->computed_preview ?? [];
                $status = strtolower((string) ($invoice->am_approval_status ?? 'pending'));
                $pill = in_array($status, ['approved', 'rejected', 'reverted']) ? $status : 'pending';
                $customerName = $computedPreview['customer_name'] ?? 'N/A';
                $ciNo = $invoice->invoice_no ?? $invoice->commercial_invoice_no;
            @endphp
            <tr>
                <td class="text-muted">{{ $invoices->firstItem() + $key }}</td>
                <td>
                    <div class="ci-ref">{{ $ciNo }}</div>
                    @if ($invoice->invoice_no && $invoice->commercial_invoice_no && $invoice->invoice_no !== $invoice->commercial_invoice_no)
                        <div class="ci-muted">{{ $invoice->commercial_invoice_no }}</div>
                    @endif
                    <div class="ci-muted">{{ $invoice->invoice_date ? \Carbon\Carbon::parse($invoice->invoice_date)->format('d M Y') : 'N/A' }}</div>
                </td>
                <td>
                    <div class="ci-name">{{ $invoice->exportOrder->voucher_no ?? 'N/A' }}</div>
                    @if ($invoice->exportOrder?->contract_no)
                        <div class="ci-muted">Contract: {{ $invoice->exportOrder->contract_no }}</div>
                    @endif
                </td>
                <td>
                    <span class="ci-chip"><i class="ft-anchor mr-1"></i>{{ $invoice->billOfLading->bill_no ?? ($invoice->bill_of_lading_no ?? 'N/A') }}</span>
                </td>
                <td>
                    <div class="ci-buyer">
                        <div class="ci-av">{{ strtoupper(mb_substr($customerName, 0, 1)) }}</div>
                        <div class="ci-name" title="{{ $customerName }}">{{ Str::limit($customerName, 28) }}</div>
                    </div>
                </td>
                <td class="text-right">
                    <span class="ci-cur">{{ $computedPreview['currency_code'] ?? 'USD' }}</span><span class="ci-amt">{{ number_format((float) ($computedPreview['total_amount'] ?? 0), 2) }}</span>
                </td>
                <td><span class="ci-pill {{ $pill }}">{{ ucfirst($status) }}</span></td>
                <td class="text-center">
                    <div class="ci-act">
                        <a class="v" title="View"
                            onclick="openModal(this,'{{ route('commercial-invoice.show', $invoice->id) }}','Show Commercial Invoice',false,'95%')">
                            <i class="ft-eye"></i>
                        </a>
                        @if ($invoice->am_approval_status === 'approved')
                            <a class="g" title="Print"
                                onclick="openModal(this,'{{ route('commercial-invoice.show', $invoice->id) }}?print=1','Print Commercial Invoice',true,'95%')">
                                <i class="ft-printer"></i>
                            </a>
                        @endif
                        @if (auth()->user()->id == $invoice->created_by)
                            @if ($invoice->am_approval_status === 'pending' || $invoice->am_approval_status === 'reverted')
                                <a class="e" title="Edit"
                                    onclick="openModal(this,'{{ route('commercial-invoice.edit', $invoice->id) }}','Edit Commercial Invoice',false,'95%')">
                                    <i class="ft-edit-2"></i>
                                </a>
                                <a class="d" title="Delete"
                                    onclick="deletemodal('{{ route('commercial-invoice.destroy', $invoice->id) }}','{{ route('get.commercial-invoice') }}')">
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
                    <div class="ci-empty">
                        <div class="ic"><i class="ft-dollar-sign"></i></div>
                        <h6>No commercial invoices found</h6>
                        <p>Try a different search or status, or create a new commercial invoice.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $invoices->links() }}
    </div>
</div>

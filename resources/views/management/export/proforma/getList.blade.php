<style>
    .pf-table{margin:0}
    .pf-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .pf-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .pf-table tbody tr{transition:background .15s}
    .pf-table tbody tr:hover{background:#f8faff}
    .pf-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .pf-eo{font-weight:600;color:#1e293b;white-space:nowrap}
    .pf-muted{font-size:11.5px;color:#94a3b8}
    .pf-buyer{display:flex;align-items:center;gap:10px}
    .pf-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .pf-name{font-weight:600;color:#1e293b}
    .pf-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .pf-term{display:inline-block;background:#f1f5f9;color:#334155;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:600}
    .pf-act{display:inline-flex;gap:6px}
    .pf-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .pf-act a i{font-size:15px}
    .pf-act .v{background:#eef1fe;color:#4a6cf7}.pf-act .v:hover{background:#dfe5fd}
    .pf-act .e{background:#e7f8f1;color:#059669}.pf-act .e:hover{background:#d3f2e5}
    .pf-act .p{background:#f1f5f9;color:#475569}.pf-act .p:hover{background:#e2e8f0}
    .pf-act .d{background:#fdecec;color:#dc2626}.pf-act .d:hover{background:#fbdada}
    .pf-empty{padding:50px 0;text-align:center}
    .pf-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .pf-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .pf-empty p{color:#94a3b8;margin:0}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table pf-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="13%">Proforma</th>
            <th width="14%">Export Order</th>
            <th width="19%">Buyer</th>
            <th width="17%">Product</th>
            <th width="10%" class="text-right">Quantity</th>
            <th width="11%">Mode of Terms</th>
            <th width="12%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @if (count($proformas) != 0)
            @foreach ($proformas as $key => $proforma)
                @php
                    $eo = $proforma->exportOrder;
                    $buyerName = $eo?->buyer?->name ?? 'N/A';
                @endphp
                <tr>
                    <td class="text-muted">{{ ($proformas->firstItem() ?? 1) + $key }}</td>
                    <td>
                        <div class="pf-ref">{{ $proforma->proforma_no ?? '-' }}</div>
                        <div class="pf-muted">{{ $proforma->proforma_date ? \Carbon\Carbon::parse($proforma->proforma_date)->format('d M Y') : '-' }}</div>
                    </td>
                    <td>
                        <div class="pf-eo">{{ $eo?->voucher_no ?? 'N/A' }}</div>
                        @if ($eo?->contract_no)
                            <div class="pf-muted">Contract: {{ $eo->contract_no }}</div>
                        @endif
                    </td>
                    <td>
                        <div class="pf-buyer">
                            <div class="pf-av">{{ strtoupper(mb_substr($buyerName, 0, 1)) }}</div>
                            <div class="pf-name" title="{{ $buyerName }}">{{ Str::limit($buyerName, 30) }}</div>
                        </div>
                    </td>
                    <td>
                        <div title="{{ $eo?->product?->name ?? '' }}">{{ Str::limit($eo?->product?->name ?? 'N/A', 30) }}</div>
                        <div class="pf-muted">{{ collect([$eo?->incoterm?->name, $eo?->currency?->currency_code])->filter()->implode(' · ') }}</div>
                    </td>
                    <td class="text-right">
                        <span class="pf-num">{{ $eo ? number_format($eo->packingItems->sum('metric_tons'), 3) : '-' }}</span>
                        <span class="pf-muted">MT</span>
                    </td>
                    <td>
                        @if ($eo?->modeOfTerm?->name)
                            <span class="pf-term">{{ $eo->modeOfTerm->name }}</span>
                        @else
                            <span class="text-muted">N/A</span>
                        @endif
                    </td>
                    <td class="text-center">
                        <div class="pf-act">
                            @canAccess('proforma-show')
                            <a class="v" title="Show"
                                onclick="openModal(this,'{{ route('proforma.show', $proforma->id) }}','Show Proforma',false,'90%')">
                                <i class="ft-eye"></i></a>
                            @endcanAccess

                            @canAccess('proforma-edit')
                            <a class="e" title="Edit"
                                onclick="openModal(this,'{{ route('proforma.edit', $proforma->id) }}','Edit Proforma',false,'90%')">
                                <i class="ft-edit-2"></i></a>
                            @endcanAccess

                            <a class="p" href="{{ route('proforma.print', $proforma->id) }}" target="_blank" title="Print Proforma">
                                <i class="ft-printer"></i></a>

                            @canAccess('proforma-delete')
                            <a class="d" title="Delete"
                                onclick="deletemodal('{{ route('proforma.destroy', $proforma->id) }}','{{ route('get.proforma') }}')">
                                <i class="ft-trash-2"></i></a>
                            @endcanAccess
                        </div>
                    </td>
                </tr>
            @endforeach
        @else
            <tr>
                <td colspan="8">
                    <div class="pf-empty">
                        <div class="ic"><i class="ft-file-text"></i></div>
                        <h6>No proformas found</h6>
                        <p>Try a different search, or create a new proforma.</p>
                    </div>
                </td>
            </tr>
        @endif
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $proformas->links() }}
    </div>
</div>

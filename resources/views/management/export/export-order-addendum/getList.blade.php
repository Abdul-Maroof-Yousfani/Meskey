<style>
    .ad-table{margin:0}
    .ad-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .ad-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .ad-table tbody tr{transition:background .15s}
    .ad-table tbody tr:hover{background:#f8faff}
    .ad-ref{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .ad-muted{font-size:11.5px;color:#94a3b8}
    .ad-buyer{display:flex;align-items:center;gap:10px}
    .ad-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .ad-name{font-weight:600;color:#1e293b}
    .ad-ship{white-space:nowrap}
    .ad-ship i{color:#94a3b8;margin-right:4px}
    .ad-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .ad-tag{display:inline-block;background:#f1f5f9;color:#475569;border-radius:5px;padding:1px 6px;font-size:10.5px;font-weight:700;margin-left:4px}
    .ad-pill{display:inline-flex;align-items:center;gap:6px;border-radius:20px;padding:4px 11px;font-size:12px;font-weight:600;white-space:nowrap}
    .ad-pill:before{content:"";width:7px;height:7px;border-radius:50%;background:currentColor}
    .ad-pill.pending{background:#fff6e5;color:#d97706}
    .ad-pill.approved{background:#e7f8f1;color:#059669}
    .ad-pill.rejected{background:#fdecec;color:#dc2626}
    .ad-pill.reverted{background:#e8f4fd;color:#0284c7}
    .ad-act{display:inline-flex;gap:6px}
    .ad-act a{width:32px;height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s}
    .ad-act a i{font-size:15px}
    .ad-act .v{background:#eef1fe;color:#4a6cf7}.ad-act .v:hover{background:#dfe5fd}
    .ad-act .e{background:#e7f8f1;color:#059669}.ad-act .e:hover{background:#d3f2e5}
    .ad-act .d{background:#fdecec;color:#dc2626}.ad-act .d:hover{background:#fbdada}
    .ad-empty{padding:50px 0;text-align:center}
    .ad-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .ad-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .ad-empty p{color:#94a3b8;margin:0}
    .ad-remarks{font-size:12.5px;color:#475569;line-height:1.4;max-width:320px}
    #paginationLinks{padding:12px 16px 0}
</style>
<table class="table ad-table">
    <thead>
        <tr>
            <th width="4%">#</th>
            <th width="15%">Export Order</th>
            <th width="17%">Buyer</th>
            <th width="17%">Product</th>
            <th width="22%">Remarks</th>
            <th width="8%">Status</th>
            <th width="11%">Created</th>
            <th width="6%" class="text-center">Action</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($addendums as $key => $addendum)
            @php
                $eo = $addendum->exportOrder;
                $buyerName = $eo?->buyer?->name ?? '-';
                $status = strtolower((string) ($addendum->am_approval_status ?? 'pending'));
                $pill = in_array($status, ['approved', 'rejected', 'reverted']) ? $status : 'pending';
            @endphp
            <tr>
                <td class="text-muted">{{ $addendums->firstItem() + $key }}</td>
                <td>
                    <div class="ad-ref">{{ $eo?->voucher_no ?? '-' }}</div>
                    @if ($eo?->contract_no)
                        <div class="ad-muted">Contract: {{ $eo->contract_no }}</div>
                    @endif
                </td>
                <td>
                    <div class="ad-buyer">
                        <div class="ad-av">{{ strtoupper(mb_substr($buyerName, 0, 1)) }}</div>
                        <div class="ad-name" title="{{ $buyerName }}">{{ Str::limit($buyerName, 28) }}</div>
                    </div>
                </td>
                <td>
                    <div title="{{ $eo?->product?->name ?? '' }}">{{ Str::limit($eo?->product?->name ?? '-', 30) }}</div>
                    @if ($eo)
                        <div class="ad-muted">{{ number_format($eo->packingItems->sum('metric_tons'), 3) }} MT</div>
                    @endif
                </td>
                <td><div class="ad-remarks" title="{{ $addendum->remarks }}">{{ Str::limit($addendum->remarks, 80) ?: '-' }}</div></td>
                <td><span class="ad-pill {{ $pill }}">{{ ucfirst($status) }}</span></td>
                <td>
                    <div class="ad-name">{{ $addendum->creator->name ?? '-' }}</div>
                    <div class="ad-muted">{{ $addendum->created_at->format('d M Y') }}</div>
                </td>
                <td class="text-center">
                    <div class="ad-act">
                        <a class="v" title="Show"
                            onclick="openModal(this,'{{ route('export-order-addendum.show', $addendum->id) }}','Show Addendum',false,'50%')">
                            <i class="ft-eye"></i>
                        </a>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="8">
                    <div class="ad-empty">
                        <div class="ic"><i class="ft-file-plus"></i></div>
                        <h6>No addendums found</h6>
                        <p>Try a different search or status, or create a new addendum.</p>
                    </div>
                </td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $addendums->links() }}
    </div>
</div>

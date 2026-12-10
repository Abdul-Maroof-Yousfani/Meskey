@extends('management.layouts.master')
@section('title')
    Proforma
@endsection
@section('content')
<style>
    .se-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .se-head h2{margin:0}
    .se-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .se-back{border-radius:8px;padding:9px 16px;font-weight:600;background:#fff;color:#4a6cf7 !important;border:1px solid #4a6cf7;box-shadow:0 2px 8px rgba(74,108,247,.15);transition:background .15s,color .15s}
    .se-back:hover{background:#4a6cf7;color:#fff !important}
    .se-bar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px;background:#fff;border-radius:12px;padding:14px 18px;margin-bottom:18px;box-shadow:0 2px 10px rgba(30,41,59,.06)}
    .se-count{font-weight:600;color:#1e293b}
    .se-count span{display:inline-block;background:#eef1fe;color:#4a6cf7;border-radius:20px;padding:2px 10px;font-size:12px;font-weight:700;margin-left:6px}
    .se-search{display:flex;align-items:stretch;width:340px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .se-search:focus-within{border-color:#4a6cf7}
    .se-search .se-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .se-search .form-control{height:38px;margin:0;border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    .se-search button{border:0;background:#4a6cf7;color:#fff;padding:0 14px;font-weight:600;font-size:13px}
    .se-search a.se-clear{display:flex;align-items:center;padding:0 10px;color:#94a3b8}
    @media (max-width:767px){.se-search{width:100%}}
    .se-tcard{background:#fff;border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .se-table{margin:0}
    .se-table thead th{background:#f8fafc;color:#64748b;font-size:11.5px;text-transform:uppercase;letter-spacing:.5px;font-weight:600;border-bottom:1px solid #eef0f4;border-top:0;padding:12px 14px;white-space:nowrap}
    .se-table tbody td{vertical-align:middle;padding:12px 14px;border-top:1px solid #f1f3f7}
    .se-table tbody tr{transition:background .15s}
    .se-table tbody tr:hover{background:#f8faff}
    .se-vno{font-weight:700;color:#4a6cf7;white-space:nowrap}
    .se-muted{font-size:11.5px;color:#94a3b8}
    .se-buyer{display:flex;align-items:center;gap:10px}
    .se-av{width:34px;height:34px;border-radius:50%;background:#eef1fe;color:#4a6cf7;font-weight:700;display:flex;align-items:center;justify-content:center;flex-shrink:0;font-size:13px}
    .se-name{font-weight:600;color:#1e293b}
    .se-num{font-weight:700;color:#1e293b;white-space:nowrap}
    .se-term{display:inline-block;background:#f1f5f9;color:#334155;border-radius:6px;padding:3px 8px;font-size:12px;font-weight:600}
    .se-act{display:inline-flex;gap:6px}
    .se-act a{height:32px;border-radius:8px;display:inline-flex;align-items:center;justify-content:center;cursor:pointer;transition:background .15s;padding:0 10px;font-size:12.5px;font-weight:600;white-space:nowrap}
    .se-act .v{width:32px;padding:0;background:#eef1fe;color:#4a6cf7}.se-act .v:hover{background:#dfe5fd}
    .se-act .c{background:#4a6cf7;color:#fff !important}.se-act .c:hover{background:#3b5be0}
    .se-pages{padding:12px 16px 0;display:flex;justify-content:flex-end}
    .se-empty{padding:50px 0;text-align:center}
    .se-empty .ic{width:70px;height:70px;border-radius:50%;background:#f1f5f9;color:#94a3b8;display:inline-flex;align-items:center;justify-content:center;font-size:30px;margin-bottom:12px}
    .se-empty h6{color:#334155;font-weight:600;margin-bottom:4px}
    .se-empty p{color:#94a3b8;margin:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="se-head">
            <div>
                <h2 class="page-title">Select Export Order For Proforma</h2>
                <div class="se-sub">Approved export orders that do not have a proforma yet</div>
            </div>
            <a href="{{ route('proforma.index') }}" class="btn se-back"><i class="ft-arrow-left mr-1"></i> Back to Proforma</a>
        </div>

        <form method="GET" action="{{ route('proforma.select.export-order') }}" class="se-bar">
            <div class="se-count">Export Orders<span>{{ $export_orders->total() }}</span></div>
            <div class="se-search">
                <span class="se-search-ic"><i class="ft-search"></i></span>
                <input type="text" class="form-control" name="search" value="{{ request('search') }}"
                    placeholder="Search order, contract, buyer, product">
                @if (request()->filled('search'))
                    <a href="{{ route('proforma.select.export-order') }}" class="se-clear" title="Clear"><i class="ft-x"></i></a>
                @endif
                <button type="submit">Search</button>
            </div>
        </form>

        <div class="se-tcard">
            <div class="table-responsive">
                <table class="table se-table">
                    <thead>
                        <tr>
                            <th width="4%">#</th>
                            <th width="15%">Export Order</th>
                            <th width="10%">Order Date</th>
                            <th width="19%">Buyer</th>
                            <th width="18%">Product</th>
                            <th width="10%" class="text-right">Quantity</th>
                            <th width="11%">Mode of Terms</th>
                            <th width="13%" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($export_orders as $key => $export)
                            @php
                                $buyerName = $export->buyer?->name ?? 'N/A';
                            @endphp
                            <tr>
                                <td class="text-muted">{{ ($export_orders->firstItem() ?? 1) + $key }}</td>
                                <td>
                                    <div class="se-vno">{{ $export->voucher_no ?? '-' }}</div>
                                    @if ($export->contract_no)
                                        <div class="se-muted">Contract: {{ $export->contract_no }}</div>
                                    @endif
                                </td>
                                <td>{{ $export->voucher_date ? \Carbon\Carbon::parse($export->voucher_date)->format('d M Y') : '-' }}</td>
                                <td>
                                    <div class="se-buyer">
                                        <div class="se-av">{{ strtoupper(mb_substr($buyerName, 0, 1)) }}</div>
                                        <div class="se-name" title="{{ $buyerName }}">{{ Str::limit($buyerName, 30) }}</div>
                                    </div>
                                </td>
                                <td>
                                    <div title="{{ $export->product?->name ?? '' }}">{{ Str::limit($export->product?->name ?? 'N/A', 30) }}</div>
                                    <div class="se-muted">{{ collect([$export->incoterm?->name, $export->currency?->currency_code])->filter()->implode(' · ') }}</div>
                                </td>
                                <td class="text-right">
                                    <span class="se-num">{{ number_format($export->packingItems->sum('metric_tons'), 3) }}</span>
                                    <span class="se-muted">MT</span>
                                </td>
                                <td>
                                    @if ($export->modeOfTerm?->name)
                                        <span class="se-term">{{ $export->modeOfTerm->name }}</span>
                                    @else
                                        <span class="text-muted">N/A</span>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <div class="se-act">
                                        @canAccess('export-order-show')
                                        <a class="v" title="Show Export Order"
                                            onclick="openModal(this,'{{ route('export-order.show', $export->id) }}','Show Export Order',false,'90%')">
                                            <i class="ft-eye"></i></a>
                                        @endcanAccess
                                        @canAccess('create-proforma')
                                        <a class="c" title="Create Proforma"
                                            onclick="openModal(this,'{{ route('proforma.create', $export->id) }}','Create Proforma',false,'90%')">
                                            <i class="ft-plus mr-1"></i> Proforma</a>
                                        @endcanAccess
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8">
                                    <div class="se-empty">
                                        <div class="ic"><i class="ft-package"></i></div>
                                        @if (request()->filled('search'))
                                            <h6>No export orders match "{{ request('search') }}"</h6>
                                            <p>Try a different search.</p>
                                        @else
                                            <h6>No export orders waiting for a proforma</h6>
                                            <p>All approved export orders already have a proforma.</p>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="se-pages">
                {{ $export_orders->links() }}
            </div>
        </div>
    </section>
</div>
@endsection

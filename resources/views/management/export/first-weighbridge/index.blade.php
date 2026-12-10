@extends('management.layouts.master')
@section('title')
    Export First Weighbridge
@endsection
@section('content')
@php
    $fwCards = [
        ['label' => 'Total Weighings', 'count' => $stats['total'] ?? 0, 'icon' => 'ft-truck', 'tone' => 'primary'],
        ['label' => 'Today', 'count' => $stats['today'] ?? 0, 'icon' => 'ft-sun', 'tone' => 'success'],
        ['label' => 'This Month', 'count' => $stats['this_month'] ?? 0, 'icon' => 'ft-calendar', 'tone' => 'warning'],
        ['label' => 'Total First Weight (KG)', 'count' => number_format($stats['weight_kg'] ?? 0), 'icon' => 'ft-bar-chart-2', 'tone' => 'danger'],
    ];
@endphp
<style>
    .fw-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .fw-head h2{margin:0}
    .fw-head .fw-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .fw-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .fw-stat{display:flex;align-items:center;gap:14px;background:#fff;border-radius:12px;padding:16px 18px;margin-bottom:18px;box-shadow:0 2px 10px rgba(30,41,59,.06)}
    .fw-stat .fw-ic{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
    .fw-stat .fw-num{font-size:24px;font-weight:700;line-height:1;color:#1e293b}
    .fw-stat .fw-lbl{font-size:12px;color:#8a94a6;margin-top:4px;text-transform:uppercase;letter-spacing:.4px}
    .fw-primary .fw-ic{background:#eef1fe;color:#4a6cf7}
    .fw-warning .fw-ic{background:#fff6e5;color:#f59e0b}
    .fw-success .fw-ic{background:#e7f8f1;color:#10b981}
    .fw-danger .fw-ic{background:#f3e8ff;color:#9333ea}
    .fw-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .fw-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .fw-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .fw-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .fw-search{display:flex;align-items:stretch;width:320px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .fw-search:focus-within{border-color:#4a6cf7}
    .fw-search .fw-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .fw-search .form-control{height:38px;margin:0;border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.fw-search{width:100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="fw-head">
            <div>
                <h2 class="page-title">Export First Weighbridge</h2>
                <div class="fw-sub">First (tare) weight of trucks before loading</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-first-weighbridge.create') }}','Add Export First Weighbridge')" type="button"
                class="btn btn-primary fw-create position-relative">
                <i class="ft-plus mr-1"></i> Create First Weighbridge
            </button>
        </div>

        <div class="row">
            @foreach ($fwCards as $card)
                <div class="col-xl-3 col-sm-6">
                    <div class="fw-stat fw-{{ $card['tone'] }}">
                        <div class="fw-ic"><i class="{{ $card['icon'] }}"></i></div>
                        <div>
                            <div class="fw-num">{{ $card['count'] }}</div>
                            <div class="fw-lbl">{{ $card['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card fw-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="fw-toolbar">
                                <h5>First Weighbridge List</h5>
                                <div class="fw-search">
                                    <span class="fw-search-ic"><i class="ft-search"></i></span>
                                    <input type="text" class="form-control" id="search"
                                        placeholder="Search ticket, truck, DO, EO" name="search" value="{{ request('search', '') }}">
                                </div>
                            </div>
                        </form>
                    </div>
                    <div class="card-content">
                        <div class="card-body table-responsive" id="filteredData">
                            <table class="table m-0">
                                <thead>
                                    <tr>
                                        <th>#</th>
                                        <th>Ticket</th>
                                        <th>Truck</th>
                                        <th>Order</th>
                                        <th>Buyer</th>
                                        <th>Commodity</th>
                                        <th class="text-right">Weight (KG)</th>
                                        <th class="text-center">Action</th>
                                    </tr>
                                </thead>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
@endsection
@section('script')
<script>
    $(document).ready(function() {
        filterationCommon(`{{ route('get.export-first-weighbridge') }}`);
    });
</script>
@endsection

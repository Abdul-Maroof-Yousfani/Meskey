@extends('management.layouts.master')
@section('title')
    Export Loading Slip
@endsection
@section('content')
@php
    $lsCards = [
        ['label' => 'Total Loading Slips', 'count' => $stats['total'] ?? 0, 'icon' => 'ft-file-text', 'tone' => 'primary'],
        ['label' => 'Total Bags', 'count' => number_format($stats['bags'] ?? 0), 'icon' => 'ft-shopping-bag', 'tone' => 'success'],
        ['label' => 'Total Weight (KG)', 'count' => number_format($stats['kg'] ?? 0, 2), 'icon' => 'ft-bar-chart-2', 'tone' => 'warning'],
        ['label' => 'This Month', 'count' => $stats['this_month'] ?? 0, 'icon' => 'ft-calendar', 'tone' => 'danger'],
    ];
@endphp
<style>
    .ls-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .ls-head h2{margin:0}
    .ls-head .ls-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .ls-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .ls-stat{display:flex;align-items:center;gap:14px;background:#fff;border-radius:12px;padding:16px 18px;margin-bottom:18px;box-shadow:0 2px 10px rgba(30,41,59,.06)}
    .ls-stat .ls-ic{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
    .ls-stat .ls-num{font-size:24px;font-weight:700;line-height:1;color:#1e293b}
    .ls-stat .ls-lbl{font-size:12px;color:#8a94a6;margin-top:4px;text-transform:uppercase;letter-spacing:.4px}
    .ls-primary .ls-ic{background:#eef1fe;color:#4a6cf7}
    .ls-warning .ls-ic{background:#fff6e5;color:#f59e0b}
    .ls-success .ls-ic{background:#e7f8f1;color:#10b981}
    .ls-danger .ls-ic{background:#f3e8ff;color:#9333ea}
    .ls-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .ls-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .ls-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .ls-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .ls-search{display:flex;align-items:stretch;width:320px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .ls-search:focus-within{border-color:#4a6cf7}
    .ls-search .ls-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .ls-search .form-control{height:38px;margin:0;border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.ls-search{width:100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="ls-head">
            <div>
                <h2 class="page-title">Export Loading Slip</h2>
                <div class="ls-sub">Bags and weight loaded on each truck</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-loading-slip.create') }}','Add Export Loading Slip', false, '70%')" type="button"
                class="btn btn-primary ls-create position-relative">
                <i class="ft-plus mr-1"></i> Create Loading Slip
            </button>
        </div>

        <div class="row">
            @foreach ($lsCards as $card)
                <div class="col-xl-3 col-sm-6">
                    <div class="ls-stat ls-{{ $card['tone'] }}">
                        <div class="ls-ic"><i class="{{ $card['icon'] }}"></i></div>
                        <div>
                            <div class="ls-num">{{ $card['count'] }}</div>
                            <div class="ls-lbl">{{ $card['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card ls-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="ls-toolbar">
                                <h5>Loading Slip List</h5>
                                <div class="ls-search">
                                    <span class="ls-search-ic"><i class="ft-search"></i></span>
                                    <input type="text" class="form-control" id="search"
                                        placeholder="Search ticket, truck, customer, commodity" name="search" value="{{ request('search', '') }}">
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
                                        <th>Customer</th>
                                        <th>Commodity</th>
                                        <th>Bags / Weight</th>
                                        <th>Dispatch QC</th>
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
        filterationCommon(`{{ route('get.export-loading-slip') }}`);
    });
</script>
@endsection

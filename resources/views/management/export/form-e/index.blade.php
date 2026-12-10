@extends('management.layouts.master')
@section('title')
    Export Form-E
@endsection
@section('content')
@php
    $feCards = [
        ['label' => 'Total Form-E', 'count' => $stats['total'] ?? 0, 'icon' => 'ft-file-text', 'tone' => 'primary'],
        ['label' => 'Total Input Qty (MT)', 'count' => number_format($stats['input_mt'] ?? 0, 3), 'icon' => 'ft-layers', 'tone' => 'success'],
        ['label' => 'DO Made (MT)', 'count' => number_format($stats['used_mt'] ?? 0, 3), 'icon' => 'ft-truck', 'tone' => 'warning'],
        ['label' => 'Form-E With Qty Left', 'count' => $stats['open'] ?? 0, 'icon' => 'ft-clock', 'tone' => 'danger'],
    ];
@endphp
<style>
    .fe-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .fe-head h2{margin:0}
    .fe-head .fe-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .fe-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .fe-stat{display:flex;align-items:center;gap:14px;background:#fff;border-radius:12px;padding:16px 18px;margin-bottom:18px;box-shadow:0 2px 10px rgba(30,41,59,.06)}
    .fe-stat .fe-ic{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
    .fe-stat .fe-num{font-size:24px;font-weight:700;line-height:1;color:#1e293b}
    .fe-stat .fe-lbl{font-size:12px;color:#8a94a6;margin-top:4px;text-transform:uppercase;letter-spacing:.4px}
    .fe-primary .fe-ic{background:#eef1fe;color:#4a6cf7}
    .fe-warning .fe-ic{background:#fff6e5;color:#f59e0b}
    .fe-success .fe-ic{background:#e7f8f1;color:#10b981}
    .fe-danger .fe-ic{background:#f3e8ff;color:#9333ea}
    .fe-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .fe-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .fe-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .fe-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .fe-search{display:flex;align-items:stretch;width:320px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .fe-search:focus-within{border-color:#4a6cf7}
    .fe-search .fe-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .fe-search .form-control{height:38px;margin:0;border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.fe-search{width:100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="fe-head">
            <div>
                <h2 class="page-title">Export Form-E</h2>
                <div class="fe-sub">Track Form-E quantity and the delivery orders made against it</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-form-e.create') }}','Add Form-E',false,'90%')" type="button"
                class="btn btn-primary fe-create position-relative">
                <i class="ft-plus mr-1"></i> Create Form-E
            </button>
        </div>

        <div class="row">
            @foreach ($feCards as $card)
                <div class="col-xl-3 col-sm-6">
                    <div class="fe-stat fe-{{ $card['tone'] }}">
                        <div class="fe-ic"><i class="{{ $card['icon'] }}"></i></div>
                        <div>
                            <div class="fe-num">{{ $card['count'] }}</div>
                            <div class="fe-lbl">{{ $card['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card fe-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="fe-toolbar">
                                <h5>Form-E List</h5>
                                <div class="fe-search">
                                    <span class="fe-search-ic"><i class="ft-search"></i></span>
                                    <input type="text" class="form-control" id="search"
                                        placeholder="Search Form-E, order, buyer, job order" name="search" value="">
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
                                        <th>Form-E</th>
                                        <th>Export Order</th>
                                        <th>Buyer</th>
                                        <th>Job Order</th>
                                        <th>Quantity (DO / Input)</th>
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
        filterationCommon(`{{ route('get.export-form-e') }}`);
    });
</script>
@endsection

@extends('management.layouts.master')
@section('title')
    Filing Documents
@endsection
@section('content')
@php
    $efCards = [
        ['label' => 'Total Filings', 'count' => $stats['filings'] ?? 0, 'icon' => 'ft-folder', 'tone' => 'primary'],
        ['label' => 'Total Documents', 'count' => $stats['documents'] ?? 0, 'icon' => 'ft-file-text', 'tone' => 'success'],
        ['label' => 'Export Orders Filed', 'count' => $stats['orders'] ?? 0, 'icon' => 'ft-package', 'tone' => 'warning'],
        ['label' => 'Filed This Month', 'count' => $stats['this_month'] ?? 0, 'icon' => 'ft-calendar', 'tone' => 'danger'],
    ];
@endphp
<style>
    .ef-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .ef-head h2{margin:0}
    .ef-head .ef-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .ef-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .ef-stat{display:flex;align-items:center;gap:14px;background:#fff;border-radius:12px;padding:16px 18px;margin-bottom:18px;box-shadow:0 2px 10px rgba(30,41,59,.06)}
    .ef-stat .ef-ic{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
    .ef-stat .ef-num{font-size:24px;font-weight:700;line-height:1;color:#1e293b}
    .ef-stat .ef-lbl{font-size:12px;color:#8a94a6;margin-top:4px;text-transform:uppercase;letter-spacing:.4px}
    .ef-primary .ef-ic{background:#eef1fe;color:#4a6cf7}
    .ef-warning .ef-ic{background:#fff6e5;color:#f59e0b}
    .ef-success .ef-ic{background:#e7f8f1;color:#10b981}
    .ef-danger .ef-ic{background:#f3e8ff;color:#9333ea}
    .ef-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .ef-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .ef-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .ef-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .ef-search{display:flex;align-items:stretch;width:320px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .ef-search:focus-within{border-color:#4a6cf7}
    .ef-search .ef-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .ef-search .form-control{height:38px;margin:0;border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.ef-search{width:100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="ef-head">
            <div>
                <h2 class="page-title">Filing Documents</h2>
                <div class="ef-sub">Keep all export order documents in one place</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-filing.create') }}','Create Filing')" type="button"
                class="btn btn-primary ef-create position-relative">
                <i class="ft-plus mr-1"></i> Create Filing
            </button>
        </div>

        <div class="row">
            @foreach ($efCards as $card)
                <div class="col-xl-3 col-sm-6">
                    <div class="ef-stat ef-{{ $card['tone'] }}">
                        <div class="ef-ic"><i class="{{ $card['icon'] }}"></i></div>
                        <div>
                            <div class="ef-num">{{ $card['count'] }}</div>
                            <div class="ef-lbl">{{ $card['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card ef-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="ef-toolbar">
                                <h5>Filing List</h5>
                                <div class="ef-search">
                                    <span class="ef-search-ic"><i class="ft-search"></i></span>
                                    <input type="text" class="form-control" id="search"
                                        placeholder="Search order, contract, buyer, document" name="search" value="">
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
                                        <th>Export Order</th>
                                        <th>Buyer</th>
                                        <th>Documents</th>
                                        <th>Created By</th>
                                        <th>Created At</th>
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
        filterationCommon(`{{ route('get.export-filing') }}`);
    });
</script>
@endsection

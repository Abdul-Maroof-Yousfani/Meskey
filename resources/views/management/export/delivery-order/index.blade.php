@extends('management.layouts.master')
@section('title')
    Export Delivery Order
@endsection
@section('content')
@php
    $doCards = [
        ['key' => '', 'label' => 'Total DOs', 'count' => (int) ($statusCounts->total ?? 0), 'icon' => 'ft-truck', 'tone' => 'primary'],
        ['key' => 'pending', 'label' => 'Pending', 'count' => (int) ($statusCounts->pending ?? 0), 'icon' => 'ft-clock', 'tone' => 'warning'],
        ['key' => 'approved', 'label' => 'Approved', 'count' => (int) ($statusCounts->approved ?? 0), 'icon' => 'ft-check-circle', 'tone' => 'success'],
        ['key' => 'cancelled', 'label' => 'Cancelled', 'count' => (int) ($statusCounts->cancelled ?? 0), 'icon' => 'ft-slash', 'tone' => 'danger'],
    ];
@endphp
<style>
    .do-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .do-head h2{margin:0}
    .do-head .do-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .do-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .do-stat{display:flex;align-items:center;gap:14px;background:#fff;border-radius:12px;padding:16px 18px;margin-bottom:18px;
        box-shadow:0 2px 10px rgba(30,41,59,.06);border:2px solid transparent;cursor:pointer;transition:transform .15s,box-shadow .15s,border-color .15s}
    .do-stat:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(30,41,59,.1)}
    .do-stat.active{border-color:currentColor}
    .do-stat .do-ic{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
    .do-stat .do-num{font-size:24px;font-weight:700;line-height:1;color:#1e293b}
    .do-stat .do-lbl{font-size:12px;color:#8a94a6;margin-top:4px;text-transform:uppercase;letter-spacing:.4px}
    .do-primary{color:#4a6cf7}.do-primary .do-ic{background:#eef1fe;color:#4a6cf7}
    .do-warning{color:#f59e0b}.do-warning .do-ic{background:#fff6e5;color:#f59e0b}
    .do-success{color:#10b981}.do-success .do-ic{background:#e7f8f1;color:#10b981}
    .do-danger{color:#ef4444}.do-danger .do-ic{background:#fdecec;color:#ef4444}
    .do-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .do-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .do-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .do-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .do-filters{display:flex;align-items:center;gap:10px;flex-wrap:nowrap}
    .do-filters .form-control{height:38px;margin:0}
    .do-filters select.form-control{width:160px;flex:0 0 160px;border-radius:8px}
    .do-search{display:flex;align-items:stretch;width:300px;flex:0 0 300px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .do-search:focus-within{border-color:#4a6cf7}
    .do-search .do-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .do-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.do-filters{flex-wrap:wrap}.do-search,.do-filters select.form-control{width:100%;flex:1 1 100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="do-head">
            <div>
                <h2 class="page-title">Export Delivery Order</h2>
                <div class="do-sub">Create, track and manage export delivery orders</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-delivery-order.create') }}','Add Export Delivery Order',false,'90%')"
                type="button" class="btn btn-primary do-create position-relative">
                <i class="ft-plus mr-1"></i> Create Delivery Order
            </button>
        </div>

        <div class="row">
            @foreach ($doCards as $card)
                <div class="col-xl-3 col-sm-6">
                    <div class="do-stat do-{{ $card['tone'] }} {{ $card['key'] === '' ? 'active' : '' }}" data-status="{{ $card['key'] }}">
                        <div class="do-ic"><i class="{{ $card['icon'] }}"></i></div>
                        <div>
                            <div class="do-num">{{ $card['count'] }}</div>
                            <div class="do-lbl">{{ $card['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card do-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="do-toolbar">
                                <h5>Delivery Order List</h5>
                                <div class="do-filters">
                                    <select name="status" id="doStatus" class="form-control">
                                        <option value="">All Status</option>
                                        <option value="pending">Pending</option>
                                        <option value="approved">Approved</option>
                                        <option value="rejected">Rejected</option>
                                        <option value="reverted">Reverted</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                    <div class="do-search">
                                        <span class="do-search-ic"><i class="ft-search"></i></span>
                                        <input type="text" class="form-control" id="search"
                                            placeholder="Search DO, order, customer, Form-E" name="search" value="">
                                    </div>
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
                                        <th>Delivery Order</th>
                                        <th>Export Order</th>
                                        <th>Customer</th>
                                        <th>Product</th>
                                        <th>Dispatch</th>
                                        <th class="text-right">Qty (MT)</th>
                                        <th>Status</th>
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
        filterationCommon(`{{ route('get.export-delivery-order') }}`);

        // Stat card click filters the list by status
        $(document).on('click', '.do-stat', function() {
            $('#doStatus').val($(this).data('status')).trigger('change');
        });
        $('#doStatus').on('change', function() {
            var v = $(this).val();
            $('.do-stat').removeClass('active').filter(function() {
                return String($(this).data('status')) === v;
            }).addClass('active');
        });
    });
</script>
@endsection

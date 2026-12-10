@extends('management.layouts.master')
@section('title')
    Export Order
@endsection
@section('content')
@php
    $eoCards = [
        ['key' => '', 'label' => 'Total Orders', 'count' => (int) ($statusCounts->total ?? 0), 'icon' => 'ft-package', 'tone' => 'primary'],
        ['key' => 'pending', 'label' => 'Pending', 'count' => (int) ($statusCounts->pending ?? 0), 'icon' => 'ft-clock', 'tone' => 'warning'],
        ['key' => 'approved', 'label' => 'Approved', 'count' => (int) ($statusCounts->approved ?? 0), 'icon' => 'ft-check-circle', 'tone' => 'success'],
        ['key' => 'cancelled', 'label' => 'Cancelled', 'count' => (int) ($statusCounts->cancelled ?? 0), 'icon' => 'ft-slash', 'tone' => 'danger'],
    ];
@endphp
<style>
    .eo-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .eo-head h2{margin:0}
    .eo-head .eo-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .eo-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .eo-stat{display:flex;align-items:center;gap:14px;background:#fff;border-radius:12px;padding:16px 18px;margin-bottom:18px;
        box-shadow:0 2px 10px rgba(30,41,59,.06);border:2px solid transparent;cursor:pointer;transition:transform .15s,box-shadow .15s,border-color .15s}
    .eo-stat:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(30,41,59,.1)}
    .eo-stat.active{border-color:currentColor}
    .eo-stat .eo-ic{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
    .eo-stat .eo-num{font-size:24px;font-weight:700;line-height:1;color:#1e293b}
    .eo-stat .eo-lbl{font-size:12px;color:#8a94a6;margin-top:4px;text-transform:uppercase;letter-spacing:.4px}
    .eo-primary{color:#4a6cf7}.eo-primary .eo-ic{background:#eef1fe;color:#4a6cf7}
    .eo-warning{color:#f59e0b}.eo-warning .eo-ic{background:#fff6e5;color:#f59e0b}
    .eo-success{color:#10b981}.eo-success .eo-ic{background:#e7f8f1;color:#10b981}
    .eo-danger{color:#ef4444}.eo-danger .eo-ic{background:#fdecec;color:#ef4444}
    .eo-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .eo-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .eo-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .eo-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .eo-filters{display:flex;align-items:center;gap:10px;flex-wrap:nowrap}
    .eo-filters .form-control{height:38px;margin:0}
    .eo-filters select.form-control{width:160px;flex:0 0 160px;border-radius:8px}
    .eo-search{display:flex;align-items:stretch;width:300px;flex:0 0 300px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .eo-search:focus-within{border-color:#4a6cf7}
    .eo-search .eo-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .eo-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.eo-filters{flex-wrap:wrap}.eo-search,.eo-filters select.form-control{width:100%;flex:1 1 100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="eo-head">
            <div>
                <h2 class="page-title">Export Order</h2>
                <div class="eo-sub">Create, track and manage export orders</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-order.create') }}','Add Export Order',false,'90%')"
                type="button" class="btn btn-primary eo-create position-relative">
                <i class="ft-plus mr-1"></i> Create Export Order
            </button>
        </div>

        <div class="row">
            @foreach ($eoCards as $card)
                <div class="col-xl-3 col-sm-6">
                    <div class="eo-stat eo-{{ $card['tone'] }} {{ $card['key'] === '' ? 'active' : '' }}" data-status="{{ $card['key'] }}">
                        <div class="eo-ic"><i class="{{ $card['icon'] }}"></i></div>
                        <div>
                            <div class="eo-num">{{ $card['count'] }}</div>
                            <div class="eo-lbl">{{ $card['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card eo-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="eo-toolbar">
                                <h5>Export Order List</h5>
                                <div class="eo-filters">
                                    <select name="status" id="eoStatus" class="form-control">
                                        <option value="">All Status</option>
                                        <option value="pending">Pending</option>
                                        <option value="approved">Approved</option>
                                        <option value="rejected">Rejected</option>
                                        <option value="reverted">Reverted</option>
                                        <option value="cancelled">Cancelled</option>
                                    </select>
                                    <div class="eo-search">
                                        <span class="eo-search-ic"><i class="ft-search"></i></span>
                                        <input type="text" class="form-control" id="search"
                                            placeholder="Search order, contract, buyer, product" name="search" value="">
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
                                        <th>Export Order</th>
                                        <th>Buyer</th>
                                        <th>Product</th>
                                        <th>Export Sauda</th>
                                        <th>Voucher Date</th>
                                        <th>Quantity (DO / EO)</th>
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
        filterationCommon(`{{ route('get.export-order') }}`);

        // Stat card click filters the list by status
        $(document).on('click', '.eo-stat', function() {
            $('#eoStatus').val($(this).data('status')).trigger('change');
        });
        $('#eoStatus').on('change', function() {
            var v = $(this).val();
            $('.eo-stat').removeClass('active').filter(function() {
                return String($(this).data('status')) === v;
            }).addClass('active');
        });
    });
</script>
@endsection

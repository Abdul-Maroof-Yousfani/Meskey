@extends('management.layouts.master')
@section('title') Quotation @endsection
@section('content')
@php
    $qtStatus = $quotations->groupBy(fn($q) => strtolower($q->am_approval_status ?: 'pending'))->map->count();
    $qtCards = [
        ['key' => '', 'label' => 'Total Quotations', 'count' => $quotations->count(), 'icon' => 'ft-file-text', 'tone' => 'primary'],
        ['key' => 'pending', 'label' => 'Pending', 'count' => $qtStatus['pending'] ?? 0, 'icon' => 'ft-clock', 'tone' => 'warning'],
        ['key' => 'approved', 'label' => 'Approved', 'count' => $qtStatus['approved'] ?? 0, 'icon' => 'ft-check-circle', 'tone' => 'success'],
        ['key' => 'rejected', 'label' => 'Rejected', 'count' => $qtStatus['rejected'] ?? 0, 'icon' => 'ft-x-circle', 'tone' => 'danger'],
    ];
@endphp
<style>
    .qt-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .qt-head h2{margin:0}
    .qt-head .qt-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .qt-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .qt-stat{display:flex;align-items:center;gap:14px;background:#fff;border-radius:12px;padding:16px 18px;margin-bottom:18px;
        box-shadow:0 2px 10px rgba(30,41,59,.06);border:2px solid transparent;cursor:pointer;transition:transform .15s,box-shadow .15s,border-color .15s}
    .qt-stat:hover{transform:translateY(-2px);box-shadow:0 6px 18px rgba(30,41,59,.1)}
    .qt-stat.active{border-color:currentColor}
    .qt-stat .qt-ic{width:46px;height:46px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;flex-shrink:0}
    .qt-stat .qt-num{font-size:24px;font-weight:700;line-height:1;color:#1e293b}
    .qt-stat .qt-lbl{font-size:12px;color:#8a94a6;margin-top:4px;text-transform:uppercase;letter-spacing:.4px}
    .qt-primary{color:#4a6cf7}.qt-primary .qt-ic{background:#eef1fe;color:#4a6cf7}
    .qt-warning{color:#f59e0b}.qt-warning .qt-ic{background:#fff6e5;color:#f59e0b}
    .qt-success{color:#10b981}.qt-success .qt-ic{background:#e7f8f1;color:#10b981}
    .qt-danger{color:#ef4444}.qt-danger .qt-ic{background:#fdecec;color:#ef4444}
    .qt-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .qt-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .qt-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .qt-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .qt-filters{display:flex;align-items:center;gap:10px;flex-wrap:nowrap}
    .qt-filters .form-control{height:38px;margin:0}
    .qt-filters select.form-control{width:160px;flex:0 0 160px;border-radius:8px}
    .qt-search{display:flex;align-items:stretch;width:300px;flex:0 0 300px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .qt-search:focus-within{border-color:#4a6cf7}
    .qt-search .qt-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .qt-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.qt-filters{flex-wrap:wrap}.qt-search,.qt-filters select.form-control{width:100%;flex:1 1 100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="qt-head">
            <div>
                <h2 class="page-title">Quotations</h2>
                <div class="qt-sub">Create, track and manage export quotations</div>
            </div>
            <button onclick="openModal(this,'{{ route('quotation.create') }}','Add Quotation',false,'90%')"
                type="button" class="btn btn-primary qt-create position-relative">
                <i class="ft-plus mr-1"></i> Create Quotation
            </button>
        </div>

        <div class="row">
            @foreach ($qtCards as $card)
                <div class="col-xl-3 col-sm-6">
                    <div class="qt-stat qt-{{ $card['tone'] }} {{ $card['key'] === '' ? 'active' : '' }}" data-status="{{ $card['key'] }}">
                        <div class="qt-ic"><i class="{{ $card['icon'] }}"></i></div>
                        <div>
                            <div class="qt-num">{{ $card['count'] }}</div>
                            <div class="qt-lbl">{{ $card['label'] }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card qt-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="qt-toolbar">
                                <h5>Quotation List</h5>
                                <div class="qt-filters">
                                    <select name="status" id="qtStatus" class="form-control">
                                        <option value="">All Status</option>
                                        <option value="pending">Pending</option>
                                        <option value="approved">Approved</option>
                                        <option value="rejected">Rejected</option>
                                        <option value="reverted">Reverted</option>
                                    </select>
                                    <div class="qt-search">
                                        <span class="qt-search-ic"><i class="ft-search"></i></span>
                                        <input type="text" class="form-control" id="search"
                                            placeholder="Search ID, buyer, product, sauda" name="search" value="">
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
                                        <th>Quotation</th>
                                        <th>Buyer</th>
                                        <th>Product</th>
                                        <th>Exp. Sauda</th>
                                        <th class="text-right">Total Amount</th>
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
        filterationCommon(`{{ route('get.quotation') }}`);

        // Stat card click filters the list by status
        $(document).on('click', '.qt-stat', function() {
            $('#qtStatus').val($(this).data('status')).trigger('change');
        });
        $('#qtStatus').on('change', function() {
            var v = $(this).val();
            $('.qt-stat').removeClass('active').filter(function() {
                return String($(this).data('status')) === v;
            }).addClass('active');
        });
    });
</script>
@endsection

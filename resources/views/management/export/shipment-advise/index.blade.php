@extends('management.layouts.master')
@section('title')
    Shipment Advise
@endsection
@section('content')
<style>
    .sa-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .sa-head h2{margin:0}
    .sa-head .sa-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .sa-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .sa-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .sa-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .sa-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .sa-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .sa-search{display:flex;align-items:stretch;width:320px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .sa-search:focus-within{border-color:#4a6cf7}
    .sa-search .sa-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .sa-search .form-control{height:38px;margin:0;border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.sa-search{width:100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="sa-head">
            <div>
                <h2 class="page-title">Shipment Advise</h2>
                <div class="sa-sub">Shipment advice sent to buyers for shipped export cargo</div>
            </div>
            <button onclick="openModal(this,'{{ route('shipment-advise.create') }}','Add Shipment Advise',false,'95%')" type="button"
                class="btn btn-primary sa-create position-relative">
                <i class="ft-plus mr-1"></i> Create Shipment Advise
            </button>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card sa-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="sa-toolbar">
                                <h5>Shipment Advise List</h5>
                                <div class="sa-search">
                                    <span class="sa-search-ic"><i class="ft-search"></i></span>
                                    <input type="text" class="form-control" id="search"
                                        placeholder="Search PL no, invoice no, EO, contract, BL" name="search" value="">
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
                                        <th>Packing List</th>
                                        <th>Export Order</th>
                                        <th>Customer</th>
                                        <th class="text-right">Qty (MT)</th>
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
        filterationCommon(`{{ route('get.shipment-advise') }}`);
    });
</script>
@endsection

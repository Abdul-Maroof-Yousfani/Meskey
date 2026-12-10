@extends('management.layouts.master')
@section('title')
    Export Second Weighbridge
@endsection
@section('content')
<style>
    .sw-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .sw-head h2{margin:0}
    .sw-head .sw-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .sw-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .sw-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .sw-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .sw-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .sw-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .sw-search{display:flex;align-items:stretch;width:320px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .sw-search:focus-within{border-color:#4a6cf7}
    .sw-search .sw-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .sw-search .form-control{height:38px;margin:0;border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.sw-search{width:100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="sw-head">
            <div>
                <h2 class="page-title">Export Second Weighbridge</h2>
                <div class="sw-sub">Second (gross) weight of loaded trucks and the net weight</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-second-weighbridge.create') }}','Add Export Second Weighbridge')" type="button"
                class="btn btn-primary sw-create position-relative">
                <i class="ft-plus mr-1"></i> Create Second Weighbridge
            </button>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card sw-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="sw-toolbar">
                                <h5>Second Weighbridge List</h5>
                                <div class="sw-search">
                                    <span class="sw-search-ic"><i class="ft-search"></i></span>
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
                                        <th>Order</th>
                                        <th>Customer</th>
                                        <th>Commodity</th>
                                        <th class="text-right">Weights (KG)</th>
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
        filterationCommon(`{{ route('get.export-second-weighbridge') }}`);
    });
</script>
@endsection

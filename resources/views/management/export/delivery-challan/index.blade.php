@extends('management.layouts.master')
@section('title')
    Export Delivery Challan
@endsection
@section('content')
<style>
    .dc-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .dc-head h2{margin:0}
    .dc-head .dc-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .dc-dispatch{background:#fff;color:#4a6cf7 !important;border:1px solid #4a6cf7}
    .dc-dispatch:hover{background:#4a6cf7;color:#fff !important}
    .dc-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .dc-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .dc-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .dc-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .dc-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .dc-filters{display:flex;align-items:center;gap:10px;flex-wrap:nowrap}
    .dc-filters .form-control{height:38px;margin:0}
    .dc-filters select.form-control{width:160px;flex:0 0 160px;border-radius:8px}
    .dc-search{display:flex;align-items:stretch;width:300px;flex:0 0 300px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .dc-search:focus-within{border-color:#4a6cf7}
    .dc-search .dc-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .dc-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.dc-filters{flex-wrap:wrap}.dc-search,.dc-filters select.form-control{width:100%;flex:1 1 100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="dc-head">
            <div>
                <h2 class="page-title">Export Delivery Challan</h2>
                <div class="dc-sub">Challans for dispatched export trucks and their gate out passes</div>
            </div>
            <div class="d-flex flex-wrap" style="gap:8px">
                <a href="{{ route('export-delivery-challan.daily-dispatch') }}" class="btn dc-create dc-dispatch">
                    <i class="ft-calendar mr-1"></i> Daily Export Dispatch
                </a>
                <button onclick="openModal(this,'{{ route('export-delivery-challan.create') }}','Create Export Delivery Challan',false,'60%')"
                    type="button" class="btn btn-primary dc-create position-relative">
                    <i class="ft-plus mr-1"></i> Create Delivery Challan
                </button>
            </div>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card dc-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="dc-toolbar">
                                <h5>Delivery Challan List</h5>
                                <div class="dc-filters">
                                    <select name="status" id="dcStatus" class="form-control">
                                        <option value="{{ request('search', '') }}">All Status</option>
                                        <option value="pending">Pending</option>
                                        <option value="approved">Approved</option>
                                        <option value="rejected">Rejected</option>
                                        <option value="reverted">Reverted</option>
                                    </select>
                                    <div class="dc-search">
                                        <span class="dc-search-ic"><i class="ft-search"></i></span>
                                        <input type="text" class="form-control" id="search"
                                            placeholder="Search DC no, reference, customer, DO" name="search" value="{{ request('search', '') }}">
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
                                        <th>DC No</th>
                                        <th>Customer</th>
                                        <th>Commodity / Product</th>
                                        <th>Delivery Order</th>
                                        <th>Dispatch Date</th>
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
        filterationCommon(`{{ route('get.export-delivery-challan.list') }}`);

    });
</script>
@endsection

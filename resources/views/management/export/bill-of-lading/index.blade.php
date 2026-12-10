@extends('management.layouts.master')
@section('title')
    Bill Of Lading
@endsection
@section('content')
<style>
    .bl-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .bl-head h2{margin:0}
    .bl-head .bl-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .bl-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .bl-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .bl-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .bl-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .bl-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .bl-filters{display:flex;align-items:center;gap:10px;flex-wrap:nowrap}
    .bl-filters .form-control{height:38px;margin:0}
    .bl-filters select.form-control{width:160px;flex:0 0 160px;border-radius:8px}
    .bl-search{display:flex;align-items:stretch;width:300px;flex:0 0 300px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .bl-search:focus-within{border-color:#4a6cf7}
    .bl-search .bl-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .bl-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.bl-filters{flex-wrap:wrap}.bl-search,.bl-filters select.form-control{width:100%;flex:1 1 100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="bl-head">
            <div>
                <h2 class="page-title">Bill Of Lading</h2>
                <div class="bl-sub">Shipping documents issued for dispatched export cargo</div>
            </div>
            <button onclick="openModal(this,'{{ route('bill-of-lading.create') }}','Add Bill Of Lading',false,'95%')"
                type="button" class="btn btn-primary bl-create position-relative">
                <i class="ft-plus mr-1"></i> Create Bill Of Lading
            </button>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card bl-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="bl-toolbar">
                                <h5>Bill Of Lading List</h5>
                                <div class="bl-filters">
                                    <select name="status" id="blStatus" class="form-control">
                                        <option value="">All Status</option>
                                        <option value="pending">Pending</option>
                                        <option value="approved">Approved</option>
                                        <option value="rejected">Rejected</option>
                                        <option value="reverted">Reverted</option>
                                    </select>
                                    <div class="bl-search">
                                        <span class="bl-search-ic"><i class="ft-search"></i></span>
                                        <input type="text" class="form-control" id="search"
                                            placeholder="Search bill no, carrier, EO, DC, DO" name="search" value="">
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
                                        <th>Bill No</th>
                                        <th>Export Order</th>
                                        <th>Delivery Challan / DO</th>
                                        <th>Customer</th>
                                        <th>Carrier</th>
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
        filterationCommon(`{{ route('get.bill-of-lading') }}`);

    });
</script>
@endsection

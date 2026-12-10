@extends('management.layouts.master')
@section('title')
    Export Order Addendum
@endsection
@section('content')
<style>
    .ad-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .ad-head h2{margin:0}
    .ad-head .ad-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .ad-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .ad-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .ad-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .ad-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .ad-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .ad-filters{display:flex;align-items:center;gap:10px;flex-wrap:nowrap}
    .ad-filters .form-control{height:38px;margin:0}
    .ad-filters select.form-control{width:160px;flex:0 0 160px;border-radius:8px}
    .ad-search{display:flex;align-items:stretch;width:300px;flex:0 0 300px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .ad-search:focus-within{border-color:#4a6cf7}
    .ad-search .ad-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .ad-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.ad-filters{flex-wrap:wrap}.ad-search,.ad-filters select.form-control{width:100%;flex:1 1 100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="ad-head">
            <div>
                <h2 class="page-title">Export Order Addendum</h2>
                <div class="ad-sub">Changes and notes added to approved export orders</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-order-addendum.create') }}','Add Export Order Addendum',false,'50%')"
                type="button" class="btn btn-primary ad-create position-relative">
                <i class="ft-plus mr-1"></i> Create Addendum
            </button>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card ad-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="ad-toolbar">
                                <h5>Addendum List</h5>
                                <div class="ad-filters">
                                    <select name="status" id="adStatus" class="form-control">
                                        <option value="">All Status</option>
                                        <option value="pending">Pending</option>
                                        <option value="approved">Approved</option>
                                        <option value="rejected">Rejected</option>
                                        <option value="reverted">Reverted</option>
                                    </select>
                                    <div class="ad-search">
                                        <span class="ad-search-ic"><i class="ft-search"></i></span>
                                        <input type="text" class="form-control" id="search"
                                            placeholder="Search order, contract, buyer, remarks" name="search" value="">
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
                                        <th>Remarks</th>
                                        <th>Status</th>
                                        <th>Created</th>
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
        filterationCommon(`{{ route('export-order-addendum.getList') }}`);

    });
</script>
@endsection

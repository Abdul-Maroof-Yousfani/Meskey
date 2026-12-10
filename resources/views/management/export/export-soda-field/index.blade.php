@extends('management.layouts.master')
@section('title')
    Export Sauda
@endsection
@section('content')
<style>
    .sf-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .sf-head h2{margin:0}
    .sf-head .sf-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .sf-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .sf-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .sf-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .sf-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .sf-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .sf-filters{display:flex;align-items:center;gap:10px;flex-wrap:nowrap}
    .sf-filters .form-control{height:38px;margin:0}
    .sf-filters select.form-control{width:160px;flex:0 0 160px;border-radius:8px}
    .sf-search{display:flex;align-items:stretch;width:300px;flex:0 0 300px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .sf-search:focus-within{border-color:#4a6cf7}
    .sf-search .sf-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .sf-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.sf-filters{flex-wrap:wrap}.sf-search,.sf-filters select.form-control{width:100%;flex:1 1 100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="sf-head">
            <div>
                <h2 class="page-title">Export Sauda</h2>
                <div class="sf-sub">Create, track and manage export saudas</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-soda-field.create') }}','Add Export Sauda',false,'90%')"
                type="button" class="btn btn-primary sf-create position-relative">
                <i class="ft-plus mr-1"></i> Create Export Sauda
            </button>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card sf-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="sf-toolbar">
                                <h5>Export Sauda List</h5>
                                <div class="sf-filters">
                                    <select name="status" id="sfStatus" class="form-control">
                                        <option value="">All Status</option>
                                        <option value="pending">Pending</option>
                                        <option value="approved">Approved</option>
                                        <option value="rejected">Rejected</option>
                                        <option value="reverted">Reverted</option>
                                    </select>
                                    <div class="sf-search">
                                        <span class="sf-search-ic"><i class="ft-search"></i></span>
                                        <input type="text" class="form-control" id="search"
                                            placeholder="Search reference, buyer, commodity" name="search" value="">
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
                                        <th>Reference</th>
                                        <th>Buyer</th>
                                        <th>Commodity</th>
                                        <th>Shipment</th>
                                        <th class="text-right">Price</th>
                                        <th class="text-right">Quantity</th>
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
        filterationCommon(`{{ route('get.export-soda-field') }}`);

    });
</script>
@endsection

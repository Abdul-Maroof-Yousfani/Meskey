@extends('management.layouts.master')
@section('title')
    Export QC
@endsection
@section('content')
<style>
    .qc-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .qc-head h2{margin:0}
    .qc-head .qc-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .qc-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .qc-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .qc-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .qc-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .qc-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .qc-filters{display:flex;align-items:center;gap:10px;flex-wrap:nowrap}
    .qc-filters .form-control{height:38px;margin:0}
    .qc-filters select.form-control{width:160px;flex:0 0 160px;border-radius:8px}
    .qc-search{display:flex;align-items:stretch;width:300px;flex:0 0 300px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .qc-search:focus-within{border-color:#4a6cf7}
    .qc-search .qc-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .qc-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.qc-filters{flex-wrap:wrap}.qc-search,.qc-filters select.form-control{width:100%;flex:1 1 100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="qc-head">
            <div>
                <h2 class="page-title">Export QC</h2>
                <div class="qc-sub">Quality check results for loading trucks</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-qc.create') }}','Add Export QC')"
                type="button" class="btn btn-primary qc-create position-relative">
                <i class="ft-plus mr-1"></i> Create Export QC
            </button>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card qc-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="qc-toolbar">
                                <h5>Export QC List</h5>
                                <div class="qc-filters">
                                    <select name="status" id="qcStatus" class="form-control">
                                        <option value="">All QC Status</option>
                                        <option value="accept">Accepted</option>
                                        <option value="reject">Rejected</option>
                                        <option value="reject_pending">Rejected, Approval Pending</option>
                                    </select>
                                    <div class="qc-search">
                                        <span class="qc-search-ic"><i class="ft-search"></i></span>
                                        <input type="text" class="form-control" id="search"
                                            placeholder="Search ticket, truck, customer, commodity" name="search" value="">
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
                                        <th>Ticket</th>
                                        <th>Truck</th>
                                        <th>Customer</th>
                                        <th>Commodity</th>
                                        <th>Delivery Order</th>
                                        <th>QC Status</th>
                                        <th>Approval</th>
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
        filterationCommon(`{{ route('get.export-qc') }}`);

    });
</script>
@endsection

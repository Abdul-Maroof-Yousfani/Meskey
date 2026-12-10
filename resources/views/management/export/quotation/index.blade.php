@extends('management.layouts.master')
@section('title') Quotation @endsection
@section('content')
<style>
    .qt-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .qt-head h2{margin:0}
    .qt-head .qt-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .qt-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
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

    });
</script>
@endsection

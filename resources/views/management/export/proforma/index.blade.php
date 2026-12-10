@extends('management.layouts.master')
@section('title')
    Proforma
@endsection
@section('content')
<style>
    .pf-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .pf-head h2{margin:0}
    .pf-head .pf-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .pf-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .pf-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .pf-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .pf-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .pf-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .pf-search{display:flex;align-items:stretch;width:320px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .pf-search:focus-within{border-color:#4a6cf7}
    .pf-search .pf-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .pf-search .form-control{height:38px;margin:0;border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.pf-search{width:100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="pf-head">
            <div>
                <h2 class="page-title">Proforma</h2>
                <div class="pf-sub">Create, print and manage proforma invoices</div>
            </div>
            <a href="{{ route('proforma.select.export-order') }}"
                class="btn btn-primary pf-create position-relative">
                <i class="ft-plus mr-1"></i> Create Proforma
            </a>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card pf-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="pf-toolbar">
                                <h5>Proforma List</h5>
                                <div class="pf-search">
                                    <span class="pf-search-ic"><i class="ft-search"></i></span>
                                    <input type="text" class="form-control" id="search"
                                        placeholder="Search proforma, order, contract, buyer" name="search" value="">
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
                                        <th>Proforma</th>
                                        <th>Export Order</th>
                                        <th>Buyer</th>
                                        <th>Product</th>
                                        <th>Quantity</th>
                                        <th>Mode of Terms</th>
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
        filterationCommon(`{{ route('get.proforma') }}`);
    });
</script>
@endsection

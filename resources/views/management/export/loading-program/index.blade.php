@extends('management.layouts.master')
@section('title')
    Export Loading Program Request
@endsection
@section('content')
<style>
    .lp-head{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px;margin-bottom:18px}
    .lp-head h2{margin:0}
    .lp-head .lp-sub{color:#8a94a6;font-size:13px;margin-top:2px}
    .lp-create{border-radius:8px;padding:9px 18px;font-weight:600;box-shadow:0 4px 12px rgba(0,0,0,.12)}
    .lp-card{border-radius:12px;box-shadow:0 2px 10px rgba(30,41,59,.06);overflow:hidden}
    .lp-card .card-header{background:#fff;border-bottom:1px solid #eef0f4;padding:14px 20px}
    .lp-toolbar{display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:10px}
    .lp-toolbar h5{margin:0;font-weight:600;color:#1e293b}
    .lp-search{display:flex;align-items:stretch;width:320px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
    .lp-search:focus-within{border-color:#4a6cf7}
    .lp-search .lp-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
    .lp-search .form-control{height:38px;margin:0;border:0 !important;box-shadow:none !important;border-radius:0;padding-left:10px !important;flex:1;min-width:0}
    @media (max-width:767px){.lp-search{width:100%}}
    #filteredData{padding:0}
</style>
<div class="content-wrapper">
    <section id="extended">
        <div class="lp-head">
            <div>
                <h2 class="page-title">Export Loading Program</h2>
                <div class="lp-sub">Loading programs and the trucks planned for each one</div>
            </div>
            <button onclick="openModal(this,'{{ route('export-loading-program.create') }}','Add Export Loading Program Request',false,'90%')" type="button"
                class="btn btn-primary lp-create position-relative">
                <i class="ft-plus mr-1"></i> Create Loading Program Request
            </button>
        </div>

        <div class="row">
            <div class="col-12">
                <div class="card lp-card">
                    <div class="card-header">
                        <form id="filterForm" class="form" onsubmit="return false;">
                            <input type="hidden" name="page" value="{{ request('page', 1) }}">
                            <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                            <div class="lp-toolbar">
                                <h5>Loading Program List</h5>
                                <div class="lp-search">
                                    <span class="lp-search-ic"><i class="ft-search"></i></span>
                                    <input type="text" class="form-control" id="search"
                                        placeholder="Search ID, EO, DO, vessel" name="search" value="{{ request('search', '') }}">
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
                                        <th>Program</th>
                                        <th>Export Orders</th>
                                        <th>Delivery Orders</th>
                                        <th>Vessel</th>
                                        <th>Trucks</th>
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
        filterationCommon(`{{ route('get.export-loading-program') }}`);
    });
</script>
@endsection

@extends('management.layouts.master')
@section('title')
    Suppliers
@endsection
@section('content')
    <style>
        .cu-filters{display:flex;align-items:flex-end;justify-content:flex-end;flex-wrap:wrap;gap:10px;margin:4px 0}
        .cu-field{display:flex;flex-direction:column;width:160px}
        .cu-field.cu-sm{width:120px}
        .cu-field label{font-size:12px;font-weight:600;color:#64748b;margin-bottom:4px}
        .cu-field .form-control{height:38px;margin:0;border-radius:8px}
        .cu-date{width:210px}
        .cu-search-field{width:260px}
        .cu-reset-field{width:auto}
        .cu-search{display:flex;align-items:stretch;height:38px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
        .cu-search:focus-within{border-color:#4a6cf7}
        .cu-search .cu-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
        .cu-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;height:36px;padding-left:10px !important;flex:1;min-width:0}
        .cu-reset{height:38px;border-radius:8px;margin:0;white-space:nowrap}
        @media (max-width:767px){.cu-field,.cu-field.cu-sm,.cu-date,.cu-search-field,.cu-reset-field,.cu-reset{width:100%}}
    </style>
    <div class="content-wrapper">

        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <h2 class="page-title"> Suppliers List</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    <button onclick="openModal(this,'{{ route('supplier.import-modal') }}','Import Suppliers')" type="button"
                        class="btn btn-success position-relative mr-1">
                        Import Suppliers
                    </button>
                    <button onclick="openModal(this,'{{ route('supplier.create') }}','Add Supplier')" type="button"
                        class="btn btn-primary position-relative ">
                        Create Supplier
                    </button>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm" class="form" onsubmit="return false;">
                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                <div class="cu-filters">
                                    <div class="cu-field">
                                        <label>Type</label>
                                        <select name="type" id="spType" class="form-control">
                                            <option value="">All Types</option>
                                            <option value="raw_material" @selected(request('type') === 'raw_material')>Raw Material</option>
                                            <option value="store_supplier" @selected(request('type') === 'store_supplier')>Store Supplier</option>
                                        </select>
                                    </div>
                                    <div class="cu-field cu-sm">
                                        <label>Status</label>
                                        <select name="status" id="spStatus" class="form-control">
                                            <option value="">All Status</option>
                                            <option value="active" @selected(request('status') === 'active')>Active</option>
                                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="cu-field cu-sm">
                                        <label>Gate Buying</label>
                                        <select name="gate_buying" id="spGate" class="form-control">
                                            <option value="">All</option>
                                            <option value="Yes" @selected(request('gate_buying') === 'Yes')>Yes</option>
                                            <option value="No" @selected(request('gate_buying') === 'No')>No</option>
                                        </select>
                                    </div>
                                    <div class="cu-field cu-sm">
                                        <label>Defaulter</label>
                                        <select name="defaulter" id="spDefaulter" class="form-control">
                                            <option value="">All</option>
                                            <option value="1" @selected(request('defaulter') === '1')>Yes</option>
                                            <option value="0" @selected(request('defaulter') === '0')>No</option>
                                        </select>
                                    </div>
                                    <div class="cu-field">
                                        <label>Location</label>
                                        <select name="location_id" id="spLocation" class="form-control">
                                            <option value="">All Locations</option>
                                            @foreach ($locations as $location)
                                                <option value="{{ $location->id }}" @selected((string) request('location_id') === (string) $location->id)>{{ $location->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="cu-field cu-date">
                                        <label>Created Date</label>
                                        <input type="text" name="daterange" id="spDaterange" class="form-control"
                                            placeholder="All dates" autocomplete="off" value="{{ request('daterange', '') }}">
                                    </div>
                                    <div class="cu-field cu-search-field">
                                        <label>Search</label>
                                        <div class="cu-search">
                                            <span class="cu-search-ic"><i class="ft-search"></i></span>
                                            <input type="text" class="form-control" id="search" name="search"
                                                placeholder="Name, company, owner, code" value="{{ request('search', '') }}">
                                        </div>
                                    </div>
                                    <div class="cu-field cu-reset-field">
                                        <button type="button" id="spReset" class="btn btn-outline-secondary cu-reset" title="Clear filters">
                                            <i class="ft-rotate-ccw"></i> Reset
                                        </button>
                                    </div>
                                </div>
                            </form>


                            {{-- <a href="{{ route('export-roles') }}" class="btn btn-warning">Export Roles</a> --}}
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="table m-0">
                                    <thead>
                                        <tr>
                                            <th class="col-sm-1">S No. </th>
                                            <th class="col-sm-2">Supplier </th>
                                            <th class="col-sm-2">Company </th>
                                            <th class="col-sm-3">Address</th>
                                            <th class="col-sm-1">Status</th>
                                            <th class="col-sm-2">Created</th>
                                            <th class="col-sm-1">Action</th>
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
            filterationCommon(`{{ route('get.supplier') }}`)

            // Date range "Clear": reload the list without the date filter
            $('#spDaterange').on('cancel.daterangepicker', function () {
                $(this).val('').data('fcLastVal', null).trigger('keyup');
            });

            // Reset all filters and reload from page 1
            $('#spReset').on('click', function () {
                $('#spType, #spStatus, #spGate, #spDefaulter, #spLocation').val('');
                $('#spDaterange, #search').val('');
                $('#filterForm').find('input, select').each(function () {
                    $(this).data('fcLastVal', $(this).val());
                });
                $('#spType').trigger('change');
            });
        });
    </script>
@endsection

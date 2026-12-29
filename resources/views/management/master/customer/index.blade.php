@extends('management.layouts.master')
@section('title')
    Customers
@endsection
@section('content')
    <style>
        .cu-filters{display:flex;align-items:flex-end;justify-content:flex-end;flex-wrap:wrap;gap:10px;margin:4px 0}
        .cu-field{display:flex;flex-direction:column;width:160px}
        .cu-field label{font-size:12px;font-weight:600;color:#64748b;margin-bottom:4px}
        .cu-field .form-control{height:38px;margin:0;border-radius:8px}
        .cu-date{width:210px}
        .cu-search-field{width:280px}
        .cu-reset-field{width:auto}
        .cu-search{display:flex;align-items:stretch;height:38px;border:1px solid #d9dee7;border-radius:8px;background:#fff;overflow:hidden}
        .cu-search:focus-within{border-color:#4a6cf7}
        .cu-search .cu-search-ic{display:flex;align-items:center;justify-content:center;width:38px;flex-shrink:0;color:#9aa4b5;background:#f8fafc;border-right:1px solid #eef0f4}
        .cu-search .form-control{border:0 !important;box-shadow:none !important;border-radius:0;height:36px;padding-left:10px !important;flex:1;min-width:0}
        .cu-reset{height:38px;border-radius:8px;margin:0;white-space:nowrap}
        @media (max-width:767px){.cu-field,.cu-date,.cu-search-field{width:100%}.cu-reset-field{width:100%}.cu-reset{width:100%}}
    </style>
    <div class="content-wrapper">

        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <h2 class="page-title"> Customers List</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    @canAccess('customer-import')
                    <button onclick="openModal(this,'{{ route('customer.import-modal') }}','Import Customers')"
                        type="button" class="btn btn-success position-relative mr-1">
                        Import Customers
                    </button>
                    @endcanAccess

                    @canAccess('customer-create')
                    <button onclick="openModal(this,'{{ route('customer.create') }}','Add Customer')" type="button"
                        class="btn btn-primary position-relative ">
                        Create Customer
                    </button>
                    @endcanAccess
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
                                        <select name="type" id="cuType" class="form-control">
                                            <option value="">All Types</option>
                                            <option value="local" @selected(request('type') === 'local')>Local</option>
                                            <option value="international" @selected(request('type') === 'international')>International</option>
                                        </select>
                                    </div>
                                    <div class="cu-field">
                                        <label>Status</label>
                                        <select name="status" id="cuStatus" class="form-control">
                                            <option value="">All Status</option>
                                            <option value="active" @selected(request('status') === 'active')>Active</option>
                                            <option value="inactive" @selected(request('status') === 'inactive')>Inactive</option>
                                        </select>
                                    </div>
                                    <div class="cu-field">
                                        <label>Location</label>
                                        <select name="location_id" id="cuLocation" class="form-control">
                                            <option value="">All Locations</option>
                                            @foreach ($locations as $location)
                                                <option value="{{ $location->id }}" @selected((string) request('location_id') === (string) $location->id)>{{ $location->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="cu-field cu-date">
                                        <label>Created Date</label>
                                        <input type="text" name="daterange" id="cuDaterange" class="form-control"
                                            placeholder="All dates" autocomplete="off" value="{{ request('daterange', '') }}">
                                    </div>
                                    <div class="cu-field cu-search-field">
                                        <label>Search</label>
                                        <div class="cu-search">
                                            <span class="cu-search-ic"><i class="ft-search"></i></span>
                                            <input type="text" class="form-control" id="search" name="search"
                                                placeholder="Name, company, code, account" value="{{ request('search', '') }}">
                                        </div>
                                    </div>
                                    <div class="cu-field cu-reset-field">
                                        <button type="button" id="cuReset" class="btn btn-outline-secondary cu-reset" title="Clear filters">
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
                                            <th class="col-sm-2">Customer </th>
                                            <th class="col-sm-2">Father Name </th>
                                            <th class="col-sm-2">Company </th>
                                            <th class="col-sm-2">COA Hierarchy </th>
                                            <th class="col-sm-1">Type </th>
                                            <th class="col-sm-1">Status</th>
                                            <th class="col-sm-2">Address</th>
                                            <th class="col-sm-1">Created</th>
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
        $(document).ready(function () {
            filterationCommon(`{{ route('get.customer') }}`)

            // Date range "Clear": reload the list without the date filter
            $('#cuDaterange').on('cancel.daterangepicker', function () {
                $(this).val('').data('fcLastVal', null).trigger('keyup');
            });

            // Reset all filters and reload from page 1
            $('#cuReset').on('click', function () {
                $('#cuType, #cuStatus, #cuLocation').val('');
                $('#cuDaterange, #search').val('');
                $('#filterForm').find('input, select').each(function () {
                    $(this).data('fcLastVal', $(this).val());
                });
                $('#cuType').trigger('change');
            });
        });
    </script>
@endsection
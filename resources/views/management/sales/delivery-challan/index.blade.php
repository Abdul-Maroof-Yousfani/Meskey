@extends('management.layouts.master')
@section('title')
    Delivery Challan
@endsection
@section('content')
    {{-- Select2 sets a fixed px width on init; force full column width so filters line up --}}
    <style>
        #filterForm .select2-container { width: 100% !important; max-width: 100%; }
    </style>
    <div class="content-wrapper">
        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <h2 class="page-title">Delivery Challan</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    @canAccess('sales-delivery-challan-create')
                    <button
                        onclick="openModal(this,'{{ route('sales.delivery-challan.create') }}','Create Delivery Challan',false,'60%')"
                        type="button" class="btn btn-primary position-relative">
                        Create Delivery Challan
                    </button>
                    @endcanAccess
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            {{-- data-filter-apply: filters apply only on Generate (desktop) / Show results (mobile) --}}
                            <form id="filterForm" class="form" data-filter-sheet data-filter-apply>
                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                {{-- All fields share one row, so nothing wraps to a second row --}}
                                <div class="row mx-0 align-items-end flex-nowrap">
                                    <div class="px-1 mb-2 text-left" style="flex: 1 1 0; min-width: 0;">
                                        <label for="do_id_for_filter" class="form-label">DO No</label>
                                        <select name="do_id_for_filter" id="do_id_for_filter" class="form-control select2">
                                            <option value="all">All DO</option>
                                            @foreach ($deliveryOrders as $do)
                                                <option value="{{ $do->id }}" {{ request('do_id_for_filter') == $do->id ? 'selected' : '' }}>
                                                    {{ $do->reference_no }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="px-1 mb-2 text-left" style="flex: 1 1 0; min-width: 0;">
                                        <label for="customer_id_for_filter" class="form-label">Customer</label>
                                        <select name="customer_id_for_filter" id="customer_id_for_filter" class="form-control select2">
                                            <option value="all">All Customers</option>
                                            @foreach ($customers as $customer)
                                                <option value="{{ $customer->id }}" {{ request('customer_id_for_filter') == $customer->id ? 'selected' : '' }}>
                                                    {{ $customer->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="px-1 mb-2 text-left" style="flex: 1 1 0; min-width: 0;">
                                        <label for="item_id_for_filter" class="form-label">Item</label>
                                        <select name="item_id_for_filter" id="item_id_for_filter" class="form-control select2">
                                            <option value="all">All Items</option>
                                            @foreach ($items as $item)
                                                <option value="{{ $item->id }}" {{ request('item_id_for_filter') == $item->id ? 'selected' : '' }}>
                                                    {{ $item->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="px-1 mb-2 text-left" style="flex: 1 1 0; min-width: 0;">
                                        <label for="date_range_for_filter" class="form-label">Date</label>
                                        <input type="text" class="form-control" name="date_range_for_filter" id="date_range_for_filter"
                                            placeholder="Select Date Range"
                                            value="{{ request('date_range_for_filter', '') }}">
                                    </div>
                                    <div class="px-1 mb-2 text-left" style="flex: 1 1 0; min-width: 0;">
                                        <label for="status_for_filter" class="form-label">Status</label>
                                        <select name="status_for_filter" id="status_for_filter" class="form-control select2">
                                            <option value="all" {{ request('status_for_filter') == 'all' ? 'selected' : '' }}>All Status</option>
                                            <option value="pending" {{ request('status_for_filter') == 'pending' ? 'selected' : '' }}>Pending</option>
                                            <option value="approved" {{ request('status_for_filter') == 'approved' ? 'selected' : '' }}>Approved</option>
                                            <option value="rejected" {{ request('status_for_filter') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                            <option value="reverted" {{ request('status_for_filter') == 'reverted' ? 'selected' : '' }}>Reverted</option>
                                        </select>
                                    </div>
                                    <div class="px-1 mb-2 text-left" style="flex: 1 1 0; min-width: 0;">
                                        <label for="truck_no_for_filter" class="form-label">Truck No</label>
                                        <input type="text" class="form-control" id="truck_no_for_filter"
                                            placeholder="e.g. ABC-123" name="truck_no_for_filter"
                                            value="{{ request('truck_no_for_filter', '') }}">
                                    </div>
                                    <div class="px-1 mb-2 text-left" style="flex: 2 1 0; min-width: 0;">
                                        <label for="search_for_filter" class="form-label">Search</label>
                                        <input type="text" class="form-control" id="search_for_filter"
                                            placeholder="Search" name="search_for_filter"
                                            value="{{ request('search_for_filter', '') }}">
                                    </div>
                                    <div class="px-1 mb-2 text-left hide-mobile" style="flex: 0 0 auto;">
                                        <button type="submit" class="btn btn-primary mb-0" title="Apply filters">
                                            <i class="ft-search mr-1"></i> Generate
                                        </button>
                                    </div>
                                </div>
                            </form>
                            {{-- <a href="{{ route('export-roles') }}" class="btn btn-warning">Export Roles</a> --}}
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="hide-mobile table m-0">
                                    <thead>
                                        <tr>
                                            <th class="col-3">SO NO</th>
                                            {{-- <th class="col-2">Location</th> --}}
                                            <th class="col-3">Customer</th>
                                            <th class="col-2 text-right">Qty</th>
                                            <th class="col-1">Truck No</th>
                                            {{-- <th class="col-1 text-right">Approved Qty</th> --}}
                                            <th class="col-1">Contract Type</th>
                                            <th class="col-1">Status</th>
                                            <th class="col-1">Action</th>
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
            // Filter only on Generate / Show results / Enter (not on field change)
            const runDcFilter = filterationCommon_withbtn(`{{ route('sales.get.delivery-challan.list') }}`);
            window.filterRunners = window.filterRunners || {};
            window.filterRunners.filterForm = runDcFilter; // list refresh after create / edit
            $('#filterForm').on('submit', function (e) {
                e.preventDefault();
                runDcFilter();
            });
            runDcFilter(true); // first load: page from URL

            // Initialize daterangepicker on the filter input (value only, list loads on Generate)
            $('#date_range_for_filter').daterangepicker({
                autoUpdateInput: false,
                locale: {
                    cancelLabel: 'Clear'
                }
            });

            $('#date_range_for_filter').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD'));
            });

            $('#date_range_for_filter').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
            });
            
            // Re-initialize select2 after any AJAX update to preserve selected value in visual UI
            $(document).on('ajaxSuccess', function() {
                $('#do_id_for_filter, #customer_id_for_filter, #item_id_for_filter, #status_for_filter').select2();
            });
        });
    </script>
@endsection
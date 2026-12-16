@extends('management.layouts.master')
@section('title')
    Sales Order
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
                    <h2 class="page-title">Sale Orders</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    @canAccess('sale-order-create')
                    <button
                        onclick="openModal(this,'{{ route('sales.sale-order.create') }}','Create Sale Order',false,'90%')"
                        type="button" class="btn btn-primary position-relative">
                        Create Sale Order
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
                                {{-- Equal width fields (6 per row) with row gap, so wrapped rows stay aligned --}}
                                <div class="row mx-0 align-items-end">
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left">
                                        <label for="created_at_for_filter" class="form-label">Created At</label>
                                        <input type="text" class="form-control" name="created_at_for_filter" id="created_at_for_filter"
                                            placeholder="Created At"
                                            value="{{ request('created_at_for_filter', '') }}">
                                    </div>
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left">
                                        <label for="so_no" class="form-label">SO No</label>
                                        <input type="text" class="form-control" id="so_no_for_filter"
                                            placeholder="SO No" name="so_no_for_filter"
                                            value="{{ request('so_no_for_filter', '') }}">
                                    </div>
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left">
                                        <label for="inquiry_id_for_filter" class="form-label">Sale Inquiry No</label>
                                        <select name="inquiry_id_for_filter" id="inquiry_id_for_filter" class="form-control select2">
                                            <option value="all">All Inquiries</option>
                                            @foreach ($saleInquiries as $inquiry)
                                                <option value="{{ $inquiry->id }}" {{ request('inquiry_id_for_filter') == $inquiry->id ? 'selected' : '' }}>
                                                    {{ $inquiry->inquiry_no }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left">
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
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left">
                                        <label for="location_id_for_filter" class="form-label">Location</label>
                                        <select name="location_id_for_filter" id="location_id_for_filter" class="form-control select2">
                                            <option value="all">All Locations</option>
                                            @foreach ($companyLocations as $location)
                                                <option value="{{ $location->id }}" {{ request('location_id_for_filter') == $location->id ? 'selected' : '' }}>
                                                    {{ $location->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left">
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
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left">
                                        <label for="delivery_date_for_filter" class="form-label">Delivery Date</label>
                                        <input type="text" class="form-control" name="delivery_date_for_filter" id="delivery_date_for_filter"
                                            placeholder="Delivery Date"
                                            value="{{ request('delivery_date_for_filter', '') }}">
                                    </div>
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left">
                                        <label for="status_for_filter" class="form-label">Status</label>
                                        <select name="status_for_filter" id="status_for_filter" class="form-control select2">
                                            <option value="all" {{ request('status_for_filter') == 'all' ? 'selected' : '' }}>All Status</option>
                                            <option value="pending" {{ request('status_for_filter') == 'pending' ? 'selected' : '' }}>Pending</option>
                                            <option value="approved" {{ request('status_for_filter') == 'approved' ? 'selected' : '' }}>Approved</option>
                                            <option value="rejected" {{ request('status_for_filter') == 'rejected' ? 'selected' : '' }}>Rejected</option>
                                            <option value="reverted" {{ request('status_for_filter') == 'reverted' ? 'selected' : '' }}>Reverted</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left">
                                        <label for="contract_status_f" class="form-label">Contract</label>
                                        <select name="contract_status_f" id="contract_status_f" class="form-control select2">
                                            <option value="all" {{ request('contract_status_f') == 'all' ? 'selected' : '' }}>All Contracts</option>
                                            <option value="pending" {{ request('contract_status_f', 'pending') == 'pending' ? 'selected' : '' }}>Active / Pending</option>
                                            <option value="closed" {{ request('contract_status_f') == 'closed' ? 'selected' : '' }}>Closed</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left">
                                        <label for="search_for_filter" class="form-label">Search</label>
                                        <input type="text" class="form-control" id="search_for_filter"
                                            placeholder="Search" name="search_for_filter"
                                            value="{{ request('search_for_filter', '') }}">
                                    </div>
                                    <div class="col-12 col-md-2 px-1 mb-2 text-left hide-mobile">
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
                                            <th class="col-4">Customer</th>
                                            <th class="col-2 text-right">Max Qty</th>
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
            const runOrderFilter = filterationCommon_withbtn(`{{ route('sales.get.sales-order.list') }}`);
            window.filterRunners = window.filterRunners || {};
            window.filterRunners.filterForm = runOrderFilter; // list refresh after create / edit
            $('#filterForm').on('submit', function (e) {
                e.preventDefault();
                runOrderFilter();
            });
            runOrderFilter(true); // first load: page from URL

            // Initialize daterangepicker on the filter inputs (value only, list loads on Generate)
            $('#created_at_for_filter, #delivery_date_for_filter').daterangepicker({
                autoUpdateInput: false,
                locale: {
                    cancelLabel: 'Clear'
                }
            });

            $('#created_at_for_filter, #delivery_date_for_filter').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD'));
            });

            $('#created_at_for_filter, #delivery_date_for_filter').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
            });

            // Re-initialize select2 after any AJAX update to preserve selected value in visual UI
            $(document).on('ajaxSuccess', function() {
                $('#inquiry_id_for_filter, #customer_id_for_filter, #location_id_for_filter, #item_id_for_filter, #status_for_filter, #contract_status_f').select2();
            });

            // Auto open view drawer if view_id is passed in query string (from notification)
            var urlParams = new URLSearchParams(window.location.search);
            var viewId = urlParams.get('view_id');
            if (viewId) {
                // Remove view_id from the URL so a reload does not open it again
                urlParams.delete('view_id');
                var cleanQs = urlParams.toString();
                window.history.replaceState(window.history.state, '', window.location.pathname + (cleanQs ? '?' + cleanQs : '') + window.location.hash);

                var viewUrl = "{{ url('sales/sales-order') }}/" + viewId + "/view";
                setTimeout(function () {
                    if (typeof openModal === 'function') {
                        openModal(null, viewUrl, 'View Sales Order', false, '90%');
                    }
                }, 400);
            }
        });
    </script>
@endsection
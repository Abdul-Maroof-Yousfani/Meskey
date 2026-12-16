@extends('management.layouts.master')
@section('title')
    Logistics Bill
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
                    <h2 class="page-title">Logistics Bill</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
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
                                {{-- All fields share one row equally, so nothing wraps --}}
                                <div class="row mx-0 align-items-end flex-nowrap">
                                    <div class="px-1 mb-2 text-left" style="flex: 1 1 0; min-width: 0;">
                                        <label for="dc_id_for_filter" class="form-label">DC No</label>
                                        <select name="dc_id_for_filter" id="dc_id_for_filter" class="form-control select2">
                                            <option value="all">All DC</option>
                                            @foreach ($deliveryChallans as $dc)
                                                <option value="{{ $dc->id }}" {{ request('dc_id_for_filter') == $dc->id ? 'selected' : '' }}>
                                                    {{ $dc->dc_no }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="px-1 mb-2 text-left" style="flex: 1 1 0; min-width: 0;">
                                        <label for="dc_date_for_filter" class="form-label">DC Date</label>
                                        <input type="text" class="form-control" name="dc_date_for_filter" id="dc_date_for_filter"
                                            placeholder="Select Date Range"
                                            value="{{ request('dc_date_for_filter', '') }}">
                                    </div>
                                    <div class="px-1 mb-2 text-left" style="flex: 1 1 0; min-width: 0;">
                                        <label for="created_at_for_filter" class="form-label">Created At</label>
                                        <input type="text" class="form-control" name="created_at_for_filter" id="created_at_for_filter"
                                            placeholder="Select Date Range"
                                            value="{{ request('created_at_for_filter', '') }}">
                                    </div>
                                    <div class="px-1 mb-2 text-left" style="flex: 1 1 0; min-width: 0;">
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
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="hide-mobile table m-0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Party (Customer)</th>
                                            <th>DO#</th>
                                            <th>DC#</th>
                                            <th>Commodity Name</th>
                                            <th>Truck#</th>
                                            <th>Dispatch Date</th>
                                            <th>Status</th>
                                            <th>Action</th>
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
            const runLbFilter = filterationCommon_withbtn(`{{ route('sales.get.logistics-bill.list') }}`);
            window.filterRunners = window.filterRunners || {};
            window.filterRunners.filterForm = runLbFilter; // list refresh after edit
            $('#filterForm').on('submit', function (e) {
                e.preventDefault();
                runLbFilter();
            });
            runLbFilter(true); // first load: page from URL

            // Date range pickers (value only, list loads on Generate)
            $('#dc_date_for_filter, #created_at_for_filter').daterangepicker({
                autoUpdateInput: false,
                locale: {
                    cancelLabel: 'Clear'
                }
            });

            $('#dc_date_for_filter, #created_at_for_filter').on('apply.daterangepicker', function(ev, picker) {
                $(this).val(picker.startDate.format('YYYY-MM-DD') + ' - ' + picker.endDate.format('YYYY-MM-DD'));
            });

            $('#dc_date_for_filter, #created_at_for_filter').on('cancel.daterangepicker', function(ev, picker) {
                $(this).val('');
            });
        });
    </script>
@endsection

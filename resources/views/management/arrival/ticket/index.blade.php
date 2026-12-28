@extends('management.layouts.master')
@section('title')
    Arrival Ticket
@endsection
@section('content')
    <div class="content-wrapper ">
        <section id="extended">
            {{-- mph-head: mobile par app-bar (partials/mobile-page-head). Desktop same. --}}
            @include('management.layouts.partials.mobile-page-head')
            <div class="row w-100 mx-auto align-items-center mph-head">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 col-6 mph-title-col">
                    <div class="mph-sub">Arrival</div>
                    <h2 class="page-title mb-0"> Ticket Listddd</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 col-6 text-right mph-actions">
                    <!-- <button onclick="openModal(this,'{{ route('ticket.create') }}?quick=1','Add Ticket')" type="button"
                                        class="btn btn-primary position-relative ">
                                        Quick Create Ticket
                                    </button> -->
                    <a href="{{ route('ticket.create') }}" class="btn btn-primary position-relative mph-create"
                        aria-label="Create Ticket" title="Create Ticket">
                        <i class="ft-plus mph-create-icon"></i><span class="mph-create-text">Create Ticket</span>
                    </a>
                </div>
            </div>
            {{-- hide-mobile: sirf mobile par chhupa (mobile-ui.css section 1), desktop par dikhta hai --}}
            <div class="row mt-3 mt-md-0">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            {{-- data-filter-apply: filter sirf "Search" (desktop) / "Show results" (mobile sheet) par lagta
                            hai,
                            field badalne par nahi. JS: filterationCommon_withbtn (scripts.js) --}}
                            <form id="filterForm" class="form" data-filter-apply>
                                @php
                                    $today = \Carbon\Carbon::today()->format('Y-m-d');
                                    $oneMonthAgo = \Carbon\Carbon::today()->subMonth()->format('Y-m-d');
                                @endphp

                                <div class="row mx-0 align-items-end flex-nowrap"
                                    style="overflow-x: auto; padding-bottom: 10px;">
                                    <div class="px-1 text-left" style="min-width: 180px; flex: 1 1 180px;">
                                        <label>Location:</label>
                                        <select name="company_location_id" id="company_location"
                                            class="form-control select22">
                                            <option value="">Location</option>
                                        </select>
                                    </div>
                                    <div class="px-1 text-left" style="min-width: 180px; flex: 1 1 180px;">
                                        <label>Date Range:</label>
                                        <input type="text" name="daterange" class="form-control"
                                            value="{{ request('daterange', \Carbon\Carbon::now()->subMonth()->format('m/d/Y') . ' - ' . \Carbon\Carbon::now()->format('m/d/Y')) }}" />
                                    </div>
                                    <div class="px-1 text-left" style="min-width: 180px; flex: 1 1 180px;">
                                        <label>Accounts Of:</label>
                                        <select name="supplier_id" id="supplier_id_f" class="form-control select2">
                                            <option value="">All</option>
                                        </select>
                                    </div>
                                    <div class="px-1 text-left" style="min-width: 180px; flex: 1 1 180px;">
                                        <label>QC Status:</label>
                                        <select name="qc_status" id="qc_status_f" class="form-control selectWithoutAjax">
                                            <option value="">All</option>
                                            <option value="pending">Pending</option>
                                            <option value="approved">Approved</option>
                                            <option value="rejected">Rejected</option>
                                        </select>
                                    </div>
                                    <div class="px-1 text-left" style="min-width: 180px; flex: 1 1 180px;">
                                        <label class="form-label">Ticket No.</label>
                                        <input type="text" class="form-control" placeholder="Ticket#"
                                            name="unique_no_filter" value="{{ request('unique_no_filter') }}">
                                    </div>
                                    <div class="px-1 text-left" style="min-width: 180px; flex: 1 1 180px;">
                                        <label class="form-label">Commodity</label>
                                        <select name="product_id" id="commodity_f" class="form-control select2">
                                            <option value="">Commodity</option>
                                        </select>
                                    </div>
                                    <div class="px-1 text-left" style="min-width: 180px; flex: 1 1 180px;">
                                        <label class="form-label">Miller</label>
                                        <select name="miller_id" id="miller_id_f" class="form-control select2">
                                            <option value="">All</option>
                                        </select>
                                    </div>
                                    <div class="px-1 text-left" style="min-width: 180px; flex: 1 1 180px;">
                                        <label class="form-label">Truck No</label>
                                        <input type="text" class="form-control" placeholder="Truck#" name="truck_no"
                                            value="{{ request('truck_no') }}">
                                    </div>
                                    <div class="px-1 text-left" style="min-width: 180px; flex: 1 1 180px;">
                                        <label class="form-label">Bilty No</label>
                                        <input type="text" class="form-control" placeholder="Bilty#" name="bilty_no"
                                            value="{{ request('bilty_no') }}">
                                    </div>
                                    <div class="px-1 text-left" style="min-width: 180px; flex: 1 1 180px;">
                                        <label class="form-label">Station</label>
                                        <select name="station_id" id="station_id_f" class="form-control select2">
                                            <option value="">All</option>
                                        </select>
                                    </div>

                                    {{-- Search: desktop par; mobile par sheet ka "Show results" yahi kaam karta hai --}}
                                    <div class="px-1 text-left hide-mobile" style="flex: 0 0 auto;">
                                        <button type="submit" class="btn btn-primary mb-0" title="Apply filters">
                                            <i class="ft-search mr-1"></i> Search
                                        </button>
                                    </div>

                                    <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                    <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="table m-0 hide-mobile">
                                    <thead>
                                        <tr>
                                            <th class="col-sm-2">Ticket No. </th>
                                            <th class="col-sm-3">Commodity</th>
                                            <th class="col-sm-3">Miller</th>
                                            <th class="col-sm-1">Truck No</th>
                                            <th class="col-sm-1">Bilty No</th>
                                            <th class="col-sm-1">Station</th>
                                            <th class="col-sm-1">First QC</th>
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
            $('#qc_status_f').select2();

            // Filter sirf Search / Show results / Enter par (change par nahi)
            const runTicketFilter = filterationCommon_withbtn(`{{ route('get.ticket') }}`);
            window.filterRunners = window.filterRunners || {};
            window.filterRunners.filterForm = runTicketFilter; // list refresh (edit / bilty return ke baad)
            $('#filterForm').on('submit', function (e) {
                e.preventDefault();
                runTicketFilter();
            });
            runTicketFilter(true); // pehla load: URL wala page
            initializeDynamicSelect2('#commodity_f', 'products', 'name', 'id', true, false, true, true);
            initializeDynamicSelect2('#miller_id_f', 'millers', 'name', 'id', true, false, true, true);
            initializeDynamicSelect2('#station_id_f', 'stations', 'name', 'id', true, false, true, true);

            // Custom Dependent Select for Arrival Ticket to include "All Accounts"
            const $locationEl = $('#company_location');
            const $supplierEl = $('#supplier_id_f');

            $locationEl.select2({
                ajax: {
                    url: "/dynamic-dependent-fetch-data",
                    type: "GET",
                    dataType: "json",
                    delay: 250,
                    data: function (params) {
                        return {
                            search: params.term || "",
                            table: 'company_locations',
                            column: 'name',
                            idColumn: 'id',
                            enableTags: true,
                            targetTable: 'suppliers',
                            targetColumn: 'company_location_ids',
                            fetchMode: "source",
                        };
                    },
                    processResults: function (data) {
                        return { results: data.items };
                    },
                },
                minimumInputLength: 0,
                placeholder: "Location",
                allowClear: true
            });

            $supplierEl.select2({
                ajax: {
                    url: "/dynamic-dependent-fetch-data",
                    dataType: "json",
                    delay: 250,
                    data: function (params) {
                        return {
                            search: params.term,
                            table: 'suppliers',
                            column: 'name',
                            idColumn: "id",
                            targetTable: 'suppliers',
                            targetColumn: 'company_location_ids',
                            fetchMode: "target",
                            sourceId: $locationEl.val(),
                        };
                    },
                    processResults: function (data) {
                        let res = data.items;
                        res.unshift({ id: "", text: "All Accounts" });
                        return { results: res };
                    },
                },
                minimumInputLength: 0,
                placeholder: "All Accounts",
                allowClear: true
            });

            $locationEl.on("change", function () {
                const selectedId = $(this).val();
                $supplierEl.val(null).trigger("change");

                if (selectedId) {
                    $.ajax({
                        url: "/dynamic-dependent-fetch-data",
                        data: {
                            table: 'suppliers',
                            column: 'name',
                            fetchMode: "target",
                            sourceId: selectedId,
                        },
                        success: function (data) {
                            const options = data.items.map(
                                (item) => new Option(item.text, item.id)
                            );
                            options.unshift(new Option("All Accounts", ""));
                            $supplierEl.empty().append(options).trigger("change");
                        },
                    });
                }
            });
        });
    </script>
@endsection
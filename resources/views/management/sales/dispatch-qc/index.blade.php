@extends('management.layouts.master')
@section('title')
    Sales QC
@endsection
@section('content')
    <div class="content-wrapper">

        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <h2 class="page-title"> Dispatch QC</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    @canAccess('dispatch-qc')
                    <button onclick="openModal(this,'{{ route('sales.dispatch-qc.create') }}','Add Dispatch QC')"
                        type="button" class="btn btn-primary position-relative ">
                        Create Dispatch QC
                    </button>
                    @endcanAccess
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            {{-- data-filter-apply: filter applies only on Search button (desktop) / Show results (mobile) --}}
                            <form id="filterForm" class="form" data-filter-sheet data-filter-apply>
                                <div class="row ">
                                    <div class="col-md-12 my-1 ">
                                        <div class="row justify-content-end align-items-end text-right">
                                            <div class="col-md-2 text-left">
                                                <label for="search" class="form-label">Search</label>
                                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                                <input type="text" class="form-control" id="search"
                                                    placeholder="Search here" name="search"
                                                    value="{{ request('search', '') }}">
                                            </div>
                                            <div class="col-auto pl-0 hide-mobile">
                                                <button type="submit" class="btn btn-primary mb-0" title="Apply filters">
                                                    <i class="ft-search mr-1"></i> Search
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="hide-mobile table table-striped m-0">
                                    <thead>
                                        <tr>
                                            <th>Ticket No.</th>
                                            <th>Truck No.</th>
                                            <!-- <th>Customer</th> -->
                                            <th>Commodity</th>
                                            <th>Status</th>
                                            <th>Created</th>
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
            // Filter only on Search button / Show results / Enter (not while typing)
            const runDqcFilter = filterationCommon_withbtn(`{{ route('sales.get.dispatch-qc') }}`);
            window.filterRunners = window.filterRunners || {};
            window.filterRunners.filterForm = runDqcFilter; // list refresh after create / edit
            $('#filterForm').on('submit', function (e) {
                e.preventDefault();
                runDqcFilter();
            });
            runDqcFilter(true); // first load: page from URL
        });
    </script>
@endsection
@extends('management.layouts.master')
@section('title')
    Second Weighbridge
@endsection
@section('content')
    <div class="content-wrapper">

        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <h2 class="page-title"> Second Weighbridge</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    @canAccess('sales-second-weighbridge')
                    <button onclick="openModal(this,'{{ route('sales.second-weighbridge.create') }}','Add Second Weighbridge')"
                        type="button" class="btn btn-primary position-relative ">
                        Create Second Weighbridge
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
                                <table class="hide-mobile table m-0">
                                    <thead>
                                        <tr>
                                            <th class="col-sm-1">DO No.</th>
                                            <th class="col-sm-2">Customer</th>
                                            <th class="col-sm-2">Commodity</th>
                                            <th class="col-sm-1">Net Weight</th>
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
            // Filter only on Search button / Show results / Enter (not while typing)
            const runSwFilter = filterationCommon_withbtn(`{{ route('sales.get.second-weighbridge') }}`);
            window.filterRunners = window.filterRunners || {};
            window.filterRunners.filterForm = runSwFilter; // list refresh after create / edit
            $('#filterForm').on('submit', function (e) {
                e.preventDefault();
                runSwFilter();
            });
            runSwFilter(true); // first load: page from URL
        });
    </script>
@endsection

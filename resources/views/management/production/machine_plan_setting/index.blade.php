@extends('management.layouts.master')
@section('title')
    Machine Plan Setting List
@endsection
@section('content')
    <div class="content-wrapper">
        <section id="extended">
            @include('management.layouts.partials.mobile-page-head')
            <div class="row w-100 mx-auto mph-head">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 mph-title-col">
                    <div class="mph-sub">Production</div>
                    <h2 class="page-title"> Machine Plan Setting List</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right mph-actions">
                    <button
                        onclick="openModal(this,'{{ route('machine-plan-setting.create') }}','Add Machine Plan Setting',false,'85%')"
                        type="button" class="btn btn-primary position-relative mph-create"
                        aria-label="Add Machine Plan Setting" title="Add Machine Plan Setting">
                        <i class="ft-plus mph-create-icon"></i><span class="mph-create-text">Add Machine Plan Setting</span>
                    </button>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm" class="form">
                                <div class="row ">
                                    <div class="col-md-12 my-1 ">
                                        <div class="row justify-content-end text-right">
                                            <div class="col-md-2">
                                                <label for="filter_company_location_id" class="form-label">Location</label>
                                                {{-- Own id: the create/edit drawer on this page has its own #company_location_id --}}
                                                <select name="company_location_id" id="filter_company_location_id" class="form-control">
                                                    <option value="">All Locations</option>
                                                    @foreach ($companyLocations as $location)
                                                        <option value="{{ $location->id }}" {{ request('company_location_id') == $location->id ? 'selected' : '' }}>{{ $location->name }}</option>
                                                    @endforeach
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <label for="search" class="form-label">Search</label>
                                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                                <input type="text" class="form-control" id="search"
                                                    placeholder="Job order, plant or voucher" name="search"
                                                    value="{{ request('search', '') }}">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="table m-0 hide-mobile">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Primary Job Order</th>
                                            <th>Plant</th>
                                            <th>Running Machines</th>
                                            <th>Breakdowns</th>
                                            <th>Voucher</th>
                                            <th>Created By</th>
                                            <th class="text-right">Action</th>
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
            filterationCommon(`{{ route('get.machine-plan-setting') }}`)

            // List ka ⋯ actions menu: table scroll box (table-responsive) me kat-ta tha,
            // is liye khulte waqt screen ke hisaab se position:fixed. Scroll/resize par band.
            $(document).on('shown.bs.dropdown', '.mps-actions', function () {
                var $menu = $(this).children('.dropdown-menu');
                var r = $(this).children('.mps-actions-btn')[0].getBoundingClientRect();
                var w = $menu.outerWidth(), h = $menu.outerHeight();
                var top = r.bottom + 4;
                if (top + h > window.innerHeight - 8) top = Math.max(8, r.top - h - 4); // neeche jagah nahi -> upar
                $menu.css({ position: 'fixed', top: top, left: Math.max(8, r.right - w), right: 'auto', transform: 'none' });
            });
            $(window).on('scroll resize', function () {
                $('.mps-actions.show > .mps-actions-btn').dropdown('hide');
            });
            $('#filteredData').on('scroll', function () {
                $('.mps-actions.show > .mps-actions-btn').dropdown('hide');
            });
        });
    </script>
@endsection

@extends('management.layouts.master')
@section('title')
    Machine Plan Setting List
@endsection
@section('content')
    <style>
        /* List actions menu (opened on <body>) */
        .mps-actions-btn { width: 34px; height: 34px; padding: 0; border-radius: 8px; }
        .mps-actions.is-open .mps-actions-btn { background: #eef4ff; color: #3466c2; }
        .mps-actions-menu { z-index: 1060; min-width: 200px; padding: 6px; border: 1px solid #e6ebf2; border-radius: 12px; background: #fff; box-shadow: 0 10px 30px rgba(16, 24, 40, .14); }
        .mps-actions-menu .mps-menu-title { padding: 6px 10px 8px; color: #94a3b8; font-size: 10.5px; font-weight: 700; letter-spacing: .5px; text-transform: uppercase; }
        .mps-actions-menu .dropdown-item { display: flex; align-items: center; gap: 10px; padding: 8px 10px; border-radius: 8px; color: #334155; font-size: 13px; font-weight: 600; }
        .mps-actions-menu .dropdown-item:hover, .mps-actions-menu .dropdown-item:focus { background: #f1f5f9; color: #1e293b; }
        .mps-actions-menu .dropdown-item.is-danger { color: #dc2626; }
        .mps-actions-menu .dropdown-item.is-danger:hover { background: #fef2f2; color: #b91c1c; }
        .mps-actions-menu .dropdown-divider { margin: 6px 4px; border-color: #eef2f7; }
        .mps-menu-icon { width: 28px; height: 28px; border-radius: 8px; display: inline-flex; align-items: center; justify-content: center; flex-shrink: 0; font-size: 14px; }
        .mps-menu-icon.is-logs { background: #fff4e5; color: #b45309; }
        .mps-menu-icon.is-edit { background: #eef4ff; color: #3466c2; }
        .mps-menu-icon.is-delete { background: #fee2e2; color: #dc2626; }
        .layout-dark .mps-actions-menu { background: #1e1e24; border-color: #33343d; }
        .layout-dark .mps-actions-menu .dropdown-item { color: #cbd5e1; }
        .layout-dark .mps-actions-menu .dropdown-item:hover { background: #26272e; color: #fff; }
        .layout-dark .mps-actions-menu .dropdown-divider { border-color: #33343d; }
    </style>
    <div class="content-wrapper">
        <section id="extended">
            @include('management.layouts.partials.mobile-page-head')
            <div class="row w-100 mx-auto mph-head">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 mph-title-col">
                    <div class="mph-sub">Production</div>
                    <h2 class="page-title"> Machine Plan Setting List</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right mph-actions">
                    @if (\App\Services\Production\ProductionAccessService::canCreatePlan())
                        <button
                            onclick="openModal(this,'{{ route('machine-plan-setting.create') }}','Add Machine Plan Setting',false,'95%')"
                            type="button" class="btn btn-primary position-relative mph-create"
                            aria-label="Add Machine Plan Setting" title="Add Machine Plan Setting">
                            <i class="ft-plus mph-create-icon"></i><span class="mph-create-text">Add Machine Plan Setting</span>
                        </button>
                    @endif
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

            // Actions menu: opens on click only. No .dropdown / Bootstrap: the theme (app-menu.js) opens every
            // .dropdown on hover. While open the menu sits on <body>, so a scrolling / transformed parent can't cut it.
            function mpsClose() {
                $('body > .mps-actions-menu').each(function () {
                    var owner = $(this).data('mpsOwner');
                    $(this).removeClass('show').removeAttr('style');
                    if (owner && document.body.contains(owner)) $(this).appendTo(owner);
                    else $(this).remove(); // the list reloaded
                });
                $('.mps-actions.is-open').removeClass('is-open');
            }

            $(document).on('click', '.mps-actions-btn', function (e) {
                e.preventDefault();
                var owner = this.parentNode, wasOpen = $(owner).hasClass('is-open');
                mpsClose();
                if (wasOpen) return;

                var $menu = $(owner).children('.mps-actions-menu');
                $(owner).addClass('is-open');
                $menu.data('mpsOwner', owner).appendTo('body').addClass('show');
                var r = this.getBoundingClientRect();
                var w = $menu.outerWidth(), h = $menu.outerHeight();
                var top = r.bottom + 6;
                if (top + h > window.innerHeight - 8) top = Math.max(8, r.top - h - 6); // no room below: open above
                var vw = document.documentElement.clientWidth;
                var left = Math.max(8, Math.min(r.right - w, vw - w - 8));
                $menu.css({ position: 'fixed', top: top, left: left, right: 'auto', transform: 'none' });
            });

            // Outside click closes; an option closes after its own click ran (capture phase: nothing can stop it)
            document.addEventListener('click', function (e) {
                if (!$('.mps-actions.is-open').length || $(e.target).closest('.mps-actions-btn').length) return;
                var $menu = $('body > .mps-actions-menu');
                if ($menu.length && $menu[0].contains(e.target)) {
                    if ($(e.target).closest('.dropdown-item').length) setTimeout(mpsClose, 0);
                    return;
                }
                mpsClose();
            }, true);
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') mpsClose();
            });
            $(window).on('scroll resize', mpsClose);
            $('#filteredData').on('scroll', mpsClose);
            $(document).ajaxComplete(function () {
                $('body > .mps-actions-menu').filter(function () { return !document.body.contains($(this).data('mpsOwner')); }).remove();
            });
        });
    </script>
@endsection

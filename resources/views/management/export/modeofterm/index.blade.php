@extends('management.layouts.master')
@section('title')
    Mode Of Terms
@endsection
@section('content')
    @include('management.export.modeofterm.partials.styles')

    <div class="content-wrapper">
        <section id="extended">
            {{-- mph-head: mobile app-bar (mobile-ui.css section 5). page-title stays a direct child of its column. --}}
            @include('management.layouts.partials.mobile-page-head')
            <div class="row w-100 mx-auto align-items-center mph-head mot-head">
                <div class="col-6 mph-title-col mot-head-title">
                    <div class="mph-sub">Export</div>
                    <span class="mot-head-icon hide-mobile"><i class="ft-file-text"></i></span>
                    <h2 class="page-title mb-0">Mode Of Terms</h2>
                    <div class="mot-sub hide-mobile">Payment / trade terms used on export documents</div>
                </div>
                <div class="col-6 text-right mph-actions">
                    <button onclick="openModal(this,'{{ route('modeofterms.create') }}','Add Term Mode')" type="button"
                        class="btn btn-primary position-relative mph-create mot-btn" aria-label="Create New Mode"
                        title="Create New Mode">
                        <i class="ft-plus mph-create-icon"></i><span class="mph-create-text"><i class="ft-plus mr-1"></i> Create New Mode</span>
                    </button>
                </div>
            </div>

            <div class="row mt-3 mt-md-0">
                <div class="col-12">
                    <div class="card mot-card">
                        <div class="card-header">
                            <form id="filterForm" class="form" onsubmit="return false;">
                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                <div class="mot-toolbar">
                                    <h5 class="mot-toolbar-title hide-mobile">Mode Of Terms List</h5>
                                    <div class="mot-filters">
                                        <div class="form-group mb-0 mot-filter-status">
                                            <label for="mtStatus" class="form-label">Status</label>
                                            <select name="status" id="mtStatus" class="form-control">
                                                <option value="">All Status</option>
                                                <option value="active">Active</option>
                                                <option value="inactive">Inactive</option>
                                            </select>
                                        </div>
                                        <div class="form-group mb-0 mot-filter-search">
                                            <label for="search" class="form-label">Search</label>
                                            <div class="mot-search">
                                                <span class="mot-search-ic hide-mobile"><i class="ft-search"></i></span>
                                                <input type="text" class="form-control" id="search"
                                                    placeholder="Name or description" name="search" value="">
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="table m-0">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Name</th>
                                            <th>Description</th>
                                            <th>Status</th>
                                            <th class="text-center">Action</th>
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
            filterationCommon(`{{ route('get.modes') }}`)
        });
    </script>
@endsection

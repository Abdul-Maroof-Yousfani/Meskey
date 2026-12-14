@extends('management.layouts.master')
@section('title')
    Users
@endsection

@section('content')
    @include('management.acl.users-test.partials.styles')

    <div class="content-wrapper">

        <section id="extended" class="ut-list-page">
            {{-- mph-head: mobile app-bar like Arrival (mobile-ui.css section 5). Desktop look: ut-head --}}
            @include('management.layouts.partials.mobile-page-head')
            <div class="row w-100 mx-auto align-items-center mph-head ut-head">
                <div class="col-6 mph-title-col ut-head-title">
                    <div class="mph-sub">ACL</div>
                    <span class="ut-head-icon hide-mobile"><i class="ft-users"></i></span>
                    {{-- page-title must stay a direct child of this column (mobile filter button goes next to it) --}}
                    <h2 class="page-title mb-0">Users</h2>
                    <div class="ut-sub hide-mobile">Manage users, their companies, locations and access</div>
                </div>
                <div class="col-6 text-right mph-actions ut-head-actions">
                    <button onclick="exportUsersToExcel()" type="button" class="btn btn-outline-success ut-btn mph-icon-btn"
                        aria-label="Export Excel" title="Export Excel">
                        <i class="ft-download"></i><span class="mph-create-text"> Export Excel</span>
                    </button>
                    @canAccess('user-create')
                    <button onclick="openModal(this,'{{ route('users-test.create') }}','Create User')" type="button"
                        class="btn btn-primary ut-btn mph-create" aria-label="Create User" title="Create User">
                        <i class="ft-plus mph-create-icon"></i><span class="mph-create-text"><i class="ft-user-plus mr-1"></i> Create User</span>
                    </button>
                    @endcanAccess
                </div>
            </div>

            <div class="row mt-3 mt-md-0">
                <div class="col-12">
                    <div class="card ut-card">
                        <div class="card-header">
                            <form id="filterForm" class="form" onsubmit="return false;">
                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                <div class="ut-toolbar">
                                    <h5 class="ut-toolbar-title hide-mobile">User List</h5>
                                    <div class="ut-filters">
                                        <div class="form-group mb-0 ut-filter-location">
                                            <label for="company_location_id" class="form-label">Location</label>
                                            <select name="company_location_id" id="company_location_id" class="form-control select2">
                                                <option value="">All Locations</option>
                                                @foreach ($locations as $location)
                                                    <option value="{{ $location->id }}">{{ $location->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="form-group mb-0 ut-filter-search">
                                            <label for="search" class="form-label">Search</label>
                                            <div class="ut-search">
                                                <span class="ut-search-ic hide-mobile"><i class="ft-search"></i></span>
                                                <input type="text" class="form-control" id="search"
                                                    placeholder="Name, username, email, COA" name="search" value="">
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
                                            <th>User</th>
                                            <th>Parent</th>
                                            <th class="text-center">PO Approval</th>
                                            <th>Role</th>
                                            <th>Companies</th>
                                            <th>Locations</th>
                                            <th>COA</th>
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
            filterationCommon(`{{ route('get.users.test') }}`);
        });

        function exportUsersToExcel() {
            const formData = $('#filterForm').serialize();
            window.location.href = `{{ route('export-users.test') }}?${formData}`;
        }
    </script>
@endsection

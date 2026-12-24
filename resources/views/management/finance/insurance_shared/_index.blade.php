{{-- List page shell: $title, $createRoute, $createLabel, $listRoute, $columns, $filters (html), $width --}}
@extends('management.layouts.master')
@section('title')
    {{ $title }}
@endsection
@section('content')
    <div class="content-wrapper">
        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-6">
                    <h2 class="page-title"> {{ $title }}</h2>
                </div>
                <div class="col-6 text-right">
                    <button onclick="openModal(this,'{{ route($createRoute) }}','{{ $createLabel }}',false,'{{ $width ?? '' }}' || null)"
                        type="button" class="btn btn-primary position-relative">
                        {{ $createLabel }}
                    </button>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm" class="form">
                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                <div class="row justify-content-end my-1">
                                    @yield('filters')
                                    <div class="col-md-2">
                                        <label for="search" class="form-label">Search</label>
                                        <input type="text" class="form-control" id="search" placeholder="Search here"
                                            name="search" value="{{ request('search', '') }}">
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="table m-0">
                                    <thead>
                                        <tr>
                                            @foreach ($columns as $col)
                                                <th>{{ $col }}</th>
                                            @endforeach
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
            filterationCommon(`{{ route($listRoute) }}`)
        });
    </script>
@endsection

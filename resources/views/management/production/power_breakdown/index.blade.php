@extends('management.layouts.master')
@section('title')
    Power Breakdown
@endsection
@section('content')
    <div class="content-wrapper">
        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <h2 class="page-title">Power Breakdown</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    <button onclick="openModal(this,'{{ route('power-breakdown.create') }}','Add Power Breakdown',false,'90%')"
                        type="button" class="btn btn-primary position-relative">
                        Create Power Breakdown
                    </button>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm" class="form">
                                <div class="row justify-content-end text-right">
                                    <div class="col-md-2">
                                        <label for="search" class="form-label">Search</label>
                                        <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                        <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                        <input type="text" class="form-control" id="search" placeholder="Voucher no"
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
                                            <th>Date</th>
                                            <th>Production Voucher</th>
                                            <th>Produced Qty</th>
                                            <th>Power Supplies</th>
                                            <th>Total Cost</th>
                                            <th>User</th>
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
        $(document).ready(function() {
            filterationCommon(`{{ route('get.power-breakdown') }}`)
        });
    </script>
@endsection

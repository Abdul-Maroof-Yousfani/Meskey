@extends('management.layouts.master')
@section('title')
    Payment Intimation
@endsection
@section('content')
    <div class="content-wrapper">
        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <h2 class="page-title">Payment Intimation</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    @canAccess(\App\Models\Sales\PaymentIntimation::permissionFor('manage', 'export'))
                    <button
                        onclick="openModal(this,'{{ route('export-payment-intimation.create') }}','Create Payment Intimation',false,'60%')"
                        type="button" class="btn btn-primary position-relative">
                        Create Payment Intimation
                    </button>
                    @endcanAccess
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm" class="form" data-filter-sheet>
                                <div class="row ">
                                    <div class="col-md-12 my-1 ">
                                        <div class="row justify-content-end text-right">
                                            <div class="col-md-2">
                                                <label for="search" class="form-label">Search</label>
                                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                                <input type="text" class="form-control" id="search"
                                                    placeholder="Search here" name="search"
                                                    value="{{ request('search', '') }}">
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
                                            <th>Buyer</th>
                                            <th>Form-E</th>
                                            <th>Bank</th>
                                            <th>Payment Deposit</th>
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
            filterationCommon(`{{ route('get.export-payment-intimation.list') }}`)
        });
    </script>
@endsection

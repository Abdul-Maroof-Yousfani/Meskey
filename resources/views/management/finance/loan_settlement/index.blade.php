@extends('management.layouts.master')
@section('title')
    Loan Disbursements
@endsection
@section('content')
    <div class="content-wrapper">

        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <h2 class="page-title"> Loan Disbursements</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    <button onclick="openModal(this,'{{ route('loan-disbursement.create') }}','Add Loan Disbursement')"
                        type="button" class="btn btn-primary position-relative ">
                        Create Loan Disbursement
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
                                <table class="table m-0">
                                    <thead>
                                        <tr>
                                            <th>S no.</th>
                                            <th>Request</th>
                                            <th>Bank</th>
                                            <th>Loan Type</th>
                                            <th class="text-right">Loan Amount</th>
                                            <th>Disbursement</th>
                                            <th>Maturity</th>
                                            <th class="text-right">Rate %</th>
                                            <th class="text-right">Days</th>
                                            <th class="text-right">Interest</th>
                                            <th class="text-right">Total Payable</th>
                                            <th class="text-right" title="Principal left to pay">Balance</th>
                                            <th class="text-right" title="Total paid in settlements">Settlement Amount</th>
                                            <th class="text-right" title="Principal left + interest till maturity">Remaining</th>
                                            <th>Status</th>
                                            <th>RV Status</th>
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
            filterationCommon(`{{ route('get.loan-disbursement') }}`)
        });
    </script>
@endsection

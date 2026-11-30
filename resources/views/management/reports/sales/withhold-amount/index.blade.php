@extends('management.layouts.master')
@section('title')
    Withhold Amount Report
@endsection
@section('content')
    <div class="content-wrapper">
        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-md-6">
                    <h2 class="page-title">Withhold Amount Report</h2>
                </div>
                <div class="col-md-6 d-flex align-items-end justify-content-end">
                    <div class="form-group mb-0">
                        <button class="btn btn-secondary" onclick="exportToExcel('exportableTable','WithholdAmountReport')">
                            <i class="fa fa-file-excel-o mr-2"></i> Export to Excel
                        </button>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm" class="form">
                                <div class="row my-1">
                                    <div class="col-md-3">
                                        <div class="form-group mb-0">
                                            <label>Location:</label>
                                            <select name="company_location_id[]" id="company_location_id" multiple
                                                class="form-control selectWithoutAjax">
                                                @foreach ($locations as $location)
                                                    <option value="{{ $location->id }}"
                                                        {{ in_array($location->id, (array) request('company_location_id')) ? 'selected' : '' }}>
                                                        {{ $location->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-0">
                                            <label>Customer:</label>
                                            <select name="customer_id[]" id="customer_id" multiple
                                                class="form-control selectWithoutAjax">
                                                @foreach ($customers as $customer)
                                                    <option value="{{ $customer->id }}"
                                                        {{ in_array($customer->id, (array) request('customer_id')) ? 'selected' : '' }}>
                                                        {{ $customer->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    <div class="col-md-3">
                                        <div class="form-group mb-0">
                                            <label>Sale Order:</label>
                                            <select name="sale_order_id[]" id="sale_order_id" multiple
                                                class="form-control selectWithoutAjax">
                                                @foreach ($saleOrders as $saleOrder)
                                                    <option value="{{ $saleOrder->id }}"
                                                        {{ in_array($saleOrder->id, (array) request('sale_order_id')) ? 'selected' : '' }}>
                                                        {{ $saleOrder->reference_no }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                    </div>
                                    {{-- Date filter is off for now, the controller already supports it
                                    <div class="col-md-3">
                                        <div class="form-group mb-0">
                                            <label>Date:</label>
                                            <input type="text" name="daterange" id="daterange" class="form-control"
                                                placeholder="Select Date Range" value="{{ request('daterange', '') }}" />
                                        </div>
                                    </div>
                                    --}}
                                </div>
                                <div class="mt-2">
                                    <input type="submit" class="btn btn-primary" name="generatebtn" value="Generate">
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="table table-bordered m-0" id="exportableTable">
                                    <thead class="thead-light">
                                        <tr>
                                            <th style="width: 60px;" class="text-center">#</th>
                                            <th>Customer</th>
                                            <th>Sale Order</th>
                                            <th class="text-right" style="width: 240px;">Remaining Withhold Amount</th>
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
            const runFilter = filterationCommon_withbtn(`{{ route('reports.sales.get.withhold-amount') }}`);

            $('#filterForm').on('submit', function (e) {
                e.preventDefault();
                runFilter();
            });
            runFilter();
            $('.selectWithoutAjax').select2();
        });
    </script>
@endsection

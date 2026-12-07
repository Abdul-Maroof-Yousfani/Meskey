@extends('management.layouts.master')
@section('title')
    Production Voucher
@endsection
@section('content')
    <div class="content-wrapper">
        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6">
                    <h2 class="page-title">Production Voucher</h2>
                </div>
                <div class="col-xs-6 col-sm-6 col-md-6 col-lg-6 text-right">
                    @if (\App\Services\Production\ProductionAccessService::canCreateVoucher())
                        <a href="{{ route('production-voucher.create') }}"
                            type="button" class="btn btn-primary position-relative">
                            Create Production Voucher
                        </a>
                    @endif
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm" class="form">
                                <div class="row">
                                    <div class="col-md-12 my-1">
                                        <div class="row justify-content-end text-right">
                                            <div class="col-md-2">
                                                <label for="verify_status" class="form-label">Verification</label>
                                                <select class="form-control" id="verify_status" name="verify_status">
                                                    <option value="">All</option>
                                                    <option value="pending">Verify Pending</option>
                                                    <option value="verified">Verified</option>
                                                </select>
                                            </div>
                                            <div class="col-md-2">
                                                <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                                <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                                <label for="search" class="form-label">Search</label>
                                                <input type="text" class="form-control" id="search"
                                                    placeholder="Search here" name="search" value="">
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
                                            <th>QC No</th>
                                            <th>Date</th>
                                            <th>Job Order</th>
                                            <th>Location</th>
                                            <!-- <th>Mill</th> -->
                                            <th>Commodities</th>
                                            <th>Total Qty (kgs)</th>
                                            <th>Actions</th>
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
            filterationCommon(`{{ route('get.production-voucher') }}`)

            // Opened from a "Production Voucher Created" notification: show that voucher
            var viewParams = new URLSearchParams(window.location.search);
            var viewId = viewParams.get('view_id');
            if (viewId && /^\d+$/.test(viewId)) {
                // Remove view_id from the URL so a reload does not open it again
                viewParams.delete('view_id');
                var cleanQs = viewParams.toString();
                window.history.replaceState(window.history.state, '', window.location.pathname + (cleanQs ? '?' + cleanQs : '') + window.location.hash);

                setTimeout(function () {
                    openModal(null, '{{ url('production/production-voucher') }}/' + viewId, 'View Production Voucher', false, '95%');
                }, 600);
            }
        });
    </script>
@endsection
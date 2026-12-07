@extends('management.layouts.master')
@section('title')
    Exposure Time Alert
@endsection
@section('content')
    <style>
        /* Row colour by the exposure time remaining (set by the timer below) */
        tr.ea-ended > td { background-color: #f8d7da !important; }
        tr.ea-red > td { background-color: #ffe1e4 !important; }
        tr.ea-orange > td { background-color: #fff4e5 !important; }
        tr.ea-green > td { background-color: #e8f8ee !important; }
        tr.ea-ended > td:first-child, tr.ea-red > td:first-child { border-left: 4px solid #ff586b; }
        tr.ea-orange > td:first-child { border-left: 4px solid #ff9149; }
        tr.ea-green > td:first-child { border-left: 4px solid #40c057; }
        .ea-timer { font-family: monospace; font-size: 14px; font-weight: 700; white-space: nowrap; }
        tr.ea-ended .ea-timer, tr.ea-red .ea-timer { color: #c0392b; }
        tr.ea-orange .ea-timer { color: #b45309; }
        tr.ea-green .ea-timer { color: #15803d; }
        .ea-legend span { display: inline-block; margin-right: 12px; font-size: 12px; }
        .ea-legend i { display: inline-block; width: 12px; height: 12px; border-radius: 3px; margin-right: 4px; vertical-align: middle; }
    </style>

    <div class="content-wrapper">
        <section id="extended">
            <div class="row w-100 mx-auto">
                <div class="col-12">
                    <h2 class="page-title">Exposure Time Alert</h2>
                </div>
            </div>
            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <form id="filterForm" class="form">
                                <div class="row align-items-end">
                                    <div class="col-md-8 my-1 ea-legend">
                                        <span><i style="background:#f8d7da;border:1px solid #ff586b"></i>Exposure ended</span>
                                        <span><i style="background:#ffe1e4;border:1px solid #ff586b"></i>1 day or less left</span>
                                        <span><i style="background:#fff4e5;border:1px solid #ff9149"></i>Up to 3 days left</span>
                                        <span><i style="background:#e8f8ee;border:1px solid #40c057"></i>More than 3 days left</span>
                                    </div>
                                    <div class="col-md-2 my-1">
                                        <label for="exposure_filter" class="form-label">Status</label>
                                        <select class="form-control" id="exposure_filter" name="exposure_filter">
                                            <option value="">All</option>
                                            <option value="completed">Completed</option>
                                            <option value="pending">Pending</option>
                                            <option value="success">Successful</option>
                                            <option value="un-success">Un-Successful</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 my-1 text-right">
                                        <input type="hidden" name="page" value="{{ request('page', 1) }}">
                                        <input type="hidden" name="per_page" value="{{ request('per_page', 25) }}">
                                        <label for="search" class="form-label">Search</label>
                                        <input type="text" class="form-control" id="search"
                                            placeholder="Search here" name="search" value="{{ request('search') }}">
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                <table class="table m-0">
                                    <thead>
                                        <tr>
                                            <th>Work Order No</th>
                                            <th>QC No</th>
                                            <th>Commodity</th>
                                            <th>Location</th>
                                            <th>Sub Location</th>
                                            <th>Fumigation Type</th>
                                            <th>Completed At</th>
                                            <th>Exposure Days</th>
                                            <th>Exposure End</th>
                                            <th>Time Remaining</th>
                                            <th>Approval Status</th>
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
            filterationCommon(`{{ route('get.fumigation.exposure-alert') }}`)
        });

        // Live countdown for every row; the list is reloaded by ajax, so rows are looked up on each tick.
        // Remaining seconds come from the server (no client time zone issues), counted down from when the row arrived.
        (function () {
            var DAY = 86400;

            function pad(n) { return (n < 10 ? '0' : '') + n; }

            function format(sec) {
                var s = Math.abs(sec);
                var d = Math.floor(s / DAY), h = Math.floor((s % DAY) / 3600), m = Math.floor((s % 3600) / 60), x = s % 60;
                return (d > 0 ? d + 'd ' : '') + pad(h) + ':' + pad(m) + ':' + pad(x);
            }

            function tick() {
                var now = Date.now();
                $('tr.ea-row').each(function () {
                    var $row = $(this);
                    if (!$row.data('eaStart')) $row.data('eaStart', now);
                    var left = Math.floor(parseInt($row.data('remaining'), 10) - (now - $row.data('eaStart')) / 1000);

                    var cls = left <= 0 ? 'ea-ended' : left <= DAY ? 'ea-red' : left <= 3 * DAY ? 'ea-orange' : 'ea-green';
                    $row.removeClass('ea-ended ea-red ea-orange ea-green').addClass(cls);
                    $row.find('.ea-timer').text(left <= 0 ? 'Ended ' + format(left) + ' ago' : format(left));
                });
            }

            if (window.eaTimer) clearInterval(window.eaTimer);
            window.eaTimer = setInterval(tick, 1000);
            $(document).off('ajaxComplete.ea').on('ajaxComplete.ea', tick);
        })();
    </script>
@endsection

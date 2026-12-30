@extends('management.layouts.master')

@section('title')
    Booking Realization
@endsection

@section('content')
    <div class="content-wrapper forward-booking-page">
        <section id="extended">
            <div class="row w-100 mx-auto align-items-center">
                <div class="col-md-6">
                    <h2 class="page-title mb-0">Booking Realization</h2>
                    <small class="text-muted">Export proceeds (E-Forms) converted against forward bookings or at a spot rate.</small>
                </div>
                <div class="col-md-6 text-md-right mt-2 mt-md-0">
                    <a href="{{ route('forward-booking.index') }}"
                        onclick="loadPageContent('{{ route('forward-booking.index') }}'); return false;"
                        class="btn btn-outline-primary mr-1">
                        <i class="ft-file-text mr-1"></i> Booking Form
                    </a>
                    <button type="button" class="btn btn-outline-success mr-1" title="Export the filtered list to Excel"
                        onclick="fbExportAll(this, '{{ route('forward-booking.realization.list') }}', 'fb-real-table', 'Booking_Realization_' + moment().format('YYYY-MM-DD'))">
                        <i class="ft-download mr-1"></i> Export Excel
                    </button>
                    <button type="button" class="btn btn-success"
                        onclick="openModal(this, '{{ route('forward-booking.realization-modal', ['mode' => 'create']) }}?booking_id=' + (($('#fb-real-booking').val() || 'all') === 'all' ? '' : $('#fb-real-booking').val()), 'Add Booking Realization', false, '90%')">
                        <i class="ft-plus mr-1"></i> Add Realization
                    </button>
                </div>
            </div>

            {{-- Cards are filled by the realization list each time it loads (partials/realization-list). --}}
            <div class="row mt-2">
                @foreach ([
                    ['received', 'Received (used)', 'ft-download', 'primary', true],
                    ['converted', 'Converted', 'ft-refresh-cw', 'success', true],
                    ['other', 'Nostro', 'ft-shuffle', 'warning', true],
                    ['adjustment', 'Adjustment', 'ft-corner-up-right', 'danger', true],
                    ['pkr', 'PKR Value', 'ft-trending-up', 'info', false],
                ] as [$key, $label, $icon, $tone, $inCurrency])
                    <div class="col-sm-6 col-lg-4 col-xl mb-2">
                        <div class="fb-stat fb-stat-{{ $tone }}">
                            <i class="{{ $icon }}"></i>
                            <div>
                                <span>{{ $label }}</span>
                                <strong>
                                    <span class="fb-stat-value" data-stat="{{ $key }}">0.00</span>
                                    @if ($inCurrency)
                                        <small class="fb-stat-currency"></small>
                                    @else
                                        <small>PKR</small>
                                    @endif
                                </strong>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            {{-- The list reloads from the server only on Generate (or Enter). --}}
                            <form id="filterForm" class="form">
                                <input type="hidden" name="page" value="1">
                                <div class="row align-items-end">
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-real-daterange" class="form-label">Date</label>
                                        {{-- Opened from a booking: no date limit, so all its realizations show. --}}
                                        <input type="text" class="form-control" id="fb-real-daterange" name="daterange"
                                            placeholder="Select date range" autocomplete="off"
                                            value="{{ request('daterange', $selectedBooking ? '' : now()->subMonth()->format('m/d/Y') . ' - ' . now()->format('m/d/Y')) }}">
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-real-currency" class="form-label">Currency</label>
                                        <select id="fb-real-currency" name="currency" class="form-control select2">
                                            <option value="all">All Currencies</option>
                                            @foreach ($currencies as $currency)
                                                <option value="{{ $currency }}">{{ $currency }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-real-form-e" class="form-label">E-Form</label>
                                        <input type="text" class="form-control" id="fb-real-form-e" name="form_e" placeholder="Form-E No.">
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-real-booking" class="form-label">Forward Booking</label>
                                        <select id="fb-real-booking" name="booking_id" class="form-control select2">
                                            <option value="all">All Bookings</option>
                                            @if ($hasSelf || $selectedBooking === 'self')
                                                <option value="self" {{ $selectedBooking === 'self' ? 'selected' : '' }}>Spot (without forward booking)</option>
                                            @endif
                                            @foreach ($bookings as $booking)
                                                <option value="{{ $booking->id }}" {{ $selectedBooking === (string) $booking->id ? 'selected' : '' }}>
                                                    {{ $booking->booking_no }}{{ $booking->contract_no ? ' | '.$booking->contract_no : '' }} | {{ $booking->currency }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </div>
                                    @foreach ([
                                        'received' => 'Received',
                                        'converted' => 'Converted',
                                        'nostro' => 'Nostro',
                                        'adjustment' => 'Adjustment',
                                        'rate' => 'Rate',
                                        'pkr' => 'PKR Value',
                                    ] as $field => $label)
                                        <div class="col-6 col-md-3 col-lg-2 mb-1">
                                            @include('management.layouts.partials.amount-filter', ['name' => $field, 'label' => $label, 'id' => 'fb-real-' . $field, 'placeholder' => $field === 'rate' ? 'e.g. 280' : 'e.g. 100000'])
                                        </div>
                                    @endforeach
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-real-close-out" class="form-label">Close Out Voucher</label>
                                        <select id="fb-real-close-out" name="close_out" class="form-control select2">
                                            <option value="all">All</option>
                                            <option value="open">Not closed out</option>
                                            <option value="pending">Voucher pending</option>
                                            <option value="posted">Voucher posted</option>
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-real-search" class="form-label">Search</label>
                                        <input type="text" class="form-control" id="fb-real-search" name="search" placeholder="Customer, PI #, rate detail, remarks">
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <button type="submit" class="btn btn-primary btn-block" title="Apply filters">
                                            <i class="ft-filter mr-1"></i>Generate
                                        </button>
                                    </div>
                                </div>
                            </form>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive" id="filteredData">
                                {{-- Filled via AJAX --}}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@section('scripts')
    @include('management.finance.forward_booking.partials.page-styles')
    @include('management.finance.forward_booking.partials.export-all')

    <script>
        $(document).ready(function () {
            $('#filterForm .select2').select2({ width: '100%' });

            // Date picker (name daterange) comes from filterationCommon_withbtn;
            // it does not reload on change, only when runListFilter() is called.
            const runListFilter = filterationCommon_withbtn(`{{ route('forward-booking.realization.list') }}`);
            window.filterRunners = window.filterRunners || {};
            window.filterRunners.filterForm = runListFilter;

            $('#filterForm').on('submit', function (e) {
                e.preventDefault();
                runListFilter();
            });

            runListFilter(true);
        });
    </script>
@endsection

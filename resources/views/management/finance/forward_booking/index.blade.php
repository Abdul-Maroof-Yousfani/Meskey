@extends('management.layouts.master')

@section('title')
    Forward Booking
@endsection

@section('content')
    <div class="content-wrapper forward-booking-page">
        <section id="extended">
            <div class="row w-100 mx-auto align-items-center">
                <div class="col-md-6">
                    <h2 class="page-title mb-0">Forward Booking</h2>
                    <small class="text-muted">Export forward bookings with the bank, and how much of each is realized.</small>
                </div>
                <div class="col-md-6 text-md-right mt-2 mt-md-0">
                    <a href="{{ route('forward-booking.realization.index') }}"
                        onclick="loadPageContent('{{ route('forward-booking.realization.index') }}'); return false;"
                        class="btn btn-outline-primary mr-1">
                        <i class="ft-check-square mr-1"></i> Booking Realization
                    </a>
                    <button type="button" class="btn btn-outline-success mr-1" title="Export the filtered list to Excel"
                        onclick="fbExportAll(this, '{{ route('forward-booking.list') }}', 'fb-booking-table', 'Forward_Booking_' + moment().format('YYYY-MM-DD'))">
                        <i class="ft-download mr-1"></i> Export Excel
                    </button>
                    <button type="button" class="btn btn-primary"
                        onclick="openModal(this, '{{ route('forward-booking.booking-modal', ['mode' => 'create']) }}', 'Create Booking Form', false, '75%')">
                        <i class="ft-plus mr-1"></i> Create Booking
                    </button>
                </div>
            </div>

            {{-- Cards are filled by the booking list each time it loads (partials/booking-list). --}}
            <div class="row mt-2">
                @foreach ([
                    ['amount', 'Total booked', 'ft-file-text', 'primary'],
                    ['pending', 'Realized (voucher pending)', 'ft-clock', 'warning'],
                    ['rv', 'Received', 'ft-check-circle', 'success'],
                    ['difference', 'Balance (open bookings)', 'ft-alert-circle', 'danger'],
                ] as [$key, $label, $icon, $tone])
                    <div class="col-sm-6 col-xl-3 mb-2">
                        <div class="fb-stat fb-stat-{{ $tone }}">
                            <i class="{{ $icon }}"></i>
                            <div>
                                <span>{{ $label }}</span>
                                <strong><span class="fb-stat-value" data-stat="{{ $key }}">0.00</span> <small class="fb-stat-currency"></small></strong>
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
                                    {{-- Same order as the table columns; search and Generate last --}}
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-booking-no" class="form-label">Booking No.</label>
                                        <input type="text" class="form-control" id="fb-booking-no" name="booking_no" placeholder="Booking No.">
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-bank" class="form-label">Bank</label>
                                        <select id="fb-bank" name="bank_id" class="form-control select2">
                                            <option value="all">All Banks</option>
                                            @foreach ($banks as $bank)
                                                <option value="{{ $bank->id }}">{{ $bank->bank_name }}{{ $bank->branch ? ', ' . $bank->branch : '' }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-daterange" class="form-label">Booking Date</label>
                                        <input type="text" class="form-control" id="fb-daterange" name="daterange"
                                            placeholder="Select date range" autocomplete="off"
                                            value="{{ request('daterange', now()->subMonth()->format('m/d/Y') . ' - ' . now()->format('m/d/Y')) }}">
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-created-range" class="form-label">Created Date</label>
                                        <input type="text" class="form-control" id="fb-created-range" name="created_range"
                                            placeholder="All dates" autocomplete="off" title="Day the booking was entered in the system"
                                            value="{{ request('created_range') }}">
                                    </div>
                                    @foreach ([
                                        'amount' => 'Amount',
                                        'realized' => 'Realized',
                                        'received' => 'Received',
                                        'balance' => 'Balance',
                                    ] as $field => $label)
                                        <div class="col-6 col-md-3 col-lg-2 mb-1">
                                            @include('management.layouts.partials.amount-filter', ['name' => $field, 'label' => $label, 'id' => 'fb-' . $field, 'placeholder' => 'e.g. 100000'])
                                        </div>
                                    @endforeach
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-option-range" class="form-label">Option / Expiry</label>
                                        <input type="text" class="form-control" id="fb-option-range" name="daterange2"
                                            placeholder="Select date range" autocomplete="off" title="Bookings whose option to expiry period falls in this range">
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        @include('management.layouts.partials.amount-filter', ['name' => 'rate', 'label' => 'PKR Conversion Rate', 'id' => 'fb-rate', 'placeholder' => 'e.g. 280'])
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-status" class="form-label">Status</label>
                                        <select id="fb-status" name="status[]" class="form-control select2" multiple
                                            data-placeholder="All Status">
                                            @foreach ($statuses as $value => $label)
                                                <option value="{{ $value }}" @selected(in_array($value, (array) request('status', []), true))>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-3 col-lg-2 mb-1">
                                        <label for="fb-search" class="form-label">Search</label>
                                        <input type="text" class="form-control" id="fb-search" name="search" placeholder="Booking no., contract no. or bank">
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
            $('#filterForm .select2').each(function () {
                $(this).select2({ width: '100%', placeholder: $(this).data('placeholder') || undefined, closeOnSelect: !this.multiple });
            });

            // Date pickers (name daterange / daterange2) come from filterationCommon_withbtn;
            // it does not reload on change, only when runListFilter() is called.
            const runListFilter = filterationCommon_withbtn(`{{ route('forward-booking.list') }}`);
            window.filterRunners = window.filterRunners || {};
            window.filterRunners.filterForm = runListFilter;

            // Created Date: its own picker; the list reloads on Generate, empty means all dates.
            $('#fb-created-range').daterangepicker({
                opens: 'left',
                autoUpdateInput: false,
                locale: { cancelLabel: 'Clear' }
            }, function (start, end) {
                $('#fb-created-range').val(start.format('MM/DD/YYYY') + ' - ' + end.format('MM/DD/YYYY'));
            }).on('cancel.daterangepicker', function () {
                $(this).val('');
            });

            $('#filterForm').on('submit', function (e) {
                e.preventDefault();
                runListFilter();
            });

            runListFilter(true);
        });
    </script>
@endsection

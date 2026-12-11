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
                    <button type="button" class="btn btn-primary"
                        onclick="openModal(this, '{{ route('forward-booking.booking-modal', ['mode' => 'create']) }}', 'Create Booking Form', false, '75%')">
                        <i class="ft-plus mr-1"></i> Create Booking
                    </button>
                </div>
            </div>

            @php
                $summaryCurrency = $bookings->pluck('currency')->unique()->count() === 1 ? $bookings->first()->currency : '';
            @endphp

            {{-- Cards show the bookings left by the applied filters (recalculated by JS on Apply). --}}
            <div class="row mt-2">
                @foreach ([
                    ['amount', 'Total booked', $bookings->sum(fn ($b) => (float) $b->amount), 'ft-file-text', 'primary'],
                    ['pending', 'Realization (RV pending)', $bookings->sum(fn ($b) => $b->realization_pending), 'ft-clock', 'warning'],
                    ['rv', 'Receipt voucher', $bookings->sum(fn ($b) => $b->rv_total), 'ft-check-circle', 'success'],
                    ['difference', 'Difference (open bookings)', $bookings->reject->is_closed_out->sum(fn ($b) => $b->remaining), 'ft-alert-circle', 'danger'],
                ] as [$key, $label, $value, $icon, $tone])
                    <div class="col-sm-6 col-xl-3 mb-2">
                        <div class="fb-stat fb-stat-{{ $tone }}">
                            <i class="{{ $icon }}"></i>
                            <div>
                                <span>{{ $label }}</span>
                                <strong><span class="fb-stat-value" data-stat="{{ $key }}">{{ number_format($value, 2) }}</span> <small class="fb-stat-currency">{{ $summaryCurrency }}</small></strong>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>

            <div class="row">
                <div class="col-12">
                    <div class="card">
                        <div class="card-header">
                            <div class="row justify-content-end align-items-end">
                                <div class="col-6 col-md-3 col-lg-2 mb-1">
                                    <label for="fb-booking-from" class="form-label">Date From</label>
                                    <input id="fb-booking-from" type="date" class="form-control">
                                </div>
                                <div class="col-6 col-md-3 col-lg-2 mb-1">
                                    <label for="fb-booking-to" class="form-label">Date To</label>
                                    <input id="fb-booking-to" type="date" class="form-control">
                                </div>
                                <div class="col-md-4 col-lg-3 mb-1">
                                    <label for="fb-booking-search" class="form-label">Search</label>
                                    <input id="fb-booking-search" type="search" class="form-control" placeholder="Booking no., contract no. or bank">
                                </div>
                                <div class="col-md-3 col-lg-2 mb-1">
                                    <label for="fb-booking-status" class="form-label">Status</label>
                                    <select id="fb-booking-status" class="form-control">
                                        <option value="">All statuses</option>
                                        <option>Open</option>
                                        <option>Partially realized</option>
                                        <option>Fully realized</option>
                                        <option>Closed out</option>
                                    </select>
                                </div>
                                <div class="col-auto mb-1">
                                    <button type="button" id="fb-booking-apply" class="btn btn-primary"><i class="ft-filter mr-1"></i>Apply Filter</button>
                                </div>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive">
                                <table class="table table-hover m-0" id="fb-booking-table">
                                    <thead>
                                        <tr>
                                            <th>Booking No.</th>
                                            <th>Bank</th>
                                            <th>Date</th>
                                            <th class="text-right">Amount</th>
                                            <th class="text-right" title="Realized, receipt voucher not yet made">Realization</th>
                                            <th class="text-right" title="Realized and receipt voucher made">Receipt Voucher</th>
                                            <th class="text-right" title="Booking amount - (Realization + Receipt Voucher)">Difference</th>
                                            <th>Option / Expiry</th>
                                            <th class="text-right">PKR Conversion Rate</th>
                                            <th>Status</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($bookings as $booking)
                                            <tr class="fb-booking-row" data-status="{{ $booking->status_label }}" data-date="{{ $booking->booking_date->format('Y-m-d') }}"
                                                data-currency="{{ $booking->currency }}" data-amount="{{ (float) $booking->amount }}"
                                                data-pending="{{ $booking->realization_pending }}" data-rv="{{ $booking->rv_total }}"
                                                data-difference="{{ $booking->is_closed_out ? 0 : $booking->remaining }}"
                                                data-search="{{ strtolower($booking->booking_no.' '.$booking->contract_no.' '.$booking->bank_label) }}">
                                                <td class="text-nowrap">
                                                    <strong>{{ $booking->booking_no }}</strong>
                                                    @if ($booking->contract_no)
                                                        <br><small class="text-muted">{{ $booking->contract_no }}</small>
                                                    @endif
                                                </td>
                                                <td>{{ $booking->bank_label }}</td>
                                                <td class="text-nowrap">{{ \Carbon\Carbon::parse($booking->booking_date)->format('d-M-Y') }}</td>
                                                <td class="text-right text-nowrap">{{ number_format($booking->amount, 2) }} <small class="text-muted">{{ $booking->currency }}</small></td>
                                                <td class="text-right">{{ number_format($booking->realization_pending, 2) }}</td>
                                                <td class="text-right">{{ number_format($booking->rv_total, 2) }}</td>
                                                <td class="text-right font-weight-bold {{ $booking->is_closed_out ? 'text-muted' : ($booking->remaining > 0 ? 'text-danger' : 'text-success') }}">
                                                    {{ number_format($booking->remaining, 2) }}
                                                    @if ($booking->is_closed_out)
                                                        <br><small class="font-weight-normal" title="Closed out on {{ $booking->close_out_date->format('d-M-Y') }}">
                                                            @ {{ number_format($booking->close_out_spot_rate, 2) }}
                                                            <span class="{{ $booking->close_out_profit_loss >= 0 ? 'text-success' : 'text-danger' }}">
                                                                {{ $booking->close_out_profit_loss >= 0 ? 'Gain' : 'Loss' }} PKR {{ number_format(abs($booking->close_out_profit_loss), 2) }}
                                                            </span>
                                                        </small>
                                                    @endif
                                                </td>
                                                <td class="text-nowrap">
                                                    {{ \Carbon\Carbon::parse($booking->option_date)->format('d-M-Y') }}
                                                    <br><small class="text-muted">to {{ \Carbon\Carbon::parse($booking->expiry_date)->format('d-M-Y') }}</small>
                                                </td>
                                                <td class="text-right">{{ number_format($booking->rate, 2) }}</td>
                                                <td><span class="badge {{ $booking->status_class }}">{{ $booking->status_label }}</span></td>
                                                <td class="text-center text-nowrap">
                                                    @unless ($booking->is_closed_out)
                                                        <button type="button" class="btn btn-sm btn-warning" title="Edit booking"
                                                            onclick="openModal(this, '{{ route('forward-booking.booking-modal', ['mode' => 'edit', 'id' => $booking->id]) }}', 'Edit Booking Form', false, '75%')"><i class="ft-edit"></i></button>
                                                    @endunless
                                                    <button type="button" class="btn btn-sm btn-primary" title="View booking &amp; print letter"
                                                        onclick="openModal(this, '{{ route('forward-booking.show', $booking->id) }}', 'View Booking {{ $booking->booking_no }}', true, '75%')"><i class="ft-eye"></i></button>
                                                    <a class="btn btn-sm btn-info" title="View realizations"
                                                        href="{{ route('forward-booking.realization.index', ['booking_id' => $booking->id]) }}"
                                                        onclick="loadPageContent('{{ route('forward-booking.realization.index', ['booking_id' => $booking->id]) }}'); return false;"><i class="ft-check-square"></i></a>
                                                    @if ($booking->can_close_out)
                                                        <button type="button" class="btn btn-sm btn-danger" title="Close out remaining {{ number_format($booking->remaining, 2) }} {{ $booking->currency }}"
                                                            onclick="openModal(this, '{{ route('forward-booking.close-out-modal', ['id' => $booking->id]) }}', 'Close Out {{ $booking->booking_no }}', false, '70%')"><i class="ft-x-octagon mr-1"></i>Close Out</button>
                                                    @endif
                                                    @if ($booking->is_closed_out)
                                                        <a class="btn btn-sm btn-secondary" target="_blank" title="Print close out letter"
                                                            href="{{ route('forward-booking.close-out-letter', ['id' => $booking->id]) }}"><i class="ft-printer"></i></a>
                                                    @endif
                                                    @if ($booking->realization_count == 0)
                                                        <button type="button" class="btn btn-sm btn-outline-danger" title="Delete booking"
                                                            onclick="fbDelete('{{ route('forward-booking.destroy', $booking->id) }}')"><i class="ft-trash-2"></i></button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="11" class="text-center text-muted py-4">No forward booking yet.</td>
                                            </tr>
                                        @endforelse
                                        <tr class="fb-no-match" style="display: none;">
                                            <td colspan="11" class="text-center text-muted py-4">No booking matches the filters.</td>
                                        </tr>
                                    </tbody>
                                </table>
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

    <script>
        (function () {
            function filterBookings() {
                var term = $.trim($('#fb-booking-search').val()).toLowerCase();
                var status = $('#fb-booking-status').val();
                var from = $('#fb-booking-from').val();
                var to = $('#fb-booking-to').val();
                var visible = 0;
                var totals = { amount: 0, pending: 0, rv: 0, difference: 0 };
                var currencies = {};

                // Booking date range; Y-m-d strings compare correctly as text.
                $('#fb-booking-table .fb-booking-row').each(function () {
                    var date = String($(this).data('date'));
                    var show = (!term || String($(this).data('search')).indexOf(term) !== -1)
                        && (!status || $(this).data('status') === status)
                        && (!from || date >= from)
                        && (!to || date <= to);
                    $(this).toggle(show);

                    if (show) {
                        visible++;
                        currencies[$(this).data('currency')] = true;
                        Object.keys(totals).forEach(function (key) {
                            totals[key] += parseFloat($(this).data(key)) || 0;
                        }, this);
                    }
                });

                $('#fb-booking-table .fb-no-match').toggle(visible === 0 && $('#fb-booking-table .fb-booking-row').length > 0);

                // Cards follow the filtered bookings; currency shown only when they all share one.
                Object.keys(totals).forEach(function (key) {
                    $('.fb-stat-value[data-stat="' + key + '"]').text(totals[key].toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                });
                var currencyList = Object.keys(currencies);
                $('.fb-stat-currency').text(currencyList.length === 1 ? currencyList[0] : '');
            }

            // Filters apply only on the button (or Enter in search).
            $('#fb-booking-apply').on('click', filterBookings);
            $('#fb-booking-search').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    filterBookings();
                }
            });

            // "To" cannot be before "From".
            $('#fb-booking-from, #fb-booking-to').on('change', function () {
                $('#fb-booking-to').attr('min', $('#fb-booking-from').val() || null);
                $('#fb-booking-from').attr('max', $('#fb-booking-to').val() || null);
            });
        })();
    </script>
@endsection

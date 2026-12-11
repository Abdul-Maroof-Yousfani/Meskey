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
                    <small class="text-muted">Export proceeds (E-Forms) converted against forward bookings or at a self rate.</small>
                </div>
                <div class="col-md-6 text-md-right mt-2 mt-md-0">
                    <a href="{{ route('forward-booking.index') }}"
                        onclick="loadPageContent('{{ route('forward-booking.index') }}'); return false;"
                        class="btn btn-outline-primary mr-1">
                        <i class="ft-file-text mr-1"></i> Booking Form
                    </a>
                    <button type="button" class="btn btn-success"
                        onclick="openModal(this, '{{ route('forward-booking.realization-modal', ['mode' => 'create']) }}?booking_id=' + ($('#fb-real-booking').val() || ''), 'Add Booking Realization', false, '90%')">
                        <i class="ft-plus mr-1"></i> Add Realization
                    </button>
                </div>
            </div>

            @php
                $summaryCurrency = $realizations->pluck('currency')->filter()->unique()->count() === 1 ? $realizations->pluck('currency')->filter()->first() : '';
            @endphp

            {{-- Cards show the realizations left by the applied filters (recalculated by JS on Apply). --}}
            <div class="row mt-2">
                @foreach ([
                    ['received', 'Received (used)', $realizations->sum('received_total'), 'ft-download', 'primary', true],
                    ['converted', 'Converted', $realizations->sum('converted_total'), 'ft-refresh-cw', 'success', true],
                    ['other', 'Nostro', $realizations->sum('nostro_total'), 'ft-shuffle', 'warning', true],
                    ['pkr', 'PKR Value', $realizations->sum('pkr_total'), 'ft-trending-up', 'info', false],
                ] as [$key, $label, $value, $icon, $tone, $inCurrency])
                    <div class="col-sm-6 col-xl-3 mb-2">
                        <div class="fb-stat fb-stat-{{ $tone }}">
                            <i class="{{ $icon }}"></i>
                            <div>
                                <span>{{ $label }}</span>
                                <strong>
                                    <span class="fb-stat-value" data-stat="{{ $key }}">{{ number_format($value, 2) }}</span>
                                    @if ($inCurrency)
                                        <small class="fb-stat-currency">{{ $summaryCurrency }}</small>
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
                            <div class="row justify-content-end align-items-end">
                                <div class="col-6 col-md-3 col-lg-2 mb-1">
                                    <label for="fb-real-from" class="form-label">Date From</label>
                                    <input id="fb-real-from" type="date" class="form-control">
                                </div>
                                <div class="col-6 col-md-3 col-lg-2 mb-1">
                                    <label for="fb-real-to" class="form-label">Date To</label>
                                    <input id="fb-real-to" type="date" class="form-control">
                                </div>
                                <div class="col-md-6 col-lg-3 mb-1">
                                    <label for="fb-real-booking" class="form-label">Forward Booking</label>
                                    <select id="fb-real-booking" class="form-control">
                                        <option value="">All bookings</option>
                                        @if ($hasSelf || $selectedBooking === 'self')
                                            <option value="self" {{ $selectedBooking === 'self' ? 'selected' : '' }}>Self (without forward booking)</option>
                                        @endif
                                        @foreach ($bookings as $booking)
                                            <option value="{{ $booking->id }}" {{ $selectedBooking === (string) $booking->id ? 'selected' : '' }}>
                                                {{ $booking->booking_no }}{{ $booking->contract_no ? ' | '.$booking->contract_no : '' }} | {{ $booking->currency }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-6 col-lg-3 mb-1">
                                    <label for="fb-real-search" class="form-label">Search</label>
                                    <input id="fb-real-search" type="search" class="form-control" placeholder="Form-E, customer, PI #, rate detail, remarks">
                                </div>
                                <div class="col-md-4 col-lg-2 mb-1">
                                    <label for="fb-real-rv" class="form-label">Receipt Voucher</label>
                                    <select id="fb-real-rv" class="form-control">
                                        <option value="">All</option>
                                        <option value="pending">RV pending</option>
                                        <option value="done">RV made</option>
                                    </select>
                                </div>
                                <div class="col-auto mb-1">
                                    <button type="button" id="fb-real-apply" class="btn btn-primary"><i class="ft-filter mr-1"></i>Apply Filter</button>
                                </div>
                            </div>
                        </div>
                        <div class="card-content">
                            <div class="card-body table-responsive">
                                <table class="table table-hover m-0" id="fb-real-table">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>E-Form / Advance Payment Detail</th>
                                            <th>Forward Booking</th>
                                            <th class="text-right">Received</th>
                                            <th class="text-right">Converted</th>
                                            <th class="text-right" title="Nostro (adjustment is shown below it, not deducted)">Nostro</th>
                                            <th class="text-right" title="Average of the exchange rate lines">Rate</th>
                                            <th class="text-right">PKR Value</th>
                                            <th>Receipt Voucher</th>
                                            <th class="text-center">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($realizations as $realization)
                                            @php
                                                $currency = $realization->currency ?: $realization->eforms->first()?->currency;
                                                $bookingKeys = $realization->lines->map(fn ($line) => $line->forward_booking_id ?: 'self')->unique();
                                                $search = strtolower(implode(' ', [
                                                    $realization->eforms->pluck('reference')->implode(' '),
                                                    $realization->eforms->pluck('sub_reference')->implode(' '),
                                                    $realization->eforms->pluck('remarks')->implode(' '),
                                                    $realization->lines->pluck('rate_detail')->implode(' '),
                                                    $realization->lines->map(fn ($line) => $line->booking ? $line->booking->booking_no.' '.$line->booking->contract_no.' '.$line->booking->bank_label : 'self')->implode(' '),
                                                    $realization->remarks,
                                                    $realization->rv_label,
                                                    $currency,
                                                ]));
                                            @endphp
                                            <tr class="fb-real-row"
                                                data-date="{{ $realization->realization_date->format('Y-m-d') }}"
                                                data-bookings="|{{ $bookingKeys->implode('|') }}|"
                                                data-rv="{{ $realization->rv_label ? 'done' : 'pending' }}"
                                                data-currency="{{ $currency }}"
                                                data-received="{{ $realization->received_total }}"
                                                data-converted="{{ $realization->converted_total }}"
                                                data-other="{{ $realization->nostro_total }}"
                                                data-pkr="{{ $realization->pkr_total }}"
                                                data-search="{{ $search }}">
                                                <td class="text-nowrap">
                                                    <strong>{{ $realization->realization_date->format('d-M-Y') }}</strong>
                                                    <br><small class="text-muted">{{ $currency }}</small>
                                                </td>
                                                <td>
                                                    @foreach ($realization->eforms as $eform)
                                                        <div class="{{ $loop->last ? '' : 'mb-1' }}">
                                                            {{ $eform->reference }}
                                                            <small class="text-muted">({{ number_format($eform->amount, 2) }})</small>
                                                            <br><small class="text-muted">{{ $eform->sub_reference }}</small>
                                                        </div>
                                                    @endforeach
                                                    @if ($realization->remarks)
                                                        <small class="d-block text-info mt-1" title="{{ $realization->remarks }}"><i class="ft-message-square mr-1"></i>{{ \Illuminate\Support\Str::limit($realization->remarks, 60) }}</small>
                                                    @endif
                                                </td>
                                                <td>
                                                    @foreach ($realization->lines as $line)
                                                        <div class="text-nowrap {{ $loop->last ? '' : 'mb-1' }}">
                                                            @if ($line->booking)
                                                                {{ $line->booking->booking_no }}
                                                            @else
                                                                <span class="badge badge-info">Self</span>
                                                            @endif
                                                            <small class="text-muted">{{ number_format($line->amount, 2) }} @ {{ number_format((float) $line->rate, round((float) $line->rate, 2) == (float) $line->rate ? 2 : 4) }}</small>
                                                        </div>
                                                    @endforeach
                                                </td>
                                                <td class="text-right text-nowrap">{{ number_format($realization->received_total, 2) }}</td>
                                                <td class="text-right text-nowrap">{{ number_format($realization->converted_total, 2) }}</td>
                                                <td class="text-right text-nowrap">
                                                    {{ number_format($realization->nostro_total, 2) }}
                                                    @if ($realization->adjustment_total > 0)
                                                        <br><small class="text-muted" title="Adjustment request in the letter, not deducted">Adj. {{ number_format($realization->adjustment_total, 2) }}</small>
                                                    @endif
                                                </td>
                                                <td class="text-right">{{ $realization->average_rate !== null ? number_format($realization->average_rate, round($realization->average_rate, 2) == $realization->average_rate ? 2 : 4) : '-' }}</td>
                                                <td class="text-right text-nowrap font-weight-bold">{{ number_format($realization->pkr_total, 2) }}</td>
                                                <td>
                                                    @if ($realization->rv_label)
                                                        <span class="badge badge-success">{{ $realization->rv_label }}</span>
                                                    @else
                                                        <span class="badge badge-light border">RV pending</span>
                                                    @endif
                                                </td>
                                                <td class="text-center text-nowrap">
                                                    <button type="button" class="btn btn-sm btn-primary" title="View realization &amp; print letter"
                                                        onclick="openModal(this, '{{ route('forward-booking.realization.show', $realization->id) }}', 'View Realization {{ $realization->realization_date->format('d-M-Y') }}', true, '80%')"><i class="ft-eye"></i></button>
                                                    @if ($realization->is_editable)
                                                        <button type="button" class="btn btn-sm btn-warning" title="Edit realization"
                                                            onclick="openModal(this, '{{ route('forward-booking.realization-modal', ['mode' => 'edit', 'id' => $realization->id]) }}', 'Edit Booking Realization', false, '90%')"><i class="ft-edit"></i></button>
                                                    @endif
                                                    <a class="btn btn-sm btn-info" title="Print realization letter" target="_blank"
                                                        href="{{ route('forward-booking.realization-letter', ['id' => $realization->id]) }}"><i class="ft-printer"></i></a>
                                                    @if ($realization->is_editable)
                                                        <button type="button" class="btn btn-sm btn-outline-danger" title="Delete realization"
                                                            onclick="fbDelete('{{ route('forward-booking.realization.destroy', $realization->id) }}')"><i class="ft-trash-2"></i></button>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td colspan="10" class="text-center text-muted py-4">No realization yet. Use <strong>Add Realization</strong>.</td>
                                            </tr>
                                        @endforelse
                                        <tr class="fb-no-match" style="display: none;">
                                            <td colspan="10" class="text-center text-muted py-4">No realization matches the filters.</td>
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
            var keys = ['received', 'converted', 'other', 'pkr'];

            function filterRealizations() {
                var term = $.trim($('#fb-real-search').val()).toLowerCase();
                var booking = $('#fb-real-booking').val();
                var rv = $('#fb-real-rv').val();
                var from = $('#fb-real-from').val();
                var to = $('#fb-real-to').val();
                var visible = 0;
                var totals = { received: 0, converted: 0, other: 0, pkr: 0 };
                var currencies = {};

                // Y-m-d strings compare correctly as text.
                $('#fb-real-table .fb-real-row').each(function () {
                    var date = String($(this).data('date'));
                    var show = (!term || String($(this).data('search')).indexOf(term) !== -1)
                        && (!booking || String($(this).data('bookings')).indexOf('|' + booking + '|') !== -1)
                        && (!rv || $(this).data('rv') === rv)
                        && (!from || date >= from)
                        && (!to || date <= to);
                    $(this).toggle(show);

                    if (show) {
                        visible++;
                        if ($(this).data('currency')) currencies[$(this).data('currency')] = true;
                        keys.forEach(function (key) {
                            totals[key] += parseFloat($(this).data(key)) || 0;
                        }, this);
                    }
                });

                $('#fb-real-table .fb-no-match').toggle(visible === 0 && $('#fb-real-table .fb-real-row').length > 0);

                // Cards follow the filtered rows; currency shown only when they all share one.
                keys.forEach(function (key) {
                    $('.fb-stat-value[data-stat="' + key + '"]').text(totals[key].toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
                });
                var currencyList = Object.keys(currencies);
                $('.fb-stat-currency').text(currencyList.length === 1 ? currencyList[0] : '');
            }

            // Filters apply only on the button (or Enter in search).
            $('#fb-real-apply').on('click', filterRealizations);
            $('#fb-real-search').on('keydown', function (e) {
                if (e.key === 'Enter') {
                    e.preventDefault();
                    filterRealizations();
                }
            });

            // "To" cannot be before "From".
            $('#fb-real-from, #fb-real-to').on('change', function () {
                $('#fb-real-to').attr('min', $('#fb-real-from').val() || null);
                $('#fb-real-from').attr('max', $('#fb-real-to').val() || null);
            });

            if ($.fn.select2) {
                $('#fb-real-booking').select2({ width: '100%' });
            }

            // Opened from a booking (?booking_id=): show only its realizations.
            if ($('#fb-real-booking').val()) {
                filterRealizations();
            }
        })();
    </script>
@endsection

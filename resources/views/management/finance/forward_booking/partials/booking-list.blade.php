{{-- Booking list loaded by AJAX (ForwardBookingController@getList). --}}
@php
    $canDelete = \App\Http\Controllers\Finance\ForwardBookingController::canDelete();
    $currencies = $all->pluck('currency')->unique();
    $summary = [
        'amount' => $all->sum(fn ($b) => (float) $b->amount),
        'pending' => $all->sum(fn ($b) => $b->realization_pending),
        'rv' => $all->sum(fn ($b) => $b->rv_total),
        'difference' => $all->reject->is_closed_out->sum(fn ($b) => $b->remaining),
    ];
@endphp
<table class="table table-hover m-0" id="fb-booking-table">
    <thead>
        <tr>
            <th class="text-center">S No.</th>
            <th>Booking No.</th>
            <th>Bank</th>
            <th>Booking Date</th>
            <th>Created Date</th>
            <th>Currency</th>
            <th class="text-right">Amount</th>
            <th class="text-right" title="Realized, close out voucher not posted yet">Realized</th>
            <th class="text-right" title="Realized, and the close out voucher is posted">Received</th>
            <th class="text-right" title="Booking amount - (Realized + Received)">Balance</th>
            <th>Option / Expiry</th>
            <th class="text-right">PKR Conversion Rate</th>
            <th>Status</th>
            <th class="text-center no-export">Actions</th>
        </tr>
    </thead>
    <tbody>
        @forelse ($bookings as $booking)
            <tr>
                <td class="text-center text-muted">{{ $bookings->firstItem() + $loop->index }}</td>
                <td class="text-nowrap">
                    <strong>{{ $booking->booking_no }}</strong>
                    @if ($booking->contract_no)
                        <br><small class="text-muted">{{ $booking->contract_no }}</small>
                    @endif
                </td>
                <td>{{ $booking->bank_label }}</td>
                <td class="text-nowrap">{{ \Carbon\Carbon::parse($booking->booking_date)->format('d-M-Y') }}</td>
                <td class="text-nowrap">
                    {{ $booking->created_at?->format('d-M-Y') }}
                    <br><small class="text-muted">{{ $booking->created_at?->format('h:i A') }}</small>
                </td>
                <td>{{ $booking->currency }}</td>
                <td class="text-right text-nowrap">{{ number_format($booking->amount, 2) }}</td>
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
                <td class="text-nowrap">
                    <span class="badge {{ $booking->status_class }}">{{ $booking->status_label }}</span>
                    @if ($booking->is_closed_out)
                        <br><small class="text-muted">on {{ $booking->close_out_date->format('d-M-Y') }}</small>
                        <br>
                        @if ($booking->closeOutPaymentVoucher)
                            <small class="text-success" title="Close out voucher posted on {{ $booking->closeOutPaymentVoucher->pv_date?->format('d-M-Y') }}"><i class="ft-check"></i> {{ $booking->closeOutPaymentVoucher->unique_no }}</small>
                        @else
                            <small class="text-warning" title="The close out voucher is not posted yet">Voucher pending</small>
                        @endif
                    @endif
                </td>
                <td class="text-center text-nowrap no-export">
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
                    {{-- Delete button hidden for now: change false to $canDelete to show it again (master user only). --}}
                    @if (false && $canDelete)
                        <button type="button" class="btn btn-sm btn-danger" title="Delete booking {{ $booking->booking_no }}"
                            onclick="fbDeleteBooking('{{ route('forward-booking.delete-info', $booking->id) }}', '{{ route('forward-booking.destroy', $booking->id) }}')"><i class="ft-trash-2"></i></button>
                    @endif
                    @if ($booking->is_closed_out)
                        <button type="button" class="btn btn-sm btn-success" title="Close out voucher"
                            onclick="openModal(this, '{{ route('forward-booking.close-out-voucher', $booking->id) }}', 'Close Out Voucher {{ $booking->booking_no }}', false, '80%')"><i class="ft-file-text mr-1"></i>Voucher</button>
                    @endif
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="14" class="text-center text-muted py-4">No booking matches the filters.</td>
            </tr>
        @endforelse
    </tbody>
</table>

<div class="row d-flex mt-1" id="paginationLinks">
    <div class="col-md-12 text-right">
        {{ $bookings->links() }}
    </div>
</div>

<script>
    // Summary cards show the bookings of this list; currency only when they all share one.
    (function () {
        var summary = @json($summary);
        Object.keys(summary).forEach(function (key) {
            $('.fb-stat-value[data-stat="' + key + '"]').text(Number(summary[key]).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }));
        });
        $('.fb-stat-currency').text(@json($currencies->count() === 1 ? $currencies->first() : ''));
    })();
</script>

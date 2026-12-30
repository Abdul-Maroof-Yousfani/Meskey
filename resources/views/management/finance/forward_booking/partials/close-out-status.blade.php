{{-- Close out voucher of each forward booking in a realization: open, voucher pending or the posted voucher.
     Needs $realization with lines.booking.closeOutPaymentVoucher loaded. --}}
@php $bookings = $realization->bookings; @endphp
@forelse ($bookings as $booking)
    @php $pv = $booking->closeOutPaymentVoucher; @endphp
    <div class="text-nowrap {{ $loop->last ? '' : 'mb-1' }}">
        @if ($bookings->count() > 1)
            <small class="text-muted d-block">{{ $booking->booking_no }}</small>
        @endif
        @switch($booking->close_out_state)
            @case('posted')
                <span class="badge badge-success" title="Close out voucher of {{ $booking->booking_no }}, posted on {{ $pv->pv_date?->format('d-M-Y') }}">
                    <i class="ft-check mr-25"></i>{{ $pv->unique_no }}
                </span>
                @break
            @case('pending')
                <span class="badge badge-warning" title="{{ $booking->booking_no }} is closed out; its voucher is not posted yet">Voucher pending</span>
                @break
            @default
                <span class="badge badge-light border" title="{{ $booking->booking_no }} is not closed out yet">Not closed out</span>
        @endswitch
    </div>
@empty
    <span class="text-muted" title="Spot rate only: no forward booking to close out">-</span>
@endforelse

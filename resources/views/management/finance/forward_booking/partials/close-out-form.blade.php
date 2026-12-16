@php
    $currency = $booking->currency ?: 'USD';
    $isExpired = \Carbon\Carbon::parse($booking->expiry_date)->endOfDay()->isPast();
@endphp

@include('management.finance.forward_booking.partials.drawer-styles')

<form class="forward-booking-drawer-form" id="ajaxSubmit" autocomplete="off" method="POST" action="{{ route('forward-booking.close-out', $booking->id) }}"
    data-forward-rate="{{ $booking->rate }}" data-close-out-amount="{{ $booking->remaining }}"
    data-letter-url="{{ route('forward-booking.close-out-letter', ['id' => $booking->id]) }}">
    @csrf
    <div class="fb-drawer-section-title">
        <span><i class="ft-x-octagon mr-1"></i> Close Out Forward Booking</span>
        <small>The unrealized balance of this booking is closed out at the current spot rate.</small>
    </div>

    <div class="fb-drawer-panel mb-3">
        <div class="row">
            <div class="col-6 col-xl-3 mb-3">
                <div class="fb-summary-label">Booking / Contract No.</div>
                <div class="fb-summary-value">{{ $booking->booking_no }}</div>
                <small class="text-muted">{{ $booking->contract_no }}</small>
            </div>
            <div class="col-6 col-xl-3 mb-3">
                <div class="fb-summary-label">Bank</div>
                <div class="fb-summary-value">{{ $booking->bank_label }}</div>
            </div>
            <div class="col-6 col-xl-3 mb-3">
                <div class="fb-summary-label">Booked / Realized</div>
                <div class="fb-summary-value">{{ number_format($booking->amount, 2) }} {{ $currency }}</div>
                <small class="text-muted">Realized: {{ number_format($booking->realized, 2) }} {{ $currency }}</small>
            </div>
            <div class="col-6 col-xl-3 mb-3">
                <div class="fb-summary-label">Expiry Date</div>
                <div class="fb-summary-value">{{ \Carbon\Carbon::parse($booking->expiry_date)->format('d-M-Y') }}</div>
                @if ($isExpired)
                    <span class="badge badge-danger">Expired</span>
                @else
                    <span class="badge badge-warning">Before expiry</span>
                @endif
            </div>
            <div class="col-6 col-xl-3">
                <div class="fb-summary-label">Close Out Amount</div>
                <div class="fb-summary-value text-primary">{{ number_format($booking->remaining, 2) }} {{ $currency }}</div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="fb-summary-label">Forward Rate</div>
                <div class="fb-summary-value">{{ number_format($booking->rate, 2) }} <small>PKR / {{ $currency }}</small></div>
            </div>
        </div>
    </div>

    <div class="fb-drawer-panel">
        <div class="row">
            <div class="col-md-4 form-group">
                <label for="fb-close-out-date">Close Out Date <span class="text-danger">*</span></label>
                <input id="fb-close-out-date" name="close_out_date" class="form-control" type="date" value="{{ now()->format('Y-m-d') }}" min="{{ $booking->booking_date->format('Y-m-d') }}" required>
            </div>
            <div class="col-md-4 form-group">
                <label for="fb-spot-rate">Current Spot Rate (PKR / {{ $currency }}) <span class="text-danger">*</span></label>
                <input id="fb-spot-rate" name="spot_rate" class="form-control" type="number" min="0.0001" step="0.0001" placeholder="0.00" required>
            </div>
            <div class="col-md-4 form-group">
                <label>Rate Difference</label>
                <input id="fb-rate-difference" class="form-control" type="text" value="0.00" readonly>
            </div>
            <div class="col-12 form-group">
                <label for="fb-close-out-remarks">Remarks</label>
                <textarea id="fb-close-out-remarks" name="remarks" class="form-control" rows="2" maxlength="500" placeholder="Reason for close out, printed in the letter">Due to shipment delays, the said amount could not be realized.</textarea>
            </div>
        </div>

        <div class="fb-pl-box mb-3" id="fb-pl-box">
            <div>
                <div class="fb-summary-label">Profit / Loss on Close Out</div>
                <small class="text-muted">({{ number_format($booking->rate, 2) }} forward rate &minus; spot rate) &times; {{ number_format($booking->remaining, 2) }} {{ $currency }}</small>
            </div>
            <div class="text-right">
                <div class="fb-pl-amount" id="fb-pl-amount">PKR 0.00</div>
                <span class="badge badge-secondary" id="fb-pl-badge">Enter spot rate</span>
            </div>
        </div>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12 text-right">
            <button type="button" class="btn btn-danger modal-sidebar-close">Close</button>
            <button type="button" class="btn btn-info" id="fb-print-close-out" disabled><i class="ft-printer mr-1"></i>Print Letter</button>
            <button type="submit" class="btn btn-primary" id="fb-save-close-out" disabled title="Saves the close out; the booking cannot be realized or edited after this"><i class="ft-save mr-1"></i>Save Close Out</button>
        </div>
    </div>
</form>

<script>
    (function () {
        var $form = $('#ajaxSubmit');
        var forwardRate = parseFloat($form.data('forward-rate')) || 0;
        var amount = parseFloat($form.data('close-out-amount')) || 0;
        var format = function (value) {
            return Math.abs(value).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };

        function calculate() {
            var spot = parseFloat($('#fb-spot-rate').val());
            var valid = spot > 0;

            $('#fb-print-close-out, #fb-save-close-out').prop('disabled', !valid);

            if (!valid) {
                $('#fb-rate-difference').val('0.00');
                $('#fb-pl-amount').text('PKR 0.00').removeClass('text-success text-danger');
                $('#fb-pl-badge').attr('class', 'badge badge-secondary').text('Enter spot rate');
                return;
            }

            var difference = forwardRate - spot;
            var profitLoss = Math.round(difference * amount * 100) / 100;
            var isProfit = profitLoss >= 0;

            $('#fb-rate-difference').val((difference >= 0 ? '+' : '-') + format(difference));
            $('#fb-pl-amount')
                .text((isProfit ? 'PKR ' : '(PKR ') + format(profitLoss) + (isProfit ? '' : ')'))
                .toggleClass('text-success', isProfit)
                .toggleClass('text-danger', !isProfit);
            $('#fb-pl-badge')
                .attr('class', 'badge ' + (isProfit ? 'badge-success' : 'badge-danger'))
                .text(isProfit ? 'Exchange Gain' : 'Exchange Loss');
        }

        $('#fb-spot-rate').on('input change', calculate);

        $('#fb-print-close-out').on('click', function () {
            var query = $.param({
                spot_rate: $('#fb-spot-rate').val(),
                close_out_date: $('#fb-close-out-date').val(),
                remarks: $('#fb-close-out-remarks').val()
            });

            fbPrintLetter($form.data('letter-url') + '?' + query, 'Close Out Letter');
        });
    })();
</script>

<style>
    .fb-summary-label { color: #5b6573; font-size: 11px; font-weight: 600; text-transform: uppercase; }
    .fb-summary-value { font-weight: 700; }
    .fb-pl-box { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 10px; padding: 12px 14px; background: #f7f9fc; border: 1px dashed #cfd8e3; border-radius: 6px; }
    .fb-pl-amount { font-size: 20px; font-weight: 700; }
</style>

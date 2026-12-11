@php
    $isEdit = $mode === 'edit';
    $currencies = $currencies ?? collect();
    $banks = $banks ?? collect();
    $selectedBankId = $booking->bank_id;
    $selectedCurrency = (string) $booking->currency;
    $currencyLabel = $selectedCurrency ?: 'FCY';
    $hasRealizations = $isEdit && $booking->realization_count > 0;
@endphp

@include('management.finance.forward_booking.partials.drawer-styles')

<form class="forward-booking-drawer-form" id="ajaxSubmit" autocomplete="off" method="POST"
    action="{{ $isEdit ? route('forward-booking.update', $booking->id) : route('forward-booking.store') }}">
    @csrf
    @if ($isEdit)
        @method('PUT')
    @endif

    <div class="fb-drawer-section-title">
        <span><i class="ft-file-text mr-1"></i> Booking Details</span>
        <small>Enter the export forward booking information.</small>
    </div>

    @if ($hasRealizations)
        <div class="alert alert-light border py-1 px-2 mb-2">
            <i class="ft-info mr-1"></i> {{ number_format($booking->realized, 2) }} {{ $booking->currency }} is already realized:
            currency cannot be changed and the amount cannot go below it.
        </div>
    @endif

    <div class="fb-drawer-panel">
        <div class="row">
            <div class="col-md-6 col-xl-3 form-group">
                <label for="fb-booking-no">Booking No.</label>
                <input id="fb-booking-no" class="form-control" type="text" value="{{ $booking->booking_no }}" placeholder="Auto generated" readonly
                    data-generate-url="{{ $isEdit ? '' : route('forward-booking.generate-booking-no') }}">
            </div>
            <div class="col-md-6 col-xl-3 form-group">
                <label for="fb-contract-no">Bank Forward Contract No.</label>
                <input id="fb-contract-no" name="contract_no" class="form-control" type="text" maxlength="100" value="{{ $booking->contract_no }}" placeholder="e.g. FX2624400142 (optional)">
            </div>
            <div class="col-md-6 col-xl-3 form-group">
                <label for="fb-booking-bank">Bank <span class="text-danger">*</span></label>
                <select id="fb-booking-bank" name="bank_id" class="form-control" required>
                    <option value="" disabled {{ $selectedBankId ? '' : 'selected' }}>Select bank</option>
                    @forelse ($banks as $bank)
                        <option value="{{ $bank->id }}" {{ (int) $selectedBankId === $bank->id ? 'selected' : '' }}>
                            {{ $bank->bank_name }}{{ $bank->branch ? ' - '.$bank->branch : '' }}{{ $bank->account_no ? ' ('.$bank->account_no.')' : '' }}
                        </option>
                    @empty
                        <option value="" disabled>No active banks in bank master</option>
                    @endforelse
                </select>
            </div>
            <div class="col-md-6 col-xl-3 form-group">
                <label for="fb-booking-date">Date <span class="text-danger">*</span></label>
                <input id="fb-booking-date" name="booking_date" class="form-control" type="date" value="{{ optional($booking->booking_date)->format('Y-m-d') ?? now()->format('Y-m-d') }}" required>
            </div>
            <div class="col-md-6 col-xl-3 form-group">
                <label for="fb-booking-currency">Currency <span class="text-danger">*</span></label>
                @if ($hasRealizations)
                    <input type="hidden" name="currency" value="{{ $selectedCurrency }}">
                @endif
                <select id="fb-booking-currency" {{ $hasRealizations ? 'disabled' : 'name=currency' }} class="form-control" required>
                    <option value="" disabled {{ $selectedCurrency ? '' : 'selected' }}>Select currency</option>
                    @php $currencyFound = false; @endphp
                    @foreach ($currencies as $currency)
                        @php
                            $currencyValue = $currency->currency_code ?: $currency->currency_name;
                            $currencyFound = $currencyFound || $selectedCurrency === $currencyValue;
                        @endphp
                        <option value="{{ $currencyValue }}" data-rate="{{ $currency->rate }}" {{ $selectedCurrency === $currencyValue ? 'selected' : '' }}>
                            {{ $currency->currency_name }}{{ $currency->currency_code ? ' ('.$currency->currency_code.')' : '' }}
                        </option>
                    @endforeach
                    @if ($selectedCurrency && !$currencyFound)
                        <option value="{{ $selectedCurrency }}" selected>{{ $selectedCurrency }} (inactive)</option>
                    @endif
                </select>
            </div>
            <div class="col-md-6 col-xl-3 form-group">
                <label for="fb-booking-amount"><span class="fb-currency-label">{{ $currencyLabel }}</span> Amount <span class="text-danger">*</span></label>
                <div class="input-group">
                    <div class="input-group-prepend"><span class="input-group-text fb-currency-label">{{ $currencyLabel }}</span></div>
                    <input id="fb-booking-amount" name="amount" class="form-control" type="number" step="0.01" value="{{ $booking->amount }}" placeholder="0.00" required
                        min="{{ $hasRealizations ? number_format($booking->realized, 2, '.', '') : '0.01' }}">
                </div>
            </div>
            <div class="col-md-6 col-xl-3 form-group">
                <label for="fb-option-date">Option Date <span class="text-danger">*</span></label>
                <input id="fb-option-date" name="option_date" class="form-control" type="date" value="{{ optional($booking->option_date)->format('Y-m-d') }}" required>
            </div>
            <div class="col-md-6 col-xl-3 form-group">
                <label for="fb-expiry-date">Expiry Date <span class="text-danger">*</span></label>
                <input id="fb-expiry-date" name="expiry_date" class="form-control" type="date" value="{{ optional($booking->expiry_date)->format('Y-m-d') }}" required>
            </div>
            <div class="col-md-6 col-xl-3 form-group">
                <label for="fb-booking-rate">PKR Conversion Rate <span class="text-danger">*</span></label>
                <input id="fb-booking-rate" name="rate" class="form-control" type="number" min="0.0001" step="0.0001" value="{{ $booking->rate !== null ? rtrim(rtrim((string) $booking->rate, '0'), '.') : '' }}" placeholder="0.00" required>
            </div>
            <div class="col-12 form-group">
                <label for="fb-booking-remarks">Remarks</label>
                <textarea id="fb-booking-remarks" name="remarks" class="form-control" rows="2" maxlength="500" placeholder="Remarks (optional)">{{ $booking->remarks }}</textarea>
            </div>
        </div>
    </div>

    <div class="row bottom-button-bar">
        <div class="col-12 text-right">
            <button type="button" class="btn btn-danger modal-sidebar-close">Close</button>
            @if ($isEdit)
                <a class="btn btn-info" target="_blank" title="Prints the saved booking" href="{{ route('forward-booking.booking-letter', $booking->id) }}"><i class="ft-printer mr-1"></i>Print Letter</a>
            @endif
            <button type="submit" class="btn btn-primary"><i class="ft-save mr-1"></i>{{ $isEdit ? 'Update Booking' : 'Save Booking' }}</button>
        </div>
    </div>
</form>

<script>
    (function () {
        var $currency = $('#fb-booking-currency');

        // Booking date <= option date <= expiry date
        function syncDateLimits() {
            var bookingDate = $('#fb-booking-date').val();
            var optionDate = $('#fb-option-date').val();

            $('#fb-option-date').attr('min', bookingDate || null);
            $('#fb-expiry-date').attr('min', optionDate || bookingDate || null);
        }

        $('#fb-booking-date, #fb-option-date').on('change', syncDateLimits);
        syncDateLimits();

        // Booking no. is date-wise (FB-m-d-Y-000001); only generated while creating.
        function loadBookingNo() {
            var url = $('#fb-booking-no').data('generate-url');
            if (!url) return;

            $.post(url, {
                _token: '{{ csrf_token() }}',
                booking_date: $('#fb-booking-date').val() || null
            }, function (resp) {
                if (resp.success) {
                    $('#fb-booking-no').val(resp.booking_no);
                }
            });
        }

        $('#fb-booking-date').on('change', loadBookingNo);
        loadBookingNo();

        $currency.on('change', function () {
            var $selected = $(this).find('option:selected');
            var code = $(this).val() || 'FCY';
            var rate = $selected.data('rate');

            $('.forward-booking-drawer-form .fb-currency-label').text(code);

            if (rate && !$('#fb-booking-rate').val()) {
                $('#fb-booking-rate').val(parseFloat(rate).toFixed(2));
            }
        });

        fbSelect2($('#fb-booking-bank, #fb-booking-currency'));
    })();
</script>


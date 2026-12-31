@php
    $s = $settlement ?? null;
@endphp
<div class="loan-settlement-form">
    <div class="row form-mar">
        <div class="col-md-12">
            <div class="form-group">
                <label>Loan Request: <small class="text-muted">(optional)</small></label>
                <select name="loan_request_id" class="form-control ls-request">
                    <option value="">No Request</option>
                    @foreach ($loanRequests as $lr)
                        <option value="{{ $lr->id }}" data-request-date="{{ $lr->request_date->format('d-m-Y') }}"
                            data-bank-id="{{ $lr->master_bank_id }}" data-loan-type="{{ $lr->loan_type_id }}"
                            data-loan-type-label="{{ $lr->loan_type_label }}"
                            data-bank-name="{{ $lr->bank->name ?? '-' }}" data-amount="{{ $lr->loan_amount }}"
                            data-conversion-rate="{{ $lr->conversion_rate }}"
                            data-disbursed="{{ (float) $lr->disbursed_before }}"
                            data-loan-date="{{ $lr->loan_date->format('Y-m-d') }}"
                            data-loan-date-text="{{ $lr->loan_date->format('d-m-Y') }}"
                            data-remarks="{{ $lr->remarks }}"
                            {{ ($s->loan_request_id ?? null) == $lr->id ? 'selected' : '' }}>
                            #{{ $lr->id }} - {{ $lr->bank->name ?? '-' }} -
                            {{ number_format($lr->loan_amount, 2) }} - {{ $lr->loan_type_label }}
                            (Remaining: {{ number_format($lr->loan_amount - (float) $lr->disbursed_before, 2) }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Selected request details --}}
        <div class="col-md-12 ls-request-details" style="display: none;">
            <div class="card border mb-2">
                <div class="card-body p-2">
                    <h6 class="mb-2">Request Details</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" width="40%">Request Date</td>
                            <td class="ls-d-request-date"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Bank</td>
                            <td class="ls-d-bank"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Loan Type</td>
                            <td class="ls-d-type"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Requested Amount</td>
                            <td class="ls-d-amount"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Already Disbursed</td>
                            <td class="ls-d-disbursed"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Remaining to Disburse</td>
                            <td class="ls-d-remaining"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Remaining After This</td>
                            <td><strong class="ls-d-after"></strong></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Loan Date</td>
                            <td class="ls-d-loan-date"></td>
                        </tr>
                        <tr>
                            <td class="text-muted">Remarks</td>
                            <td class="ls-d-remarks"></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Bank:<span class="text-danger">*</span></label>
                <select name="master_bank_id" class="form-control ls-bank">
                    <option value="">Select Bank</option>
                    @foreach ($banks as $bank)
                        <option value="{{ $bank->id }}"
                            {{ ($s->master_bank_id ?? null) == $bank->id ? 'selected' : '' }}>
                            {{ $bank->name }}{{ $bank->short_name ? ' (' . $bank->short_name . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Loan Type:<span class="text-danger">*</span></label>
                @include('management.finance.loan_type._select', [
                    'record' => $s,
                    'bankSelector' => '.ls-bank',
                ])
            </div>
        </div>

        {{-- Only for USD loan types --}}
        <div class="col-md-12 ls-usd-box" style="display: none;">
            <div class="form-group">
                <label>Loan Amount In USD:<span class="text-danger">*</span></label>
                <input type="number" name="loan_amount_usd" class="form-control ls-usd" step="0.01" min="0"
                    placeholder="Loan Amount In USD" value="{{ $s->loan_amount_usd ?? '' }}" />
            </div>
        </div>
        <div class="col-md-12 ls-usd-box" style="display: none;">
            <div class="form-group">
                <label>Conversion Rate In PKR:<span class="text-danger">*</span></label>
                <input type="number" name="conversion_rate" class="form-control ls-conversion" step="0.0001"
                    min="0" placeholder="Conversion Rate In PKR" value="{{ $s->conversion_rate ?? '' }}" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Loan Amount<span class="ls-usd-box" style="display: none;"> In PKR</span>:<span
                        class="text-danger">*</span></label>
                <input type="number" name="loan_amount" class="form-control ls-amount" step="0.01" min="0"
                    placeholder="Loan Amount" value="{{ $s->loan_amount ?? '' }}" />
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-group">
                <label>Disbursement Date:<span class="text-danger">*</span></label>
                <input type="date" name="disbursement_date" class="form-control ls-disbursement"
                    value="{{ optional($s->disbursement_date ?? null)->format('Y-m-d') }}" />
            </div>
        </div>

        {{-- Helper only (not saved): sets maturity date = disbursement date + days --}}
        <div class="col-md-4">
            <div class="form-group">
                <label>Repay After (Days):</label>
                <input type="number" class="form-control ls-tenor" min="0" step="1"
                    placeholder="e.g. 90" value="{{ $s->days ?? '' }}" />
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-group">
                <label>Maturity Date:<span class="text-danger">*</span></label>
                <input type="date" name="maturity_date" class="form-control ls-maturity"
                    value="{{ optional($s->maturity_date ?? null)->format('Y-m-d') }}" />
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Markup Rate (% per annum):<span class="text-danger">*</span></label>
                <input type="number" name="markup_rate" class="form-control ls-rate" step="0.0001" min="0"
                    max="100" placeholder="e.g. 12.5" value="{{ isset($s) ? (float) $s->markup_rate : '' }}" />
            </div>
        </div>

        {{-- Live calculation --}}
        <div class="col-md-12">
            <div class="card border mb-0">
                <div class="card-body p-2">
                    <h6 class="mb-2">Calculation</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr>
                            <td class="text-muted" width="50%">Principal</td>
                            <td class="text-right ls-c-principal">0.00</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Markup Rate</td>
                            <td class="text-right ls-c-rate">0%</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Annual Markup (Principal x Rate)</td>
                            <td class="text-right ls-c-annual">0.00</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Per Day (Annual Markup / 365)</td>
                            <td class="text-right ls-c-per-day">0.0000</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Days</td>
                            <td class="text-right ls-c-days">0</td>
                        </tr>
                        <tr>
                            <td class="text-muted">Interest Amount</td>
                            <td class="text-right ls-c-interest">0.00</td>
                        </tr>
                        <tr class="border-top">
                            <td><strong>Total Payable</strong></td>
                            <td class="text-right"><strong class="ls-c-total">0.00</strong></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.loan-settlement-form').last();
        const $request = $wrap.find('.ls-request');
        const $bank = $wrap.find('.ls-bank');

        $request.select2({
            allowClear: true,
            placeholder: 'No Request'
        });
        $bank.select2();
        const $type = $wrap.find('.loan-type-select');
        $type.select2();

        const fmt = (n, d = 2) => Number(n || 0).toLocaleString('en-US', {
            minimumFractionDigits: d,
            maximumFractionDigits: d
        });

        const $amount = $wrap.find('.ls-amount');
        const isUsdType = () => $type.find('option:selected').attr('data-currency') === 'USD';
        let isUsd = isUsdType();

        // USD loan type: Loan Amount = USD amount * conversion rate
        function calculateAmount() {
            const total = (parseFloat($wrap.find('.ls-usd').val()) || 0) * (parseFloat($wrap.find(
                '.ls-conversion').val()) || 0);
            $amount.val(total > 0 ? total.toFixed(2) : '').trigger('change');
        }

        function showUsdFields() {
            $wrap.find('.ls-usd-box').toggle(isUsd);
            $amount.prop('readonly', isUsd);
        }

        $type.on('change', function() {
            if (isUsd === isUsdType()) return;

            isUsd = !isUsd;
            showUsdFields();
            if (isUsd) {
                calculateAmount();
            } else {
                $amount.val('').trigger('change');
            }
        });
        $wrap.on('input change', '.ls-usd, .ls-conversion', calculateAmount);
        showUsdFields();

        function showRequestDetails(fill) {
            const $opt = $request.find('option:selected');
            if (!$request.val()) {
                $wrap.find('.ls-request-details').hide();
                return;
            }

            $wrap.find('.ls-d-request-date').text($opt.data('request-date'));
            $wrap.find('.ls-d-bank').text($opt.data('bank-name'));
            $wrap.find('.ls-d-type').text($opt.data('loan-type-label'));
            $wrap.find('.ls-d-amount').text(fmt($opt.data('amount')));
            $wrap.find('.ls-d-loan-date').text($opt.data('loan-date-text'));
            $wrap.find('.ls-d-remarks').text($opt.data('remarks') || '-');
            $wrap.find('.ls-request-details').show();

            // Autofill only when the user picks a request; amount = what is left to disburse
            if (fill) {
                $bank.val(String($opt.data('bank-id'))).trigger('change');
                // Bank change above has loaded that bank's types
                const typeId = $opt.data('loan-type');
                if ($type.find('option[value="' + typeId + '"]').length) {
                    $type.val(typeId).trigger('change');
                }
                if (isUsd) {
                    const conversion = parseFloat($opt.data('conversion-rate')) || 0;
                    $wrap.find('.ls-conversion').val(conversion || '');
                    $wrap.find('.ls-usd').val(remainingInUsd(conversion));
                    calculateAmount();
                } else {
                    $amount.val(requestRemaining().toFixed(2));
                }
                $wrap.find('.ls-disbursement').val($opt.data('loan-date')).trigger('change');
                calculate();
            }
            updateRequestBalance();
        }

        // Remaining PKR in USD, rounded down when needed so that it never goes over the remaining amount
        function remainingInUsd(conversion) {
            const remaining = requestRemaining();
            if (!conversion || remaining <= 0) return '';
            const usd = Math.round(remaining / conversion * 100) / 100;
            const isOver = Math.round(usd * conversion * 100) > Math.round(remaining * 100);
            return (isOver ? usd - 0.01 : usd).toFixed(2);
        }

        function requestRemaining() {
            const $opt = $request.find('option:selected');
            const amount = parseFloat($opt.data('amount')) || 0;
            const disbursed = parseFloat($opt.data('disbursed')) || 0;
            return Math.round((amount - disbursed) * 100) / 100;
        }

        // Requested / already disbursed / remaining for the selected request
        function updateRequestBalance() {
            if (!$request.val()) return;
            const $opt = $request.find('option:selected');
            const remaining = requestRemaining();
            const now = parseFloat($wrap.find('.ls-amount').val()) || 0;
            const after = Math.round((remaining - now) * 100) / 100;

            $wrap.find('.ls-d-disbursed').text(fmt($opt.data('disbursed')));
            $wrap.find('.ls-d-remaining').text(fmt(remaining));
            $wrap.find('.ls-d-after').text(fmt(after))
                .toggleClass('text-danger', after < 0);
        }

        // Same logic as LoanSettlement::calculate(): (principal x rate%) / 365 x days
        function calculate() {
            const principal = parseFloat($wrap.find('.ls-amount').val()) || 0;
            const rate = parseFloat($wrap.find('.ls-rate').val()) || 0;
            const from = $wrap.find('.ls-disbursement').val();
            const to = $wrap.find('.ls-maturity').val();

            let days = 0;
            if (from && to) {
                days = Math.max(0, Math.round((new Date(to + 'T00:00:00Z') - new Date(from + 'T00:00:00Z')) /
                    86400000));
            }

            const annual = principal * rate / 100;
            const perDay = annual / 365;
            const interest = Math.round(perDay * days * 100) / 100;

            $wrap.find('.ls-c-principal').text(fmt(principal));
            $wrap.find('.ls-c-rate').text(rate + '%');
            $wrap.find('.ls-c-annual').text(fmt(annual));
            $wrap.find('.ls-c-per-day').text(fmt(perDay, 4));
            $wrap.find('.ls-c-days').text(days);
            $wrap.find('.ls-c-interest').text(fmt(interest));
            $wrap.find('.ls-c-total').text(fmt(principal + interest));
        }

        const toYmd = (d) => d.toISOString().slice(0, 10);

        // Days entered -> maturity date = disbursement date + days
        function applyTenor() {
            const from = $wrap.find('.ls-disbursement').val();
            const days = parseInt($wrap.find('.ls-tenor').val(), 10);
            if (!from || isNaN(days) || days < 0) return;

            const d = new Date(from + 'T00:00:00Z');
            d.setUTCDate(d.getUTCDate() + days);
            $wrap.find('.ls-maturity').val(toYmd(d));
            calculate();
        }

        // Maturity date picked manually -> update days field
        function syncTenor() {
            const from = $wrap.find('.ls-disbursement').val();
            const to = $wrap.find('.ls-maturity').val();
            if (!from || !to) return;
            const days = Math.round((new Date(to + 'T00:00:00Z') - new Date(from + 'T00:00:00Z')) / 86400000);
            $wrap.find('.ls-tenor').val(days >= 0 ? days : '');
        }

        $wrap.on('input change', '.ls-amount', updateRequestBalance);
        $wrap.on('input', '.ls-tenor', applyTenor);
        $wrap.on('change', '.ls-maturity', syncTenor);
        // Disbursement date changed: keep the days, move the maturity date
        $wrap.on('change', '.ls-disbursement', function() {
            if ($wrap.find('.ls-tenor').val() !== '') {
                applyTenor();
            } else {
                syncTenor();
            }
        });

        $request.on('change', () => showRequestDetails(true));
        $wrap.on('input change', '.ls-amount, .ls-rate, .ls-disbursement, .ls-maturity', calculate);

        showRequestDetails(false);
        calculate();
    });
</script>

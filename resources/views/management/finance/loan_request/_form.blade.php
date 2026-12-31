@php
    $disbursed = $disbursed ?? 0;
@endphp
<div class="loan-request-form" data-disbursed="{{ (float) $disbursed }}">
<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Request Date:<span class="text-danger">*</span></label>
            <input type="date" name="request_date" class="form-control"
                value="{{ optional($loanRequest->request_date ?? null)->format('Y-m-d') ?? now()->format('Y-m-d') }}" />
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Bank:<span class="text-danger">*</span></label>
            <select name="master_bank_id" class="form-control select2 lq-bank">
                <option value="">Select Bank</option>
                @foreach ($banks as $bank)
                    <option value="{{ $bank->id }}"
                        data-limit="{{ $bank->loan_limit ?? '' }}"
                        data-used="{{ $bank->loan_used }}"
                        {{ ($loanRequest->master_bank_id ?? null) == $bank->id ? 'selected' : '' }}>
                        {{ $bank->name }}{{ $bank->short_name ? ' (' . $bank->short_name . ')' : '' }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    {{-- Bank loan limit status --}}
    <div class="col-md-12 lq-limit-box" style="display: none;">
        <div class="card border mb-2">
            <div class="card-body p-2">
                <div class="lq-no-limit text-danger" style="display: none;">
                    No loan limit is set for this bank. Set it in Loan &gt; Setup &gt; Bank Loan Limit.
                </div>
                <table class="table table-sm table-borderless mb-0 lq-limit-table">
                    <tr><td class="text-muted" width="50%">Bank Loan Limit</td><td class="text-right lq-l-limit">0.00</td></tr>
                    <tr><td class="text-muted">Already Used</td><td class="text-right lq-l-used">0.00</td></tr>
                    <tr><td class="text-muted">Available</td><td class="text-right lq-l-available">0.00</td></tr>
                    <tr><td class="text-muted">This Request{{ $disbursed > 0 ? ' (not yet disbursed)' : '' }}</td><td class="text-right lq-l-now">0.00</td></tr>
                    <tr class="border-top">
                        <td><strong>Available After This Request</strong></td>
                        <td class="text-right"><strong class="lq-l-after">0.00</strong></td>
                    </tr>
                </table>
                <small class="text-danger lq-l-error" style="display: none;">Loan amount is more than the available limit.</small>
            </div>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Type:<span class="text-danger">*</span></label>
            @include('management.finance.loan_type._select', ['record' => $loanRequest, 'bankSelector' => '.lq-bank'])
        </div>
    </div>

    {{-- Only for USD loan types --}}
    <div class="col-md-12 lq-usd-box" style="display: none;">
        <div class="form-group">
            <label>Loan Amount In USD:<span class="text-danger">*</span></label>
            <input type="number" name="loan_amount_usd" class="form-control lq-usd" step="0.01" min="0"
                placeholder="Loan Amount In USD" value="{{ $loanRequest->loan_amount_usd ?? '' }}" />
        </div>
    </div>
    <div class="col-md-12 lq-usd-box" style="display: none;">
        <div class="form-group">
            <label>Conversion Rate In PKR:<span class="text-danger">*</span></label>
            <input type="number" name="conversion_rate" class="form-control lq-rate" step="0.0001" min="0"
                placeholder="Conversion Rate In PKR" value="{{ $loanRequest->conversion_rate ?? '' }}" />
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Amount<span class="lq-usd-box" style="display: none;"> In PKR</span>:<span class="text-danger">*</span></label>
            <input type="number" name="loan_amount" class="form-control lq-amount" step="0.01" min="0"
                placeholder="Loan Amount" value="{{ $loanRequest->loan_amount ?? '' }}" />
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Date:<span class="text-danger">*</span></label>
            <input type="date" name="loan_date" class="form-control"
                value="{{ optional($loanRequest->loan_date ?? null)->format('Y-m-d') }}" />
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Remarks:</label>
            <textarea name="remarks" class="form-control" rows="3" maxlength="2000" placeholder="Remarks">{{ $loanRequest->remarks ?? '' }}</textarea>
        </div>
    </div>
</div>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.loan-request-form').last();
        $wrap.find('.select2').select2();

        const $bank = $wrap.find('.lq-bank');
        const fmt = (n) => Number(n || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        function refreshLimit() {
            if (!$bank.val()) {
                $wrap.find('.lq-limit-box').hide();
                return;
            }

            const $opt = $bank.find('option:selected');
            const limitRaw = $opt.data('limit');
            $wrap.find('.lq-limit-box').show();

            if (limitRaw === '' || limitRaw === undefined) {
                $wrap.find('.lq-no-limit').show();
                $wrap.find('.lq-limit-table, .lq-l-error').hide();
                return;
            }

            const limit = parseFloat(limitRaw) || 0;
            const used = parseFloat($opt.data('used')) || 0;
            const available = Math.round((limit - used) * 100) / 100;
            // Already disbursed part of this request is inside "used"
            const disbursed = parseFloat($wrap.data('disbursed')) || 0;
            const now = Math.max(0, (parseFloat($wrap.find('.lq-amount').val()) || 0) - disbursed);
            const after = Math.round((available - now) * 100) / 100;

            $wrap.find('.lq-no-limit').hide();
            $wrap.find('.lq-limit-table').show();
            $wrap.find('.lq-l-limit').text(fmt(limit));
            $wrap.find('.lq-l-used').text(fmt(used));
            $wrap.find('.lq-l-available').text(fmt(Math.max(0, available)));
            $wrap.find('.lq-l-now').text(fmt(now));
            $wrap.find('.lq-l-after').text(fmt(after));
            $wrap.find('.lq-l-error').toggle(after < 0);
        }

        const $type = $wrap.find('.loan-type-select');
        const $amount = $wrap.find('.lq-amount');
        const isUsdType = () => $type.find('option:selected').attr('data-currency') === 'USD';
        let isUsd = isUsdType();

        // USD loan type: Loan Amount = USD amount * conversion rate
        function calculateAmount() {
            const total = (parseFloat($wrap.find('.lq-usd').val()) || 0) * (parseFloat($wrap.find('.lq-rate').val()) || 0);
            $amount.val(total > 0 ? total.toFixed(2) : '');
            refreshLimit();
        }

        function showUsdFields() {
            $wrap.find('.lq-usd-box').toggle(isUsd);
            $amount.prop('readonly', isUsd);
        }

        $type.on('change', function() {
            if (isUsd === isUsdType()) return;

            isUsd = !isUsd;
            showUsdFields();
            if (isUsd) {
                calculateAmount();
            } else {
                $amount.val('');
                refreshLimit();
            }
        });
        $wrap.on('input change', '.lq-usd, .lq-rate', calculateAmount);
        showUsdFields();

        $bank.on('change', refreshLimit);
        $wrap.on('input change', '.lq-amount', refreshLimit);
        refreshLimit();
    });
</script>

@php
    $r = $repayment ?? null;
@endphp
<div class="loan-repayment-form">
    <div class="row form-mar">
        <div class="col-md-12">
            <div class="form-group">
                <label>Disbursement:<span class="text-danger">*</span></label>
                <select name="loan_settlement_id" class="form-control lr-disbursement">
                    <option value="">Select Disbursement</option>
                    @foreach ($disbursements as $d)
                        <option value="{{ $d->id }}"
                            data-bank="{{ $d->bank->name ?? '-' }}"
                            data-loan-amount="{{ $d->loan_amount }}"
                            data-interest="{{ $d->interest_amount }}"
                            data-total="{{ $d->total_payable }}"
                            data-paid="{{ (float) $d->paid_before }}"
                            data-disbursement-date="{{ $d->disbursement_date->format('d-m-Y') }}"
                            data-maturity-date="{{ $d->maturity_date->format('d-m-Y') }}"
                            {{ ($r->loan_settlement_id ?? null) == $d->id ? 'selected' : '' }}>
                            #{{ $d->id }} - {{ $d->bank->name ?? '-' }} - {{ number_format($d->loan_amount, 2) }}
                            ({{ $d->disbursement_date->format('d-m-Y') }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        {{-- Selected disbursement details --}}
        <div class="col-md-12 lr-details" style="display: none;">
            <div class="card border mb-2">
                <div class="card-body p-2">
                    <h6 class="mb-2">Disbursement Details</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" width="50%">Bank</td><td class="text-right lr-d-bank"></td></tr>
                        <tr><td class="text-muted">Disbursement Date</td><td class="text-right lr-d-disbursement"></td></tr>
                        <tr><td class="text-muted">Maturity Date</td><td class="text-right lr-d-maturity"></td></tr>
                        <tr><td class="text-muted">Loan Amount</td><td class="text-right lr-d-loan"></td></tr>
                        <tr><td class="text-muted">Interest Amount</td><td class="text-right lr-d-interest"></td></tr>
                        <tr><td class="text-muted">Total Payable</td><td class="text-right lr-d-total"></td></tr>
                        <tr><td class="text-muted">Already Paid</td><td class="text-right lr-d-paid"></td></tr>
                        <tr><td class="text-muted">Remaining Before This Payment</td><td class="text-right lr-d-remaining-before"></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Payment Date:<span class="text-danger">*</span></label>
                <input type="date" name="payment_date" class="form-control"
                    value="{{ optional($r->payment_date ?? null)->format('Y-m-d') ?? now()->format('Y-m-d') }}" />
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Settlement Amount:<span class="text-danger">*</span></label>
                <input type="number" name="amount" class="form-control lr-amount" step="0.01" min="0"
                    placeholder="Amount Paid" value="{{ $r->amount ?? '' }}" />
            </div>
        </div>

        <div class="col-md-12 lr-summary" style="display: none;">
            <div class="card border mb-0">
                <div class="card-body p-2">
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" width="50%">Paying Now</td><td class="text-right lr-s-now">0.00</td></tr>
                        <tr class="border-top">
                            <td><strong>Remaining After This Payment</strong></td>
                            <td class="text-right"><strong class="lr-s-remaining">0.00</strong></td>
                        </tr>
                    </table>
                    <small class="text-danger lr-s-error" style="display: none;">Amount is more than the remaining balance.</small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.loan-repayment-form').last();
        const $select = $wrap.find('.lr-disbursement');
        $select.select2();

        const fmt = (n) => Number(n || 0).toLocaleString('en-US', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });

        function refresh() {
            const $opt = $select.find('option:selected');
            if (!$select.val()) {
                $wrap.find('.lr-details, .lr-summary').hide();
                return;
            }

            const total = parseFloat($opt.data('total')) || 0;
            const paid = parseFloat($opt.data('paid')) || 0;
            const remainingBefore = Math.round((total - paid) * 100) / 100;
            const now = parseFloat($wrap.find('.lr-amount').val()) || 0;
            const remainingAfter = Math.round((remainingBefore - now) * 100) / 100;

            $wrap.find('.lr-d-bank').text($opt.data('bank'));
            $wrap.find('.lr-d-disbursement').text($opt.data('disbursement-date'));
            $wrap.find('.lr-d-maturity').text($opt.data('maturity-date'));
            $wrap.find('.lr-d-loan').text(fmt($opt.data('loan-amount')));
            $wrap.find('.lr-d-interest').text(fmt($opt.data('interest')));
            $wrap.find('.lr-d-total').text(fmt(total));
            $wrap.find('.lr-d-paid').text(fmt(paid));
            $wrap.find('.lr-d-remaining-before').text(fmt(remainingBefore));

            $wrap.find('.lr-s-now').text(fmt(now));
            $wrap.find('.lr-s-remaining').text(fmt(remainingAfter));
            $wrap.find('.lr-s-error').toggle(remainingAfter < 0);

            $wrap.find('.lr-details, .lr-summary').show();
        }

        $select.on('change', refresh);
        $wrap.on('input change', '.lr-amount', refresh);
        refresh();
    });
</script>

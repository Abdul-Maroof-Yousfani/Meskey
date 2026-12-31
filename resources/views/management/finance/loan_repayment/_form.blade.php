@php
    $r = $repayment ?? null;
    // Bank accounts of all listed disbursements' banks; the form shows only the selected one's
    $bankAccounts = $disbursements->pluck('bank')->filter()->unique('id')
        ->flatMap(fn ($b) => $b->activeBankAccounts->map(fn ($a) => [
            'id' => $a->id,
            'bank' => $b->id,
            'coa' => $a->account_id,
            'text' => $a->account_title . ($a->account_no ? ' (' . $a->account_no . ')' : ''),
        ]))->values();
@endphp
<style>
    /* Settlement Split: a line opens to show its calculation */
    .lr-split tr[data-steps] { cursor: pointer; }
    .lr-split tr[data-steps]:hover, .lr-split tr[data-steps]:focus, .lr-split tr[data-steps].open { background: rgba(74, 108, 247, .1); outline: 0; }
    .lr-split tr[data-steps] > td:first-child::before { content: '\203A'; display: inline-block; width: 14px; font-weight: 700; color: #5f7dfa; transition: transform .2s; }
    .lr-split tr[data-steps].open > td:first-child::before { transform: rotate(90deg); }
    .lr-split .lr-steps > td { padding: 0 !important; }
    .lr-steps-box { margin: 2px 0 8px 14px; padding: 6px 10px; border-left: 3px solid #5f7dfa; background: rgba(74, 108, 247, .06); }
    .lr-step + .lr-step { margin-top: 6px; padding-top: 6px; border-top: 1px dashed rgba(128, 140, 180, .4); }
    .lr-step small { display: block; opacity: .8; }
    .lr-step > div { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 2px 12px; }
    .lr-step strong { margin-left: auto; }
</style>
<div class="loan-repayment-form" data-preview-url="{{ route('loan-repayment.preview') }}" data-repayment-id="{{ $r->id ?? '' }}">
    <div class="row form-mar">
        <div class="col-md-12">
            <div class="form-group">
                <label>Disbursement:<span class="text-danger">*</span></label>
                <select name="loan_settlement_id" class="form-control lr-disbursement">
                    <option value="">Select Disbursement</option>
                    @foreach ($disbursements as $d)
                        {{-- Same account the interest is posted to, see LoanLedgerService::markupAccountId() --}}
                        @php $markup = $d->loanType?->markupAccountFor($d->master_bank_id); @endphp
                        <option value="{{ $d->id }}"
                            data-bank="{{ $d->bank->name ?? '-' }}"
                            data-bank-id="{{ $d->master_bank_id }}"
                            data-rv-account="{{ $d->receiptVoucher->account_id ?? '' }}"
                            data-loan-type="{{ $d->loan_type_label }}"
                            data-markup-account="{{ $markup ? $markup->name . ' (' . $markup->hierarchy_path . ')' : '' }}"
                            data-loan-amount="{{ $d->loan_amount }}"
                            data-loan-usd="{{ $d->isUsdLoan() ? $d->loan_amount_usd : '' }}"
                            data-loan-conversion="{{ (float) $d->conversion_rate }}"
                            data-rate="{{ (float) $d->markup_rate }}"
                            data-disbursement-date="{{ $d->disbursement_date->format('d-m-Y') }}"
                            data-maturity-date="{{ $d->maturity_date->format('d-m-Y') }}"
                            {{ ($r->loan_settlement_id ?? null) == $d->id ? 'selected' : '' }}>
                            #{{ $d->id }} - {{ $d->bank->name ?? '-' }} - {{ $d->isUsdLoan() ? 'USD ' . number_format($d->loan_amount_usd, 2) : number_format($d->loan_amount, 2) }}
                            ({{ $d->disbursement_date->format('d-m-Y') }})
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Paid From (Bank Account):<span class="text-danger">*</span></label>
                <select name="bank_account_id" class="form-control lr-bank-account" data-selected="{{ $r->bank_account_id ?? '' }}">
                    <option value="">Select Disbursement First</option>
                </select>
            </div>
        </div>

        {{-- Selected disbursement details --}}
        <div class="col-md-12 lr-details" style="display: none;">
            <div class="card border mb-2">
                <div class="card-body p-2">
                    <h6 class="mb-2">Disbursement Details</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" width="55%">Bank</td><td class="text-right lr-d-bank"></td></tr>
                        <tr><td class="text-muted">Disbursement / Maturity</td><td class="text-right lr-d-dates"></td></tr>
                        <tr><td class="text-muted">Loan Amount</td><td class="text-right lr-d-loan"></td></tr>
                        <tr><td class="text-muted">Markup Rate (per annum)</td><td class="text-right lr-d-rate"></td></tr>
                        <tr><td class="text-muted">Principal Outstanding</td><td class="text-right lr-d-principal"></td></tr>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Payment Date:<span class="text-danger">*</span></label>
                <input type="date" name="payment_date" class="form-control lr-date"
                    value="{{ optional($r->payment_date ?? null)->format('Y-m-d') ?? now()->format('Y-m-d') }}" />
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-group">
                <label>Settlement Amount<span class="lr-usd-box" style="display: none;"> In PKR</span>:<span class="text-danger">*</span></label>
                <input type="number" name="amount" class="form-control lr-amount" step="0.00001" min="0"
                    placeholder="Amount Paid" value="{{ $r->amount ?? '' }}" />
            </div>
        </div>

        {{-- Only for USD loans --}}
        <div class="col-md-6 lr-usd-box" style="display: none;">
            <div class="form-group">
                <label>Conversion Rate In PKR:<span class="text-danger">*</span></label>
                <input type="number" name="conversion_rate" class="form-control lr-conversion" step="0.0001" min="0"
                    placeholder="Rate of the payment day" value="{{ $r->conversion_rate ?? '' }}" />
            </div>
        </div>
        <div class="col-md-6 lr-usd-box" style="display: none;">
            <div class="form-group">
                <label>Settlement Amount In USD:</label>
                <input type="text" class="form-control lr-usd" placeholder="PKR / Conversion Rate" readonly>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <div class="custom-control custom-checkbox">
                    <input type="checkbox" class="custom-control-input lr-interest" id="lr-interest-{{ $r->id ?? 'new' }}"
                        name="includes_interest" value="1" {{ ($r->includes_interest ?? false) ? 'checked' : '' }}>
                    <label class="custom-control-label" for="lr-interest-{{ $r->id ?? 'new' }}">
                        Interest included in this settlement
                    </label>
                </div>
                <small class="text-muted">
                    Checked: interest due till the payment date is paid first, the rest reduces the principal.
                    Unchecked: the whole amount reduces the principal.
                </small>
            </div>
        </div>

        {{-- Shown when interest is included --}}
        <div class="col-md-12 lr-markup" style="display: none;">
            <div class="form-group">
                <label>Markup Account (Debit):</label>
                <input type="text" class="form-control lr-markup-account" disabled>
                <small class="text-danger lr-markup-error" style="display: none;"></small>
            </div>
        </div>

        {{-- Live split from the server --}}
        <div class="col-md-12 lr-summary" style="display: none;">
            <div class="card border mb-0">
                <div class="card-body p-2">
                    <h6 class="mb-0">Settlement Split</h6>
                    <small class="text-muted d-block mb-2">Click a line to see how it is calculated.</small>
                    <table class="table table-sm table-borderless mb-0 lr-split">
                        <tr data-steps="principal_before"><td class="text-muted" width="55%">Principal Before</td><td class="text-right lr-s-principal-before">0.00</td></tr>
                        <tr data-steps="interest_due"><td class="text-muted">Interest Due Till Payment Date</td><td class="text-right lr-s-interest-due">0.00</td></tr>
                        <tr class="border-top" data-steps="interest_paid"><td class="text-muted">Interest Paid</td><td class="text-right lr-s-interest-paid">0.00</td></tr>
                        <tr data-steps="principal_paid"><td class="text-muted">Principal Paid</td><td class="text-right lr-s-principal-paid">0.00</td></tr>
                        <tr class="border-top" data-steps="principal_after">
                            <td><strong>Principal Remaining</strong></td>
                            <td class="text-right"><strong class="lr-s-principal-after">0.00</strong></td>
                        </tr>
                        <tr class="lr-usd-box" style="display: none;" data-steps="principal_after_pkr">
                            <td class="text-muted">Principal Remaining In PKR <span class="lr-s-loan-rate"></span></td>
                            <td class="text-right lr-s-principal-after-pkr">0.00</td>
                        </tr>
                        <tr data-steps="interest_unpaid"><td class="text-muted">Interest Still Due</td><td class="text-right lr-s-interest-unpaid">0.00</td></tr>
                        <tr data-steps="interest_end"><td class="text-muted">Interest Till <span class="lr-s-end-date"></span> (projected)</td><td class="text-right lr-s-interest-end">0.00</td></tr>
                        <tr class="border-top" data-steps="remaining">
                            <td><strong>Total Remaining (projected)</strong></td>
                            <td class="text-right"><strong class="lr-s-remaining">0.00</strong></td>
                        </tr>
                        <tr class="border-top lr-usd-box" style="display: none;" data-steps="exchange">
                            <td class="text-muted lr-s-exchange-label">Exchange Loss</td>
                            <td class="text-right lr-s-exchange">0.00</td>
                        </tr>
                    </table>
                    <small class="text-danger lr-s-error" style="display: none;"></small>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.loan-repayment-form').last();
        const $select = $wrap.find('.lr-disbursement');
        const $account = $wrap.find('.lr-bank-account');
        const bankAccounts = @json($bankAccounts);
        $select.select2();
        $account.select2();

        // Accounts of the selected disbursement's bank; default = account the loan was received in
        function loadAccounts() {
            const $opt = $select.find('option:selected');
            const bankId = String($opt.data('bank-id') || '');
            const keep = String($account.val() || $account.data('selected') || '');
            const list = bankAccounts.filter(a => String(a.bank) === bankId);

            $account.empty().append(new Option(bankId ? 'Select Bank Account' : 'Select Disbursement First', ''));
            list.forEach(a => $account.append(new Option(a.text, a.id)));

            let pick = list.find(a => String(a.id) === keep);
            if (!pick) pick = list.find(a => String(a.coa) === String($opt.data('rv-account') || ''));
            $account.val(pick ? pick.id : '').trigger('change.select2');
            $account.data('selected', '');
        }

        const fmt = (n) => Number(n || 0).toLocaleString('en-US', {
            minimumFractionDigits: 5,
            maximumFractionDigits: 5
        });
        const dmy = (ymd) => ymd ? ymd.split('-').reverse().join('-') : '';

        let timer = null;
        let lastCall = 0;

        // Markup account of the disbursement's loan type
        function showMarkupAccount() {
            const $opt = $select.find('option:selected');
            const account = $opt.attr('data-markup-account');

            $wrap.find('.lr-markup').toggle(!!$select.val() && $wrap.find('.lr-interest').is(':checked'));
            $wrap.find('.lr-markup-account').val(account || 'Not set');
            $wrap.find('.lr-markup-error').toggle(!account).text(account ? '' :
                'No markup account of ' + $opt.attr('data-bank') + ' is set on loan type "' + $opt.attr('data-loan-type') +
                '". Set it in Loan > Setup > Loan Types.');
        }

        function refresh() {
            showMarkupAccount();
            const $opt = $select.find('option:selected');
            if (!$select.val()) {
                $wrap.find('.lr-details, .lr-summary, .lr-usd-box').hide();
                return;
            }

            $wrap.find('.lr-d-bank').text($opt.data('bank'));
            $wrap.find('.lr-d-dates').text($opt.data('disbursement-date') + ' / ' + $opt.data('maturity-date'));
            // USD loan: balances are shown in USD
            const loanUsd = parseFloat($opt.data('loan-usd')) || 0;
            const usdPaid = (parseFloat($wrap.find('.lr-amount').val()) || 0) / (parseFloat($wrap.find('.lr-conversion').val()) || 0);
            $wrap.find('.lr-usd-box').toggle(loanUsd > 0);
            $wrap.find('.lr-usd').val(isFinite(usdPaid) && usdPaid > 0 ? fmt(usdPaid) : '');
            $wrap.find('.lr-d-loan').text(loanUsd > 0
                ? 'USD ' + fmt(loanUsd) + ' @ ' + $opt.data('loan-conversion') + ' = PKR ' + fmt($opt.data('loan-amount'))
                : fmt($opt.data('loan-amount')));
            $wrap.find('.lr-d-rate').text($opt.data('rate') + '%');
            $wrap.find('.lr-details').show();

            clearTimeout(timer);
            timer = setTimeout(loadPreview, 250);
        }

        // Interest / principal split from the server (same logic as saving)
        function loadPreview() {
            const callId = ++lastCall;
            $.post($wrap.data('preview-url'), {
                _token: $('meta[name="csrf-token"]').attr('content'),
                loan_settlement_id: $select.val(),
                repayment_id: $wrap.data('repayment-id'),
                payment_date: $wrap.find('.lr-date').val(),
                amount: $wrap.find('.lr-amount').val() || 0,
                conversion_rate: $wrap.find('.lr-conversion').val(),
                includes_interest: $wrap.find('.lr-interest').is(':checked') ? 1 : 0
            }).done(function(res) {
                if (callId !== lastCall) return; // an older response

                $wrap.find('.lr-d-principal').text(res.state.usd
                    ? 'USD ' + fmt(res.state.usd.principal_outstanding)
                    : fmt(res.state.principal_outstanding));

                if (!res.row) {
                    $wrap.find('.lr-summary').hide();
                    return;
                }

                // Split shown in PKR; only Principal Remaining is in USD for a USD loan
                const row = res.row;
                const after = res.after;
                const exchange = res.row.exchange_diff;
                const cur = 'PKR ';
                $wrap.find('.lr-s-exchange-label').text(exchange < 0 ? 'Exchange Gain' : 'Exchange Loss');
                // Known only after the rate is entered
                $wrap.find('.lr-s-exchange').text($wrap.find('.lr-conversion').val() ? 'PKR ' + fmt(Math.abs(exchange)) : '-');
                $wrap.find('.lr-s-principal-before').text(cur + fmt(row.principal_before));
                $wrap.find('.lr-s-interest-due').text(cur + fmt(row.interest_due));
                $wrap.find('.lr-s-interest-paid').text(cur + fmt(row.interest_paid));
                $wrap.find('.lr-s-principal-paid').text(cur + fmt(row.principal_paid));
                $wrap.find('.lr-s-principal-after').text(res.row.usd
                    ? 'USD ' + fmt(res.row.usd.principal_after)
                    : cur + fmt(row.principal_after));
                // At the rate the loan was taken
                $wrap.find('.lr-s-loan-rate').text('(@ ' + $select.find('option:selected').data('loan-conversion') + ')');
                $wrap.find('.lr-s-principal-after-pkr').text('PKR ' + fmt(res.row.principal_after));
                $wrap.find('.lr-s-interest-unpaid').text(cur + fmt(row.interest_unpaid_after));
                $wrap.find('.lr-s-end-date').text(dmy(res.after.end_date));
                $wrap.find('.lr-s-interest-end').text(cur + fmt(after.interest_till_end));
                $wrap.find('.lr-s-remaining').text(cur + fmt(after.remaining_till_end));
                $wrap.find('.lr-s-error').text(res.error || '').toggle(!!res.error);
                steps = res.steps || {};
                showSteps();
                $wrap.find('.lr-summary').show();
            });
        }

        // Calculation of a line, opened under it. Stays open and follows the form while typing
        let steps = {};
        function showSteps() {
            $wrap.find('.lr-steps').remove();
            $wrap.find('.lr-split tr[data-steps]').each(function() {
                const list = steps[$(this).data('steps')];
                const open = $(this).hasClass('open');
                $(this).attr({ role: 'button', tabindex: 0, 'aria-expanded': open });
                if (!open || !list) return;

                const $box = $('<div class="lr-steps-box">');
                list.forEach(s => $('<div class="lr-step">').append(
                    $('<small>').text(s.label),
                    $('<div>').append($('<span>').text(s.formula), s.result ? $('<strong>').text('= ' + s.result) : null)
                ).appendTo($box));
                $(this).after($('<tr class="lr-steps">').append($('<td colspan="2">').append($box)));
            });
        }

        $wrap.on('click keydown', '.lr-split tr[data-steps]', function(e) {
            if (e.type === 'keydown' && e.key !== 'Enter' && e.key !== ' ') return;
            e.preventDefault();
            $(this).toggleClass('open');
            showSteps();
        });

        $select.on('change', function() {
            loadAccounts();
            refresh();
        });
        $wrap.on('input change', '.lr-amount, .lr-conversion, .lr-date, .lr-interest', refresh);
        loadAccounts();
        refresh();
    });
</script>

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
                            data-rate="{{ (float) $d->markup_rate }}"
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
                <label>Settlement Amount:<span class="text-danger">*</span></label>
                <input type="number" name="amount" class="form-control lr-amount" step="0.01" min="0"
                    placeholder="Amount Paid" value="{{ $r->amount ?? '' }}" />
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
                    <h6 class="mb-2">Settlement Split</h6>
                    <table class="table table-sm table-borderless mb-0">
                        <tr><td class="text-muted" width="55%">Principal Before</td><td class="text-right lr-s-principal-before">0.00</td></tr>
                        <tr><td class="text-muted">Interest Due Till Payment Date</td><td class="text-right lr-s-interest-due">0.00</td></tr>
                        <tr class="border-top"><td class="text-muted">Interest Paid</td><td class="text-right lr-s-interest-paid">0.00</td></tr>
                        <tr><td class="text-muted">Principal Paid</td><td class="text-right lr-s-principal-paid">0.00</td></tr>
                        <tr class="border-top">
                            <td><strong>Principal Remaining</strong></td>
                            <td class="text-right"><strong class="lr-s-principal-after">0.00</strong></td>
                        </tr>
                        <tr><td class="text-muted">Interest Still Due</td><td class="text-right lr-s-interest-unpaid">0.00</td></tr>
                        <tr><td class="text-muted">Interest Till <span class="lr-s-end-date"></span> (projected)</td><td class="text-right lr-s-interest-end">0.00</td></tr>
                        <tr class="border-top">
                            <td><strong>Total Remaining (projected)</strong></td>
                            <td class="text-right"><strong class="lr-s-remaining">0.00</strong></td>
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
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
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
                $wrap.find('.lr-details, .lr-summary').hide();
                return;
            }

            $wrap.find('.lr-d-bank').text($opt.data('bank'));
            $wrap.find('.lr-d-dates').text($opt.data('disbursement-date') + ' / ' + $opt.data('maturity-date'));
            $wrap.find('.lr-d-loan').text(fmt($opt.data('loan-amount')));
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
                includes_interest: $wrap.find('.lr-interest').is(':checked') ? 1 : 0
            }).done(function(res) {
                if (callId !== lastCall) return; // an older response

                $wrap.find('.lr-d-principal').text(fmt(res.state.principal_outstanding));

                if (!res.row) {
                    $wrap.find('.lr-summary').hide();
                    return;
                }

                const row = res.row;
                const after = res.after;
                $wrap.find('.lr-s-principal-before').text(fmt(row.principal_before));
                $wrap.find('.lr-s-interest-due').text(fmt(row.interest_due));
                $wrap.find('.lr-s-interest-paid').text(fmt(row.interest_paid));
                $wrap.find('.lr-s-principal-paid').text(fmt(row.principal_paid));
                $wrap.find('.lr-s-principal-after').text(fmt(row.principal_after));
                $wrap.find('.lr-s-interest-unpaid').text(fmt(row.interest_unpaid_after));
                $wrap.find('.lr-s-end-date').text(dmy(after.end_date));
                $wrap.find('.lr-s-interest-end').text(fmt(after.interest_till_end));
                $wrap.find('.lr-s-remaining').text(fmt(after.remaining_till_end));
                $wrap.find('.lr-s-error').text(res.error || '').toggle(!!res.error);
                $wrap.find('.lr-summary').show();
            });
        }

        $select.on('change', function() {
            loadAccounts();
            refresh();
        });
        $wrap.on('input change', '.lr-amount, .lr-date, .lr-interest', refresh);
        loadAccounts();
        refresh();
    });
</script>

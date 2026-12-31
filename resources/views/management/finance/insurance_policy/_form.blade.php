@php
    $items = $policy ? $policy->items : collect();
    $installments = $policy ? $policy->installments : collect();
    $savedInstallments = $installments->map(fn ($i) => [
        'due_date' => $i->due_date->format('Y-m-d'),
        'amount' => (float) $i->amount,
        'pv' => $i->paymentVoucher->unique_no ?? null,
        'pv_status' => $i->paymentVoucher ? strtolower($i->paymentVoucher->am_approval_status ?? 'pending') : null,
    ])->values();
    $isNew = !$policy || !$policy->exists;
    $request = $insRequest ?? ($policy->request ?? null);
    $date = fn ($field, $default = '') => optional($policy->$field ?? null)->format('Y-m-d') ?? $default;
@endphp
<div class="insurance-policy-form">
    @if ($isNew && isset($pendingRequests))
        {{-- Optional: picking a request reloads the form prefilled from it --}}
        <div class="row form-mar">
            <div class="col-md-4">
                <div class="form-group">
                    <label>Insurance Request (optional):</label>
                    <select name="insurance_request_id" class="form-control ip-request">
                        <option value="">Without request</option>
                        @foreach ($pendingRequests as $pr)
                            <option value="{{ $pr->id }}" {{ ($insRequest->id ?? null) == $pr->id ? 'selected' : '' }}>
                                {{ $pr->request_no }} ({{ $pr->request_date->format('d-m-Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>
    @endif
    @if ($request)
        <div class="alert alert-info">
            Request # <strong>{{ $request->request_no }}</strong> ({{ $request->request_date->format('d-m-Y') }}).
            Assets and sum insured come from the request; enter the policy number, rates and installments.
        </div>
    @endif

    <div class="row form-mar">
        <div class="col-md-4">
            <div class="form-group">
                <label>Insurance Type:<span class="text-danger">*</span></label>
                <select name="insurance_type_id" class="form-control select2">
                    <option value="">Select Type</option>
                    @foreach ($types as $t)
                        <option value="{{ $t->id }}" {{ ($policy->insurance_type_id ?? null) == $t->id ? 'selected' : '' }}>{{ $t->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Insurance Company:<span class="text-danger">*</span></label>
                <select name="vendor_id" class="form-control select2">
                    <option value="">Select Insurance Company</option>
                    @foreach ($insurers as $v)
                        <option value="{{ $v->id }}"
                            data-expense="{{ $v->is_insurance_company && $v->expenseAccount ? $v->expenseAccount->hierarchy_path . ' - ' . $v->expenseAccount->name : '' }}" {{ ($policy->vendor_id ?? null) == $v->id ? 'selected' : '' }}>{{ $v->name }}</option>
                    @endforeach
                </select>
                <small class="text-muted">From Master &gt; Vendors.</small>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Bank (Loss Payee):</label>
                <select name="master_bank_id" class="form-control select2">
                    <option value="">None</option>
                    @foreach ($banks as $b)
                        <option value="{{ $b->id }}" {{ ($policy->master_bank_id ?? null) == $b->id ? 'selected' : '' }}>
                            {{ $b->name }}{{ $b->short_name ? ' (' . $b->short_name . ')' : '' }}
                        </option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-group">
                <label>Policy No:<span class="text-danger">*</span></label>
                <input type="text" name="policy_no" class="form-control" maxlength="100"
                    value="{{ $policy->policy_no ?? '' }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Cover Note No:</label>
                <input type="text" name="cover_note_no" class="form-control" maxlength="100"
                    value="{{ $policy->cover_note_no ?? '' }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Issue Date:<span class="text-danger">*</span></label>
                <input type="date" name="issue_date" class="form-control" value="{{ $date('issue_date', now()->format('Y-m-d')) }}" />
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-group">
                <label>Period From:<span class="text-danger">*</span></label>
                <input type="date" name="period_from" class="form-control ip-from" value="{{ $date('period_from', now()->format('Y-m-d')) }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Period To:<span class="text-danger">*</span></label>
                <input type="date" name="period_to" class="form-control ip-to"
                    value="{{ $date('period_to', now()->addYear()->subDay()->format('Y-m-d')) }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Status:<span class="text-danger">*</span></label>
                <select name="status" class="form-control">
                    @foreach (['active' => 'Active', 'cancelled' => 'Cancelled'] as $val => $label)
                        <option value="{{ $val }}" {{ ($policy->status ?? 'active') === $val ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <div class="col-md-12"><h6 class="mb-1 border-bottom pb-1">Insured Details</h6></div>
        <div class="col-md-12">
            <div class="form-group">
                <label>Address:</label>
                <textarea name="address" class="form-control" rows="2">{{ $policy->address ?? '' }}</textarea>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>City:</label>
                <select name="city_id" class="form-control select2">
                    <option value="">Select City</option>
                    @foreach ($cities as $c)
                        <option value="{{ $c->id }}" {{ ($policy->city_id ?? null) == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>NTN No:</label>
                <input type="text" name="ntn_no" class="form-control" maxlength="50" value="{{ $policy->ntn_no ?? '' }}" />
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>STRN No:</label>
                <input type="text" name="strn_no" class="form-control" maxlength="50" value="{{ $policy->strn_no ?? '' }}" />
            </div>
        </div>

        {{-- Assets covered --}}
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-1">
                <h6 class="mb-0">Assets Covered<span class="text-danger">*</span></h6>
                <button type="button" class="btn btn-sm btn-outline-primary ip-add"><i class="ft-plus"></i> Add Asset</button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-bordered mb-0">
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Asset</th>
                            <th class="text-right">Market Value</th>
                            <th class="text-right">Sum Insured</th>
                            <th class="text-right">Rate %</th>
                            <th class="text-right">Premium</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody class="ip-items">
                        @foreach ($items as $i => $item)
                            @include('management.finance.insurance_policy._item_row', ['index' => $i, 'item' => $item])
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <th colspan="2">Total</th>
                            <th class="text-right ip-total-market">0.00</th>
                            <th class="text-right ip-total-sum">0.00</th>
                            <th></th>
                            <th class="text-right ip-total-premium">0.00</th>
                            <th></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
            <small class="text-muted">Sum insured is filled from market value; change it if the policy covers less or more.</small>
        </div>

        {{-- Policy wording --}}
        <div class="col-md-12 mt-2"><h6 class="mb-1 border-bottom pb-1">Policy Terms</h6></div>
        @foreach (\App\Models\Finance\InsurancePolicy::TERMS as $field => $label)
            <div class="col-md-6">
                <div class="form-group">
                    <label>{{ $label }}:</label>
                    <textarea name="{{ $field }}" class="form-control" rows="4">{{ $policy->$field ?? '' }}</textarea>
                </div>
            </div>
        @endforeach

        {{-- Premium breakup --}}
        <div class="col-md-6 mt-2">
            <div class="form-group">
                <label>Remarks:</label>
                <textarea name="remarks" class="form-control" rows="4">{{ $policy->remarks ?? '' }}</textarea>
            </div>
            <div class="form-group">
                <label>Policy Document:</label>
                <input type="file" name="attachment" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx" />
                @if ($policy && $policy->attachment)
                    <small>Current: <a href="{{ $policy->attachment_url }}" target="_blank">{{ $policy->attachment_name ?: 'View file' }}</a> (choose a file to replace)</small>
                @endif
            </div>
        </div>
        <div class="col-md-6 mt-2">
            <table class="table table-sm mb-0">
                <tr>
                    <th>Gross Premium</th>
                    <td></td>
                    <td class="text-right ip-gross">0.00</td>
                </tr>
                <tr>
                    <th></th>
                    <th class="text-right small text-muted" style="width: 110px;">% of Gross</th>
                    <th class="text-right small text-muted">Amount</th>
                </tr>
                @foreach (\App\Models\Finance\InsurancePolicy::CHARGES as $field => $label)
                    @php $rate = $policy ? $policy->{$field . '_rate'} : null; @endphp
                    <tr class="ip-charge-row">
                        <th class="align-middle">{{ $label }}</th>
                        <td style="width: 110px;">
                            <input type="number" name="{{ $field }}_rate" class="form-control text-right ip-charge-rate" step="0.0001"
                                min="0" max="100" placeholder="%" value="{{ $rate !== null ? (float) $rate : '' }}" />
                        </td>
                        <td style="width: 180px;">
                            <input type="number" name="{{ $field }}" class="form-control text-right ip-charge" step="0.01" min="0"
                                value="{{ $policy ? (float) $policy->$field : 0 }}" {{ $rate !== null ? 'readonly' : '' }} />
                        </td>
                    </tr>
                @endforeach
                <tr class="border-top">
                    <th>Net Premium</th>
                    <th></th>
                    <th class="text-right ip-net">0.00</th>
                </tr>
            </table>
        </div>
    </div>

    {{-- Each installment gets a pending payment voucher on its due date --}}
    <div class="row form-mar mt-2">
        <div class="col-md-12"><h6 class="mb-1 border-top pt-1">Premium Payment</h6></div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Voucher Type:<span class="text-danger">*</span></label>
                <select name="voucher_type" class="form-control ip-voucher-type">
                    @foreach (\App\Models\Finance\InsurancePolicy::VOUCHER_TYPES as $value => $label)
                        <option value="{{ $value }}" {{ ($policy->voucher_type ?? 'bank_payment_voucher') === $value ? 'selected' : '' }}>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Paid From (Bank / Cash):<span class="text-danger">*</span></label>
                <select name="payment_account_id" class="form-control select2 ip-pay-account">
                    <option value="">Select Account</option>
                    @foreach ($paymentAccounts as $a)
                        <option value="{{ $a->id }}" data-type="{{ $a->parent->hierarchy_path === '1-1' ? 'bank_payment_voucher' : 'cash_payment_voucher' }}"
                            {{ ($policy->payment_account_id ?? null) == $a->id ? 'selected' : '' }}>{{ $a->name }} ({{ $a->unique_no }})</option>
                    @endforeach
                </select>
            </div>
        </div>
        <div class="col-md-4">
            <div class="form-group">
                <label>Charged To (Debit):<span class="text-danger">*</span></label>
                <input type="text" class="form-control ip-expense-account" readonly placeholder="Select insurance company">
                <small class="text-muted ip-expense-hint">From Insurance &gt; Setup &gt; Insurance Companies.</small>
            </div>
        </div>
    </div>

    {{-- Premium installments --}}
    <div class="row form-mar">
        <div class="col-md-12">
            <div class="d-flex justify-content-between align-items-center mb-1 border-top pt-1">
                <h6 class="mb-0">Premium Installments<span class="text-danger">*</span></h6>
                <div class="d-flex align-items-center">
                    <label class="mb-0 mr-1">No. of Installments:</label>
                    <select class="form-control form-control-sm ip-inst-count" style="width: 80px;"></select>
                    <button type="button" class="btn btn-sm btn-outline-primary ml-1 ip-inst-split" title="Divide net premium equally">
                        Split Equally
                    </button>
                </div>
            </div>
            <table class="table table-sm table-bordered mb-0">
                <thead>
                    <tr>
                        <th style="width: 60px;">#</th>
                        <th>Due Date</th>
                        <th class="text-right">Amount</th>
                        <th>Payment Voucher</th>
                    </tr>
                </thead>
                <tbody class="ip-installments"></tbody>
                <tfoot>
                    <tr>
                        <th colspan="2">Total <small class="ip-inst-diff text-danger ml-1"></small></th>
                        <th class="text-right ip-inst-total">0.00</th>
                        <th></th>
                    </tr>
                </tfoot>
            </table>
            <small class="text-muted">Max 4 installments per policy year. Total must be equal to net premium.
                A pending payment voucher is created on each due date when the policy is saved; approve it from Payment Vouchers when paid.
                Installments with an approved voucher cannot be changed.</small>
        </div>
    </div>

    <template class="ip-item-template">
        @include('management.finance.insurance_policy._item_row', ['index' => '__INDEX__', 'item' => null])
    </template>
</div>

<script>
    $(document).ready(function() {
        const $wrap = $('.insurance-policy-form').last();
        const $list = $wrap.find('.ip-items');
        const template = $wrap.find('.ip-item-template').html();
        let nextIndex = {{ $items->count() }};
        const savedInstallments = @json($savedInstallments);
        const $inst = $wrap.find('.ip-installments');
        let netPremium = 0;
        // Amounts follow the net premium until the user types one
        let instTouched = savedInstallments.length > 0;

        $wrap.find('.select2').select2();

        // Paid from list follows the voucher type
        const $payAcc = $wrap.find('.ip-pay-account');
        const payOptions = $payAcc.find('option[data-type]').clone();
        function filterPayAccounts() {
            const type = $wrap.find('.ip-voucher-type').val();
            const current = $payAcc.val();
            $payAcc.find('option[data-type]').remove();
            payOptions.filter(`[data-type="${type}"]`).clone().appendTo($payAcc);
            $payAcc.val($payAcc.find(`option[value="${current}"]`).length ? current : '').trigger('change.select2');
        }
        $wrap.on('change', '.ip-voucher-type', filterPayAccounts);
        filterPayAccounts();

        // Debit account is the expense account set on the insurance company
        function showExpenseAccount() {
            const $opt = $wrap.find('select[name="vendor_id"] :selected');
            const account = $opt.val() ? ($opt.data('expense') || '') : '';
            $wrap.find('.ip-expense-account').val(account);
            $wrap.find('.ip-expense-hint')
                .toggleClass('text-danger', !!$opt.val() && !account)
                .toggleClass('text-muted', !$opt.val() || !!account)
                .html($opt.val() && !account
                    ? 'Expense account is not set for this company. Set it in Insurance &gt; Setup &gt; Insurance Companies.'
                    : 'From Insurance &gt; Setup &gt; Insurance Companies.');
        }
        $wrap.on('change', 'select[name="vendor_id"]', showExpenseAccount);
        showExpenseAccount();

        $wrap.on('change', '.ip-request', function() {
            const url = '{{ route('insurance-policy.create') }}' + ($(this).val() ? '?request_id=' + $(this).val() : '');
            openModal(document.createElement('span'), url, 'Create Policy', false, '80%');
        });

        const num = (v) => parseFloat(v) || 0;
        const fmt = (n) => Number(n || 0).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        function marketOf($row) {
            const saved = $row.find('.ip-market').data('saved');
            // Saved lines keep the value used at that time
            if (saved !== '' && saved !== undefined && $row.data('asset-loaded') === $row.find('.ip-asset').val()) {
                return num(saved);
            }
            return num($row.find('.ip-asset :selected').data('market'));
        }

        function recalc() {
            let market = 0, sum = 0, gross = 0;
            $list.find('.ip-item-row').each(function(i) {
                const $r = $(this);
                const m = marketOf($r);
                const s = num($r.find('.ip-sum').val());
                const p = Math.round(s * num($r.find('.ip-rate').val())) / 100;
                $r.find('.ip-no').text(i + 1);
                $r.find('.ip-market').text(fmt(m));
                $r.find('.ip-premium').text(fmt(p));
                // Flag under insurance
                $r.find('.ip-sum').toggleClass('border-warning', s > 0 && m > 0 && s < m);
                market += m; sum += s; gross += p;
            });
            // % given: amount follows the gross premium and is read only
            let charges = 0;
            $wrap.find('.ip-charge-row').each(function() {
                const rate = $(this).find('.ip-charge-rate').val();
                const $amt = $(this).find('.ip-charge');
                if (rate !== '') {
                    $amt.val((Math.round(gross * num(rate)) / 100).toFixed(2)).prop('readonly', true);
                } else {
                    $amt.prop('readonly', false);
                }
                charges += num($amt.val());
            });

            $wrap.find('.ip-total-market').text(fmt(market));
            $wrap.find('.ip-total-sum').text(fmt(sum));
            $wrap.find('.ip-total-premium, .ip-gross').text(fmt(gross));
            netPremium = Math.round((gross + charges) * 100) / 100;
            $wrap.find('.ip-net').text(fmt(netPremium));
            if (!instTouched) splitEqually();
            instTotal();
            $list.find('.ip-remove').toggle($list.find('.ip-item-row').length > 1);
        }

        function addRow() {
            $list.append(template.replace(/__INDEX__/g, nextIndex++));
            recalc();
        }

        // Remember which asset each saved line was loaded with
        $list.find('.ip-item-row').each(function() {
            $(this).data('asset-loaded', $(this).find('.ip-asset').val());
        });

        $wrap.on('click', '.ip-add', addRow);
        $wrap.on('click', '.ip-remove', function() {
            $(this).closest('.ip-item-row').remove();
            recalc();
        });
        $wrap.on('change', '.ip-asset', function() {
            const $r = $(this).closest('.ip-item-row');
            $r.find('.ip-sum').val(num($(this).find(':selected').data('market')) || '');
            recalc();
        });
        $wrap.on('input', '.ip-sum, .ip-rate, .ip-charge, .ip-charge-rate', recalc);

        // ---- Installments ----
        function maxInstallments() {
            const from = new Date($wrap.find('.ip-from').val());
            const to = new Date($wrap.find('.ip-to').val());
            if (isNaN(from) || isNaN(to) || to < from) return 4;
            to.setDate(to.getDate() + 1);
            const months = (to.getFullYear() - from.getFullYear()) * 12 + (to.getMonth() - from.getMonth())
                + (to.getDate() >= from.getDate() ? 0 : -1);
            return 4 * Math.max(1, Math.ceil(months / 12));
        }

        function fillCountOptions() {
            const $c = $wrap.find('.ip-inst-count');
            const current = parseInt($c.val()) || $inst.find('tr').length || 1;
            const max = maxInstallments();
            $c.empty();
            for (let i = 1; i <= max; i++) $c.append($('<option>', { value: i, text: i }));
            $c.val(Math.min(current, max));
        }

        function voucherCell(i) {
            const s = savedInstallments[i];
            if (!s || !s.pv) return '<span class="text-muted">On due date</span>';
            const cls = { approved: 'success', rejected: 'danger' }[s.pv_status] || 'warning';
            return `${s.pv} <span class="badge badge-${cls}">${s.pv_status}</span>`;
        }

        function instRow(i, date, amount) {
            return `<tr>
                <td class="ip-inst-no">${i + 1}</td>
                <td><input type="date" name="installments[${i}][due_date]" class="form-control form-control-sm" value="${date || ''}"></td>
                <td><input type="number" name="installments[${i}][amount]" class="form-control form-control-sm text-right ip-inst-amount"
                    step="0.01" min="0" value="${amount !== undefined && amount !== '' ? amount : ''}"></td>
                <td>${voucherCell(i)}</td>
            </tr>`;
        }

        // Default due dates: spread evenly over the first policy year
        function defaultDate(i, count) {
            const from = new Date($wrap.find('.ip-from').val());
            if (isNaN(from)) return '';
            const d = new Date(from);
            d.setMonth(d.getMonth() + Math.floor(i * 12 / Math.max(count, 1)));
            return d.toISOString().slice(0, 10);
        }

        // Keep typed values, add or drop rows to match the count
        function buildInstallments(count) {
            const rows = [];
            $inst.find('tr').each(function() {
                rows.push({ date: $(this).find('input[type=date]').val(), amount: $(this).find('.ip-inst-amount').val() });
            });
            $inst.empty();
            for (let i = 0; i < count; i++) {
                const r = rows[i] || { date: defaultDate(i, count), amount: '' };
                $inst.append(instRow(i, r.date, r.amount));
            }
            instTotal();
        }

        function splitEqually() {
            const $amounts = $inst.find('.ip-inst-amount');
            const n = $amounts.length;
            if (!n) return;
            const each = Math.floor(netPremium / n * 100) / 100;
            $amounts.each(function(i) {
                // Last one takes the rounding difference
                $(this).val(i === n - 1 ? (Math.round((netPremium - each * (n - 1)) * 100) / 100).toFixed(2) : each.toFixed(2));
            });
            instTotal();
        }

        function instTotal() {
            let total = 0;
            $inst.find('.ip-inst-amount').each(function() { total += num($(this).val()); });
            total = Math.round(total * 100) / 100;
            $wrap.find('.ip-inst-total').text(fmt(total));
            const diff = Math.round((netPremium - total) * 100) / 100;
            $wrap.find('.ip-inst-diff').text(diff !== 0 && $inst.find('tr').length ? 'Difference: ' + fmt(diff) : '');
        }

        $wrap.on('change', '.ip-inst-count', function() {
            buildInstallments(parseInt($(this).val()));
            instTouched = false;
            splitEqually();
        });
        $wrap.on('click', '.ip-inst-split', splitEqually);
        $wrap.on('input', '.ip-inst-amount', function() {
            instTouched = true;
            instTotal();
        });
        $wrap.on('change', '.ip-from, .ip-to', function() {
            fillCountOptions();
            buildInstallments(parseInt($wrap.find('.ip-inst-count').val()));
            if (!instTouched) splitEqually();
        });

        savedInstallments.forEach((r, i) => $inst.append(instRow(i, r.due_date, r.amount)));
        fillCountOptions();
        if (!savedInstallments.length) buildInstallments(1);

        if ($list.find('.ip-item-row').length === 0) addRow();
        recalc();
    });
</script>

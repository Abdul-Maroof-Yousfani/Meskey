{{-- Bank & Payment Deposit rows (Sales jaisa). $banks, $deposits (saved, edit), $isLocked --}}
@php
    $deposits = collect($deposits ?? []);
    $isLocked = $isLocked ?? false;
@endphp
<div class="col-md-12 mt-2 mb-2">
    <div class="d-flex justify-content-between align-items-center mb-1">
        <label class="form-label font-weight-bold mb-0">Bank & Payment Deposit <span class="text-danger">*</span></label>
        @if(!$isLocked)
        <button type="button" class="btn btn-primary btn-sm" id="addDepositBtn">
            <i class="ft-plus"></i> Add
        </button>
        @endif
    </div>
    <div id="depositContainer">
        @forelse($deposits as $index => $deposit)
            <div class="row deposit-row align-items-center mb-2">
                <div class="col-md-4">
                    <input type="hidden" name="deposits[{{ $index }}][id]" value="{{ $deposit->id }}">
                    <div class="form-group mb-0">
                        <label class="form-label">Bank <span class="text-danger">*</span></label>
                        <select name="deposits[{{ $index }}][bank_id]" class="form-control select2 deposit-bank" style="width: 100%" required>
                            <option value="">Select Bank</option>
                            @foreach ($banks as $bank)
                                <option value="{{ $bank->id }}" {{ $deposit->bank_id == $bank->id ? 'selected' : '' }}>{{ $bank->bank_name }} - {{ $bank->account_no }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-0">
                        <label class="form-label">Payment Deposit <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control deposit-amount" name="deposits[{{ $index }}][payment_deposit]" value="{{ $deposit->payment_deposit }}" required placeholder="Enter amount">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label class="form-label">Attachment</label>
                        <input type="file" class="form-control" name="deposits[{{ $index }}][attachment]">
                        @if($deposit->attachment)
                            <small class="mt-1 d-block"><a href="{{ asset($deposit->attachment) }}" target="_blank">View Current Attachment</a></small>
                        @endif
                    </div>
                </div>
                <div class="col-md-1 text-center" style="padding-top: 24px;">
                    <button type="button" class="btn btn-danger btn-sm remove-deposit-btn {{ $isLocked || $deposits->count() <= 1 ? 'd-none' : '' }}" title="Remove Row">
                        <i class="ft-trash-2"></i>
                    </button>
                </div>
            </div>
        @empty
            <div class="row deposit-row align-items-center mb-2">
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label class="form-label">Bank <span class="text-danger">*</span></label>
                        <select name="deposits[0][bank_id]" class="form-control select2 deposit-bank" style="width: 100%" required>
                            <option value="">Select Bank</option>
                            @foreach ($banks as $bank)
                                <option value="{{ $bank->id }}">{{ $bank->bank_name }} - {{ $bank->account_no }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="form-group mb-0">
                        <label class="form-label">Payment Deposit <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" class="form-control deposit-amount" name="deposits[0][payment_deposit]" required placeholder="Enter amount">
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="form-group mb-0">
                        <label class="form-label">Attachment</label>
                        <input type="file" class="form-control" name="deposits[0][attachment]">
                    </div>
                </div>
                <div class="col-md-1 text-center" style="padding-top: 24px;">
                    <button type="button" class="btn btn-danger btn-sm remove-deposit-btn d-none" title="Remove Row">
                        <i class="ft-trash-2"></i>
                    </button>
                </div>
            </div>
        @endforelse
    </div>
</div>

<div class="col-md-6">
    <div class="form-group">
        <label class="form-label">Total Payment Deposit</label>
        <input type="text" class="form-control" id="total_payment_deposit_display" readonly value="0.00" style="background-color: #f8f9fa; font-weight: bold;">
    </div>
</div>
<div class="col-md-6">
    <div class="form-group">
        <label class="form-label">Currency <small class="text-muted">(from Export Order of the Form-E)</small></label>
        <input type="text" class="form-control" id="pi_currency_display" readonly value="{{ $currency ?? '' }}"
            placeholder="Select Form-E" style="background-color: #f8f9fa; font-weight: bold;">
        <small class="text-danger d-none" id="pi_currency_warning">Selected Form-E have different currencies. Please select Form-E of one currency.</small>
    </div>
</div>

<script>
    $(document).ready(function() {
        let depositIndex = {{ max(1, $deposits->count()) }};
        const bankOptions = `<option value="">Select Bank</option>@foreach ($banks as $bank)<option value="{{ $bank->id }}">{{ $bank->bank_name }} - {{ $bank->account_no }}</option>@endforeach`;

        $('#addDepositBtn').on('click', function() {
            let $row = $(`
                <div class="row deposit-row align-items-center mb-2">
                    <div class="col-md-4">
                        <div class="form-group mb-0">
                            <label class="form-label">Bank <span class="text-danger">*</span></label>
                            <select name="deposits[${depositIndex}][bank_id]" class="form-control select2 deposit-bank" style="width: 100%" required>${bankOptions}</select>
                        </div>
                    </div>
                    <div class="col-md-3">
                        <div class="form-group mb-0">
                            <label class="form-label">Payment Deposit <span class="text-danger">*</span></label>
                            <input type="number" step="0.01" class="form-control deposit-amount" name="deposits[${depositIndex}][payment_deposit]" required placeholder="Enter amount">
                        </div>
                    </div>
                    <div class="col-md-4">
                        <div class="form-group mb-0">
                            <label class="form-label">Attachment</label>
                            <input type="file" class="form-control" name="deposits[${depositIndex}][attachment]">
                        </div>
                    </div>
                    <div class="col-md-1 text-center" style="padding-top: 24px;">
                        <button type="button" class="btn btn-danger btn-sm remove-deposit-btn" title="Remove Row">
                            <i class="ft-trash-2"></i>
                        </button>
                    </div>
                </div>
            `);
            $('#depositContainer').append($row);
            $row.find('.select2').select2({ width: '100%' });
            depositIndex++;
            updateRemoveButtons();
            calculateTotal();
        });

        $('#depositContainer').on('click', '.remove-deposit-btn', function() {
            $(this).closest('.deposit-row').remove();
            updateRemoveButtons();
            calculateTotal();
        });

        $('#depositContainer').on('input', '.deposit-amount', calculateTotal);

        function updateRemoveButtons() {
            let rows = $('#depositContainer .deposit-row');
            rows.find('.remove-deposit-btn').toggleClass('d-none', rows.length <= 1);
        }

        function calculateTotal() {
            let total = 0;
            $('#depositContainer .deposit-amount').each(function() {
                total += parseFloat($(this).val()) || 0;
            });
            $('#total_payment_deposit_display').val(total.toFixed(2));
        }

        calculateTotal();

        // Currency: selected Form-E ke Export Order wali (option ka data-currency)
        function updateCurrency() {
            const codes = [];
            $('#form_e_ids option:selected').each(function() {
                const code = $(this).attr('data-currency') || '';
                if (!codes.includes(code)) codes.push(code);
            });
            $('#pi_currency_display').val(codes.map(c => c || 'No currency').join(', '));
            $('#pi_currency_warning').toggleClass('d-none', codes.length <= 1);
        }
        $('#form_e_ids').on('change', updateCurrency);
        updateCurrency();

        // Bank: selected Form-E ke Export Order ka Beneficiary Bank (option ka data-bank-id).
        // Sirf khali rows ya pehle auto-select hui rows bharti hain; user ka chuna hua bank nahi badalta.
        let autoSettingBank = false;

        function formEBankId() {
            let bankId = '';
            $('#form_e_ids option:selected').each(function() {
                const id = $(this).attr('data-bank-id') || '';
                if (id && !bankId) bankId = id;
            });
            return bankId;
        }

        function autoSelectBank() {
            const bankId = formEBankId();

            $('#depositContainer .deposit-bank').each(function() {
                const $select = $(this);
                if ($select.prop('disabled') || ($select.val() && !$select.data('auto-bank'))) return;
                if (bankId && !$select.find('option[value="' + bankId + '"]').length) return; // inactive bank

                autoSettingBank = true;
                $select.val(bankId).trigger('change');
                autoSettingBank = false;
                $select.data('auto-bank', !!bankId);
            });
        }

        $('#depositContainer').on('change', '.deposit-bank', function() {
            if (!autoSettingBank) $(this).removeData('auto-bank');
        });
        $('#form_e_ids').on('change', autoSelectBank);
        $('#addDepositBtn').on('click', autoSelectBank); // naye row me bhi wahi bank
    });
</script>

{{-- Loan type dropdown that shows only the types of the bank selected in $bankSelector.
     $record: loan request / disbursement being edited, null on create --}}
<select name="loan_type_id" class="form-control select2 loan-type-select">
    <option value="">Select Loan Type</option>
    @foreach ($loanTypes as $type)
        @php $isSaved = ($record->loan_type_id ?? null) == $type->id; @endphp
        {{-- Saved type stays available with its saved bank, even if it is not linked to that bank --}}
        <option value="{{ $type->id }}" data-banks="{{ $type->banks->pluck('master_bank_id')->implode(',') }}"
            data-currency="{{ $type->currency }}" data-saved-bank="{{ $isSaved ? $record->master_bank_id : '' }}" {{ $isSaved ? 'selected' : '' }}>{{ $type->name }}</option>
    @endforeach
</select>
<small class="text-danger loan-type-empty" style="display: none;">
    No loan type is linked to this bank. Add the bank in Loan &gt; Setup &gt; Loan Types.
</small>

<script>
    $(document).ready(function() {
        const $type = $('.loan-type-select').last();
        const $bank = $type.closest('form').find('{{ $bankSelector }}');
        const $types = $type.find('option[value!=""]').clone();

        function showBankTypes() {
            const bankId = $bank.val();
            const current = $type.val();
            const $match = $types.filter(function() {
                return bankId && ($(this).attr('data-banks').split(',').includes(bankId) || $(this).attr('data-saved-bank') === bankId);
            });

            $type.find('option[value!=""]').remove();
            $type.append($match.clone());
            $type.val($match.is('[value="' + current + '"]') ? current : '').trigger('change');
            $type.siblings('.loan-type-empty').toggle(!!bankId && !$match.length);
        }

        $bank.on('change', showBankTypes);
        showBankTypes();
    });
</script>

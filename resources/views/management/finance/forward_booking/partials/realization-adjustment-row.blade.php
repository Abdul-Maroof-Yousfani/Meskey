{{-- E-Form options are filled by JS from the E-Forms selected in Payment Detail. --}}
<tr class="fb-adjustment-row">
    <td class="fb-adj-no align-middle"></td>
    <td>
        <select class="form-control fb-adj-eform" data-selected="{{ $adjustment['eform_id'] ?? '' }}" required>
            <option value="">Select E-Form</option>
        </select>
    </td>
    <td>
        <select class="form-control fb-adj-bank" required>
            <option value="">Select bank account</option>
            @foreach ($banks as $bank)
                <option value="{{ $bank->id }}" {{ (int) ($adjustment['bank_id'] ?? 0) === $bank->id ? 'selected' : '' }}>
                    {{ $bank->bank_name }}{{ $bank->branch ? ' - '.$bank->branch : '' }}{{ $bank->account_no ? ' ('.$bank->account_no.')' : '' }}
                </option>
            @endforeach
        </select>
    </td>
    <td>
        <select class="form-control fb-adj-currency" required>
            <option value="">Select</option>
            @foreach ($currencies as $currency)
                @php $currencyValue = $currency->currency_code ?: $currency->currency_name; @endphp
                <option value="{{ $currencyValue }}" {{ ($adjustment['currency'] ?? '') === $currencyValue ? 'selected' : '' }}>{{ $currencyValue }}</option>
            @endforeach
        </select>
    </td>
    <td><input type="number" class="form-control fb-adj-amount" min="0.01" step="0.01" value="{{ $adjustment['amount'] ?? '' }}" placeholder="0.00" required></td>
    <td><input type="text" class="form-control fb-adj-detail" value="{{ $adjustment['detail'] ?? '' }}" maxlength="255" placeholder="e.g. Agent commission, retention account"></td>
    <td class="text-center align-middle">
        <button type="button" class="btn btn-sm btn-outline-danger fb-remove-adjustment" title="Remove adjustment"><i class="ft-trash-2"></i></button>
    </td>
</tr>

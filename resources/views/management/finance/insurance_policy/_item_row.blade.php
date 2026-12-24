<tr class="ip-item-row">
    <td class="ip-no">1</td>
    <td style="min-width: 260px;">
        <select name="items[{{ $index }}][insurance_asset_id]" class="form-control ip-asset">
            <option value="">Select Asset</option>
            @foreach ($assets as $a)
                <option value="{{ $a->id }}" data-market="{{ $a->market_value }}"
                    {{ ($item->insurance_asset_id ?? null) == $a->id ? 'selected' : '' }}>
                    {{ $a->asset_code }} - {{ $a->name }}{{ $a->location ? ' (' . $a->location->name . ')' : '' }}
                </option>
            @endforeach
        </select>
    </td>
    <td class="text-right ip-market" data-saved="{{ $item->market_value ?? '' }}">0.00</td>
    <td>
        <input type="number" name="items[{{ $index }}][sum_insured]" class="form-control text-right ip-sum"
            step="0.01" min="0" value="{{ $item->sum_insured ?? '' }}" />
    </td>
    <td style="width: 110px;">
        <input type="number" name="items[{{ $index }}][rate]" class="form-control text-right ip-rate"
            step="0.0001" min="0" max="100" value="{{ isset($item) ? (float) $item->rate : '' }}" />
    </td>
    <td class="text-right ip-premium">0.00</td>
    <td>
        <button type="button" class="btn btn-sm btn-outline-danger ip-remove" title="Remove"><i class="ft-x"></i></button>
    </td>
</tr>

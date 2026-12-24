<tr class="ir-item-row">
    <td class="ir-no">1</td>
    <td style="min-width: 260px;">
        <select name="items[{{ $index }}][insurance_asset_id]" class="form-control ir-asset">
            <option value="">Select Asset</option>
            @foreach ($assets as $a)
                <option value="{{ $a->id }}" data-market="{{ $a->market_value }}"
                    {{ ($item->insurance_asset_id ?? null) == $a->id ? 'selected' : '' }}>
                    {{ $a->asset_code }} - {{ $a->name }}{{ $a->location ? ' (' . $a->location->name . ')' : '' }}
                </option>
            @endforeach
        </select>
    </td>
    <td class="text-right ir-market">0.00</td>
    <td>
        <input type="number" name="items[{{ $index }}][sum_insured]" class="form-control text-right ir-sum"
            step="0.01" min="0" value="{{ $item->sum_insured ?? '' }}" />
    </td>
    <td>
        <button type="button" class="btn btn-sm btn-outline-danger ir-remove" title="Remove"><i class="ft-x"></i></button>
    </td>
</tr>

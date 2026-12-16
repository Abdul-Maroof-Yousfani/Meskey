{{-- Inspection company rates: one rate per main (parent) commodity, PKR, once on every Export DO.
     $rates = saved rates (edit), $commodities = parent products --}}
@php
    $rateRows = collect($rates ?? []);
    $commodityOptions = collect($commodities ?? [])->map(fn ($c) => ['id' => $c->id, 'name' => $c->name])->values();
@endphp
<div class="col-12">
    <h6 class="header-heading-sepration">
        Commodity Wise Rates
        <button type="button" class="btn btn-sm btn-primary float-right" id="addInspectionRateBtn">
            <i class="ft-plus"></i> Add More
        </button>
    </h6>
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0" id="inspectionRatesTable">
            <thead class="thead-light">
                <tr>
                    <th style="width: 60%">Commodity *</th>
                    <th style="width: 32%">Rate (PKR) *</th>
                    <th style="width: 8%" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody id="inspectionRatesList">
                @forelse ($rateRows as $index => $rate)
                    <tr class="inspection-rate-row">
                        <td>
                            <input type="hidden" name="rates[{{ $index }}][id]" value="{{ $rate->id }}">
                            <select name="rates[{{ $index }}][product_id]" class="form-control form-control-sm rate-commodity">
                                <option value="">-- Select Commodity --</option>
                                @foreach ($commodities as $commodity)
                                    <option value="{{ $commodity->id }}" {{ (int) $rate->product_id === (int) $commodity->id ? 'selected' : '' }}>{{ $commodity->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="number" name="rates[{{ $index }}][rate]" class="form-control form-control-sm"
                                step="0.01" min="0" placeholder="Rate" value="{{ $rate->rate }}">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger remove-inspection-rate"><i class="ft-trash-2"></i></button>
                        </td>
                    </tr>
                @empty
                    <tr class="inspection-rate-row">
                        <td>
                            <input type="hidden" name="rates[0][id]" value="">
                            <select name="rates[0][product_id]" class="form-control form-control-sm rate-commodity">
                                <option value="">-- Select Commodity --</option>
                                @foreach ($commodities as $commodity)
                                    <option value="{{ $commodity->id }}">{{ $commodity->name }}</option>
                                @endforeach
                            </select>
                        </td>
                        <td>
                            <input type="number" name="rates[0][rate]" class="form-control form-control-sm"
                                step="0.01" min="0" placeholder="Rate">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger remove-inspection-rate"><i class="ft-trash-2"></i></button>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <small class="text-muted">The rate of the Export DO's commodity (main commodity of its product) is accrued once on DO approval. One row per commodity; a fully empty row is ignored.</small>
</div>

<script>
    $(function() {
        let rateIndex = {{ max(1, $rateRows->count()) }};
        const commodities = @json($commodityOptions);

        function escapeHtml(text) {
            return $('<div>').text(text).html();
        }

        function rateRowHtml(index) {
            const options = commodities.map(c => `<option value="${c.id}">${escapeHtml(c.name)}</option>`).join('');
            return `
                <tr class="inspection-rate-row">
                    <td>
                        <input type="hidden" name="rates[${index}][id]" value="">
                        <select name="rates[${index}][product_id]" class="form-control form-control-sm rate-commodity">
                            <option value="">-- Select Commodity --</option>${options}
                        </select>
                    </td>
                    <td><input type="number" name="rates[${index}][rate]" class="form-control form-control-sm" step="0.01" min="0" placeholder="Rate"></td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-inspection-rate"><i class="ft-trash-2"></i></button></td>
                </tr>`;
        }

        $('#addInspectionRateBtn').on('click', function() {
            $('#inspectionRatesList').append(rateRowHtml(rateIndex++));
        });

        $('#inspectionRatesList').on('click', '.remove-inspection-rate', function() {
            $(this).closest('tr').remove();
            // Aakhri row hati to ek khali row rakh do
            if (!$('#inspectionRatesList tr').length) {
                $('#inspectionRatesList').append(rateRowHtml(rateIndex++));
            }
        });
    });
</script>

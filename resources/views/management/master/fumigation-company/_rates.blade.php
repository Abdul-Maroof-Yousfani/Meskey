{{-- Fumigation company rates: date range (start - end) wise rate, multiple rows. $rates = saved rates (edit) --}}
@php
    $rateRows = collect($rates ?? []);
@endphp
<div class="col-12">
    <h6 class="header-heading-sepration">
        Rates
        <button type="button" class="btn btn-sm btn-primary float-right" id="addFumigationRateBtn">
            <i class="ft-plus"></i> Add More
        </button>
    </h6>
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0" id="fumigationRatesTable">
            <thead class="thead-light">
                <tr>
                    <th style="width: 32%">Start Date *</th>
                    <th style="width: 32%">End Date *</th>
                    <th style="width: 28%">Rate *</th>
                    <th style="width: 8%" class="text-center">Action</th>
                </tr>
            </thead>
            <tbody id="fumigationRatesList">
                @forelse ($rateRows as $index => $rate)
                    <tr class="fumigation-rate-row">
                        <td>
                            <input type="hidden" name="rates[{{ $index }}][id]" value="{{ $rate->id }}">
                            <input type="date" name="rates[{{ $index }}][start_date]" class="form-control form-control-sm rate-start"
                                value="{{ optional($rate->start_date)->format('Y-m-d') }}">
                        </td>
                        <td>
                            <input type="date" name="rates[{{ $index }}][end_date]" class="form-control form-control-sm rate-end"
                                value="{{ optional($rate->end_date)->format('Y-m-d') }}">
                        </td>
                        <td>
                            <input type="number" name="rates[{{ $index }}][rate]" class="form-control form-control-sm"
                                step="0.01" min="0" placeholder="Rate" value="{{ $rate->rate }}">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger remove-fumigation-rate"><i class="ft-trash-2"></i></button>
                        </td>
                    </tr>
                @empty
                    <tr class="fumigation-rate-row">
                        <td>
                            <input type="hidden" name="rates[0][id]" value="">
                            <input type="date" name="rates[0][start_date]" class="form-control form-control-sm rate-start">
                        </td>
                        <td>
                            <input type="date" name="rates[0][end_date]" class="form-control form-control-sm rate-end">
                        </td>
                        <td>
                            <input type="number" name="rates[0][rate]" class="form-control form-control-sm"
                                step="0.01" min="0" placeholder="Rate">
                        </td>
                        <td class="text-center">
                            <button type="button" class="btn btn-sm btn-danger remove-fumigation-rate"><i class="ft-trash-2"></i></button>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <small class="text-muted">Dates of two rates must not overlap. A fully empty row is ignored.</small>
</div>

<script>
    $(function() {
        let rateIndex = {{ max(1, $rateRows->count()) }};

        function rateRowHtml(index) {
            return `
                <tr class="fumigation-rate-row">
                    <td>
                        <input type="hidden" name="rates[${index}][id]" value="">
                        <input type="date" name="rates[${index}][start_date]" class="form-control form-control-sm rate-start">
                    </td>
                    <td><input type="date" name="rates[${index}][end_date]" class="form-control form-control-sm rate-end"></td>
                    <td><input type="number" name="rates[${index}][rate]" class="form-control form-control-sm" step="0.01" min="0" placeholder="Rate"></td>
                    <td class="text-center"><button type="button" class="btn btn-sm btn-danger remove-fumigation-rate"><i class="ft-trash-2"></i></button></td>
                </tr>`;
        }

        $('#addFumigationRateBtn').on('click', function() {
            // Nayi row ki start date = pichli row ki end date ke agle din (sirf suggestion, badal sakte hain)
            const lastEnd = $('#fumigationRatesList .rate-end').last().val();
            $('#fumigationRatesList').append(rateRowHtml(rateIndex++));
            if (lastEnd) {
                const next = new Date(lastEnd + 'T00:00:00');
                next.setDate(next.getDate() + 1);
                const pad = n => String(n).padStart(2, '0');
                $('#fumigationRatesList .rate-start').last()
                    .val(next.getFullYear() + '-' + pad(next.getMonth() + 1) + '-' + pad(next.getDate()));
            }
        });

        $('#fumigationRatesList').on('click', '.remove-fumigation-rate', function() {
            $(this).closest('tr').remove();
            // Aakhri row hati to ek khali row rakh do
            if (!$('#fumigationRatesList tr').length) {
                $('#fumigationRatesList').append(rateRowHtml(rateIndex++));
            }
        });

        // End date, start date se pehle select na ho
        $('#fumigationRatesList').on('change', '.rate-start', function() {
            $(this).closest('tr').find('.rate-end').attr('min', $(this).val() || null);
        });
        $('#fumigationRatesList .rate-start').trigger('change');
    });
</script>

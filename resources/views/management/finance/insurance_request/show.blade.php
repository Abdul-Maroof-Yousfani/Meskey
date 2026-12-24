<div class="row form-mar">
    @foreach ([
        'Request No' => $insRequest->request_no,
        'Request Date' => $insRequest->request_date->format('d-m-Y'),
        'Insurance Type' => $insRequest->type->name ?? '-',
        'Insurance Company' => $insRequest->insurer->name ?? '-',
        'Bank (Loss Payee)' => $insRequest->bank->name ?? '-',
        'City' => $insRequest->city->name ?? '-',
        'NTN No' => $insRequest->ntn_no ?: '-',
        'STRN No' => $insRequest->strn_no ?: '-',
        'Cover Period' => $insRequest->period_from
            ? $insRequest->period_from->format('d-m-Y') . ' to ' . optional($insRequest->period_to)->format('d-m-Y')
            : '-',
        'Renewal Of' => $insRequest->renewedFrom->policy_no ?? '-',
        'Policy' => $insRequest->policy->policy_no ?? 'Not created yet',
    ] as $label => $value)
        <div class="col-md-4">
            <div class="form-group">
                <label>{{ $label }}:</label>
                <input type="text" class="form-control" value="{{ $value }}" disabled>
            </div>
        </div>
    @endforeach

    <div class="col-md-12">
        <div class="form-group">
            <label>Address:</label>
            <textarea class="form-control" rows="2" disabled>{{ $insRequest->address }}</textarea>
        </div>
    </div>

    <div class="col-md-12">
        <h6 class="mb-1">Assets to Insure</h6>
        <table class="table table-sm table-bordered mb-0">
            <thead>
                <tr><th>#</th><th>Asset</th><th>Location</th><th class="text-right">Market Value</th><th class="text-right">Sum Insured</th></tr>
            </thead>
            <tbody>
                @foreach ($insRequest->items as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $item->asset->asset_code }} - {{ $item->asset->name }}</td>
                        <td>{{ $item->asset->location->name ?? '-' }}</td>
                        <td class="text-right">{{ number_format($item->market_value, 2) }}</td>
                        <td class="text-right">{{ number_format($item->sum_insured, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Total</th>
                    <th class="text-right">{{ number_format($insRequest->items->sum('market_value'), 2) }}</th>
                    <th class="text-right">{{ number_format($insRequest->sum_insured, 2) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>
    <div class="col-md-12 mt-1">
        <label>Remarks:</label>
        <p>{{ $insRequest->remarks ?: '-' }}</p>
    </div>
</div>
@include('management.finance.insurance_shared._form_buttons')

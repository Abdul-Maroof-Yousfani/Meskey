<div class="row form-mar">
    @foreach ([
        'Asset Code' => $asset->asset_code,
        'Category' => $asset->category_label,
        'Asset Name' => $asset->name,
        'Location' => $asset->location->name ?? '-',
        'Registration / Serial No' => $asset->registration_no ?: '-',
        'Purchase Value' => $asset->purchase_value !== null ? number_format($asset->purchase_value, 2) : '-',
        'Market Value' => number_format($asset->market_value, 2),
        'Valuation Date' => optional($asset->valuation_date)->format('d-m-Y') ?? '-',
    ] as $label => $value)
        <div class="col-md-6">
            <div class="form-group">
                <label>{{ $label }}:</label>
                <input type="text" class="form-control" value="{{ $value }}" disabled>
            </div>
        </div>
    @endforeach
    @if ($asset->source_type)
        <div class="col-md-12"><small class="text-muted">Linked with existing {{ str_replace('_', ' ', $asset->source_type) }} record.</small></div>
    @endif

    <div class="col-md-12 mt-1">
        <h6 class="mb-1">Insurance History</h6>
        <table class="table table-sm table-bordered mb-0">
            <thead>
                <tr>
                    <th>Policy #</th>
                    <th>Type</th>
                    <th>Insurer</th>
                    <th>Period</th>
                    <th class="text-right">Sum Insured</th>
                    <th class="text-right">Premium</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($asset->policyItems->sortByDesc(fn ($i) => $i->policy->period_to) as $item)
                    <tr>
                        <td>{{ $item->policy->policy_no }}</td>
                        <td>{{ $item->policy->type->name ?? '-' }}</td>
                        <td>{{ $item->policy->insurer->name ?? '-' }}</td>
                        <td>{{ $item->policy->period_from->format('d-m-Y') }} to {{ $item->policy->period_to->format('d-m-Y') }}</td>
                        <td class="text-right">{{ number_format($item->sum_insured, 2) }}</td>
                        <td class="text-right">{{ number_format($item->premium, 2) }}</td>
                        <td>@include('management.finance.insurance_shared._status_badge', ['status' => $item->policy->cover_status])</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted">Not insured yet</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if ($asset->claims->isNotEmpty())
        <div class="col-md-12 mt-1">
            <h6 class="mb-1">Claims</h6>
            <table class="table table-sm table-bordered mb-0">
                <thead>
                    <tr><th>Claim #</th><th>Policy #</th><th>Incident</th><th class="text-right">Claimed</th><th class="text-right">Settled</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach ($asset->claims as $claim)
                        <tr>
                            <td>{{ $claim->claim_no }}</td>
                            <td>{{ $claim->policy->policy_no ?? '-' }}</td>
                            <td>{{ $claim->incident_date->format('d-m-Y') }}</td>
                            <td class="text-right">{{ number_format($claim->claim_amount, 2) }}</td>
                            <td class="text-right">{{ $claim->settled_amount !== null ? number_format($claim->settled_amount, 2) : '-' }}</td>
                            <td>@include('management.finance.insurance_shared._status_badge', ['status' => $claim->status])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
@include('management.finance.insurance_shared._form_buttons')

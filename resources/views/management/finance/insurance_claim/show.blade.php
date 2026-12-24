@php $amt = fn ($v) => $v !== null ? number_format($v, 2) : '-'; @endphp
<div class="row form-mar">
    @foreach ([
        'Claim No' => $claim->claim_no,
        'Policy' => ($claim->policy->policy_no ?? '-') . ' - ' . ($claim->policy->insurer->name ?? ''),
        'Insurance Type' => $claim->policy->type->name ?? '-',
        'Asset' => ($claim->asset->asset_code ?? '') . ' - ' . ($claim->asset->name ?? ''),
        'Incident Date' => $claim->incident_date->format('d-m-Y'),
        'Intimation Date' => $claim->intimation_date->format('d-m-Y'),
        'Claim Amount' => $amt($claim->claim_amount),
        'Insurer Claim Ref' => $claim->insurer_claim_ref ?: '-',
        'Surveyor' => $claim->surveyor_name ?: '-',
        'Survey Date' => optional($claim->survey_date)->format('d-m-Y') ?? '-',
        'Approved Amount' => $amt($claim->approved_amount),
        'Settled Amount' => $amt($claim->settled_amount),
        'Settlement Date' => optional($claim->settlement_date)->format('d-m-Y') ?? '-',
    ] as $label => $value)
        <div class="col-md-4">
            <div class="form-group">
                <label>{{ $label }}:</label>
                <input type="text" class="form-control" value="{{ $value }}" disabled>
            </div>
        </div>
    @endforeach
    <div class="col-md-12 mb-1">
        <label>Status:</label>
        @include('management.finance.insurance_shared._status_badge', ['status' => $claim->status])
    </div>
    <div class="col-md-12">
        <label>Loss Description:</label>
        <p>{{ $claim->loss_description }}</p>
        <label>Remarks:</label>
        <p>{{ $claim->remarks ?: '-' }}</p>
        <label>Documents:</label>
        <p>
            @if ($claim->attachment)
                <a href="{{ $claim->attachment_url }}" target="_blank">{{ $claim->attachment_name ?: 'View file' }}</a>
            @else
                -
            @endif
        </p>
    </div>
</div>
@include('management.finance.insurance_shared._form_buttons')

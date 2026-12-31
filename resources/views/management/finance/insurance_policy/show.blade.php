<div class="row form-mar">
    @foreach ([
        'Policy No' => $policy->policy_no,
        'Request No' => $policy->request->request_no ?? '-',
        'Cover Note No' => $policy->cover_note_no ?: '-',
        'Insurance Type' => $policy->type->name ?? '-',
        'Insurance Company' => $policy->insurer->name ?? '-',
        'Bank (Loss Payee)' => $policy->bank->name ?? '-',
        'City' => $policy->city->name ?? '-',
        'NTN No' => $policy->ntn_no ?: '-',
        'STRN No' => $policy->strn_no ?: '-',
        'Issue Date' => $policy->issue_date->format('d-m-Y'),
        'Period' => $policy->period_from->format('d-m-Y') . ' to ' . $policy->period_to->format('d-m-Y'),
        'Renewed From' => $policy->renewedFrom->policy_no ?? '-',
        'Renewed By' => $policy->renewal->policy_no ?? '-',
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
            <textarea class="form-control" rows="2" disabled>{{ $policy->address }}</textarea>
        </div>
    </div>
    <div class="col-md-12 mb-1">
        <label>Status:</label>
        @include('management.finance.insurance_shared._status_badge', ['status' => $policy->cover_status])
        @if ($policy->cover_status === 'expiring')
            <small class="text-warning">{{ $policy->days_left }} days left</small>
        @endif
    </div>

    <div class="col-md-12">
        <h6 class="mb-1">Assets Covered</h6>
        <table class="table table-sm table-bordered mb-0">
            <thead>
                <tr>
                    <th>#</th>
                    <th>Asset</th>
                    <th>Location</th>
                    <th class="text-right">Market Value</th>
                    <th class="text-right">Sum Insured</th>
                    <th class="text-right">Rate %</th>
                    <th class="text-right">Premium</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($policy->items as $i => $item)
                    <tr>
                        <td>{{ $i + 1 }}</td>
                        <td>{{ $item->asset->asset_code }} - {{ $item->asset->name }}</td>
                        <td>{{ $item->asset->location->name ?? '-' }}</td>
                        <td class="text-right">{{ number_format($item->market_value, 2) }}</td>
                        <td class="text-right">{{ number_format($item->sum_insured, 2) }}</td>
                        <td class="text-right">{{ (float) $item->rate }}</td>
                        <td class="text-right">{{ number_format($item->premium, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Total</th>
                    <th class="text-right">{{ number_format($policy->items->sum('market_value'), 2) }}</th>
                    <th class="text-right">{{ number_format($policy->sum_insured, 2) }}</th>
                    <th></th>
                    <th class="text-right">{{ number_format($policy->gross_premium, 2) }}</th>
                </tr>
            </tfoot>
        </table>
    </div>

    <div class="col-md-6 mt-2">
        <label>Remarks:</label>
        <p>{{ $policy->remarks ?: '-' }}</p>
        <label>Policy Document:</label>
        <p>
            @if ($policy->attachment)
                <a href="{{ $policy->attachment_url }}" target="_blank">{{ $policy->attachment_name ?: 'View file' }}</a>
            @else
                -
            @endif
        </p>
    </div>
    <div class="col-md-6 mt-2">
        <table class="table table-sm mb-0">
            <tr><th>Gross Premium</th><td class="text-right">{{ number_format($policy->gross_premium, 2) }}</td></tr>
            @foreach (\App\Models\Finance\InsurancePolicy::CHARGES as $field => $label)
                <tr>
                    <th>{{ $label }}
                        @if ($policy->{$field . '_rate'} !== null)
                            <small class="text-muted">({{ (float) $policy->{$field . '_rate'} }}%)</small>
                        @endif
                    </th>
                    <td class="text-right">{{ number_format($policy->$field, 2) }}</td>
                </tr>
            @endforeach
            <tr class="border-top"><th>Net Premium</th><th class="text-right">{{ number_format($policy->net_premium, 2) }}</th></tr>
        </table>
    </div>

    <div class="col-md-12 mt-2"><h6 class="mb-1 border-bottom pb-1">Policy Terms</h6></div>
    @foreach (\App\Models\Finance\InsurancePolicy::TERMS as $field => $label)
        <div class="col-md-6">
            <label>{{ $label }}:</label>
            <p style="white-space: pre-line;">{{ $policy->$field ?: '-' }}</p>
        </div>
    @endforeach

    <div class="col-md-12 mt-2">
        <h6 class="mb-1">Premium Installments</h6>
        <p class="mb-1">
            <strong>{{ \App\Models\Finance\InsurancePolicy::VOUCHER_TYPES[$policy->voucher_type] ?? '-' }}</strong>
            &nbsp;|&nbsp; Paid From: {{ $policy->paymentAccount->name ?? '-' }}
            &nbsp;|&nbsp; Charged To: {{ $policy->expenseAccount->name ?? '-' }}
        </p>
        <table class="table table-sm table-bordered mb-0">
            <thead>
                <tr><th>#</th><th>Due Date</th><th class="text-right">Amount</th><th>Payment Voucher</th></tr>
            </thead>
            <tbody>
                @forelse ($policy->installments as $inst)
                    <tr>
                        <td>{{ $inst->installment_no }}</td>
                        <td>{{ $inst->due_date->format('d-m-Y') }}</td>
                        <td class="text-right">{{ number_format($inst->amount, 2) }}</td>
                        <td>
                            @if ($pv = $inst->paymentVoucher)
                                @php $pvStatus = strtolower($pv->am_approval_status ?? 'pending'); @endphp
                                {{ $pv->unique_no }}
                                <span class="badge badge-{{ ['approved' => 'success', 'rejected' => 'danger'][$pvStatus] ?? 'warning' }}">{{ ucfirst($pvStatus) }}</span>
                            @elseif ($inst->due_date->isFuture())
                                <span class="badge badge-info">Scheduled</span>
                                <small class="text-muted">Created on {{ $inst->due_date->format('d-m-Y') }}</small>
                            @else
                                <span class="text-muted">-</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="text-center text-muted">No installments</td></tr>
                @endforelse
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="2">Total</th>
                    <th class="text-right">{{ number_format($policy->installments->sum('amount'), 2) }}</th>
                    <th></th>
                </tr>
            </tfoot>
        </table>
    </div>

    @if ($policy->claims->isNotEmpty())
        <div class="col-md-12 mt-2">
            <h6 class="mb-1">Claims</h6>
            <table class="table table-sm table-bordered mb-0">
                <thead>
                    <tr><th>Claim #</th><th>Asset</th><th>Incident</th><th class="text-right">Claimed</th><th class="text-right">Settled</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach ($policy->claims as $claim)
                        <tr>
                            <td>{{ $claim->claim_no }}</td>
                            <td>{{ $claim->asset->name ?? '-' }}</td>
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

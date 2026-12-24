<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Insurance Company:</label>
            <input type="text" class="form-control" value="{{ $insurer->name }}{{ $insurer->unique_no ? ' (' . $insurer->unique_no . ')' : '' }}" disabled>
        </div>
    </div>
    <div class="col-md-12">
        <div class="form-group">
            <label>Expense Account:</label>
            <input type="text" class="form-control"
                value="{{ $insurer->expenseAccount ? $insurer->expenseAccount->name . ' (' . $insurer->expenseAccount->unique_no . ')' : '-' }}" disabled>
        </div>
    </div>
    @if ($activePolicies->isNotEmpty())
        <div class="col-md-12">
            <div class="alert alert-warning py-1">
                <i class="ft-lock"></i> Cannot be edited while these policies are active:
                {{ $activePolicies->map(fn ($p) => $p->policy_no . ' (till ' . $p->period_to->format('d-m-Y') . ')')->implode(', ') }}
            </div>
        </div>
    @endif
    <div class="col-md-12">
        <label>Vendor Status:</label>
        @include('management.finance.insurance_shared._status_badge', ['status' => $insurer->status])
    </div>
</div>
@include('management.finance.insurance_shared._form_buttons')

<div class="row form-mar insurance-company-form">
    <div class="col-md-12">
        <div class="form-group">
            <label>Insurance Company:<span class="text-danger">*</span></label>
            @if ($insurer)
                <input type="text" class="form-control" value="{{ $insurer->name }}" disabled>
            @else
                <select name="vendor_id" class="form-control select2">
                    <option value="">Select Vendor</option>
                    @foreach ($vendors as $v)
                        <option value="{{ $v->id }}">{{ $v->name }}{{ $v->unique_no ? ' (' . $v->unique_no . ')' : '' }}</option>
                    @endforeach
                </select>
                <small class="text-muted">From Master &gt; Vendors. Vendors already added are not listed.</small>
            @endif
        </div>
    </div>
    <div class="col-md-12">
        <div class="form-group">
            <label>Expense Account:<span class="text-danger">*</span></label>
            <select name="expense_account_id" class="form-control select2">
                <option value="">Select Account</option>
                @foreach ($accounts as $a)
                    <option value="{{ $a->id }}" {{ ($insurer->expense_account_id ?? null) == $a->id ? 'selected' : '' }}>
                        {{ $a->hierarchy_path }} - {{ $a->name }}
                    </option>
                @endforeach
            </select>
            <small class="text-muted">Accounts under {{ \App\Models\Finance\InsurancePolicy::EXPENSE_HEAD_PATH }} (Insurance) in the chart of accounts. Ledger charged when the premium of this insurer is paid.</small>
        </div>
    </div>
</div>

<script>
    $(document).ready(function() {
        $('.insurance-company-form').last().find('.select2').select2();
    });
</script>

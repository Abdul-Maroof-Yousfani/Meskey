@php
    $lr = $settlement->loanRequest;
    $calc = \App\Models\Finance\LoanSettlement::calculate(
        (float) $settlement->loan_amount,
        (float) $settlement->markup_rate,
        $settlement->disbursement_date->format('Y-m-d'),
        $settlement->maturity_date->format('Y-m-d')
    );
@endphp
<div class="row form-mar">
    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Request:</label>
            <input type="text" class="form-control" disabled
                value="{{ $lr ? '#' . $lr->id . ' - ' . ($lr->bank->name ?? '-') . ' - ' . number_format($lr->loan_amount, 2) . ' (' . $lr->request_date->format('d-m-Y') . ')' : 'No Request' }}">
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Bank:</label>
            <input type="text" class="form-control" value="{{ $settlement->bank->name ?? '-' }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Type:</label>
            <input type="text" class="form-control" value="{{ $settlement->loan_type_label }}" disabled>
        </div>
    </div>

    @if ($settlement->loan_amount_usd !== null)
        <div class="col-md-12">
            <div class="form-group">
                <label>Loan Amount In USD:</label>
                <input type="text" class="form-control" value="{{ number_format($settlement->loan_amount_usd, 2) }}" disabled>
            </div>
        </div>

        <div class="col-md-12">
            <div class="form-group">
                <label>Conversion Rate In PKR:</label>
                <input type="text" class="form-control" value="{{ number_format($settlement->conversion_rate, 4) }}" disabled>
            </div>
        </div>
    @endif

    <div class="col-md-12">
        <div class="form-group">
            <label>Loan Amount{{ $settlement->loan_amount_usd !== null ? ' In PKR' : '' }}:</label>
            <input type="text" class="form-control" value="{{ number_format($settlement->loan_amount, 2) }}" disabled>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Disbursement Date:</label>
            <input type="text" class="form-control" value="{{ $settlement->disbursement_date->format('d-m-Y') }}" disabled>
        </div>
    </div>

    <div class="col-md-6">
        <div class="form-group">
            <label>Maturity Date:</label>
            <input type="text" class="form-control" value="{{ $settlement->maturity_date->format('d-m-Y') }}" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="form-group">
            <label>Markup Rate (% per annum):</label>
            <input type="text" class="form-control" value="{{ (float) $settlement->markup_rate }}%" disabled>
        </div>
    </div>

    <div class="col-md-12">
        <div class="card border mb-0">
            <div class="card-body p-2">
                <h6 class="mb-2">Calculation</h6>
                <table class="table table-sm table-borderless mb-0">
                    <tr><td class="text-muted" width="50%">Principal</td><td class="text-right">{{ number_format($settlement->loan_amount, 2) }}</td></tr>
                    <tr><td class="text-muted">Markup Rate</td><td class="text-right">{{ (float) $settlement->markup_rate }}%</td></tr>
                    <tr><td class="text-muted">Annual Markup (Principal x Rate)</td><td class="text-right">{{ number_format($calc['annual_markup'], 2) }}</td></tr>
                    <tr><td class="text-muted">Per Day (Annual Markup / 365)</td><td class="text-right">{{ number_format($calc['per_day'], 4) }}</td></tr>
                    <tr><td class="text-muted">Days</td><td class="text-right">{{ $settlement->days }}</td></tr>
                    <tr><td class="text-muted">Interest Amount</td><td class="text-right">{{ number_format($settlement->interest_amount, 2) }}</td></tr>
                    <tr class="border-top"><td><strong>Total Payable</strong></td><td class="text-right"><strong>{{ number_format($settlement->total_payable, 2) }}</strong></td></tr>
                </table>
            </div>
        </div>
    </div>

    @if ($settlement->receiptVoucher)
        <div class="col-md-12 mt-2">
            @php $rvStatus = $settlement->receiptVoucher->am_approval_status; @endphp
            <div class="alert alert-{{ $rvStatus === 'approved' ? 'success' : 'warning' }} mb-0 py-1">
                Receipt Voucher <strong>{{ $settlement->receiptVoucher->unique_no }}</strong> is created for this disbursement.
                {{ $rvStatus === 'approved' ? 'It is approved and posted to the ledger.' : 'Status: ' . ucfirst($rvStatus ?: 'pending') . '. The ledger is posted when it is approved.' }}
            </div>
        </div>
    @elseif ($rejectedRv)
        <div class="col-md-12 mt-2">
            <div class="alert alert-danger mb-0 py-1">
                Receipt Voucher <strong>{{ $rejectedRv->unique_no }}</strong> was
                rejected{{ $rejection?->user ? ' by ' . $rejection->user->name : '' }}{{ $rejection ? ' on ' . $rejection->created_at->format('d-m-Y') : '' }}.
                @if ($rejection?->comments)
                    Reason: {{ $rejection->comments }}.
                @endif
                You can create a new one below.
            </div>
        </div>
    @endif
</div>

@if ($settlement->receiptVoucher)
    <div class="row bottom-button-bar">
        <div class="col-12">
            <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
        </div>
    </div>
@else
    {{-- Create RV: Debit selected bank account, Credit liability account of the loan type --}}
    <form action="{{ route('loan-disbursement.receipt-voucher', $settlement->id) }}" method="POST" id="ajaxSubmit" autocomplete="off">
        @csrf
        <input type="hidden" id="listRefresh" value="{{ route('get.loan-disbursement') }}" />

        <div class="row form-mar mt-2">
            <div class="col-md-12">
                <div class="card border mb-0">
                    <div class="card-body p-2">
                        <h6 class="mb-2">Receipt Voucher</h6>
                        <div class="form-group mb-1">
                            <label>Received In (Bank Account):<span class="text-danger">*</span></label>
                            <select name="bank_account_id" class="form-control ls-rv-bank">
                                <option value="">Select Bank Account</option>
                                @foreach ($bankAccounts as $acc)
                                    <option value="{{ $acc->id }}">
                                        {{ $acc->account_title }} - {{ $acc->bank_name }}{{ $acc->branch ? ' (' . $acc->branch . ')' : '' }}{{ $acc->account_no ? ' - ' . $acc->account_no : '' }}
                                    </option>
                                @endforeach
                            </select>
                            @if ($bankAccounts->isEmpty())
                                <small class="text-danger d-block">
                                    No bank account is linked to {{ $settlement->bank->name ?? 'this bank' }}.
                                    Link one in Master &gt; Bank Accounts.
                                </small>
                            @endif
                        </div>
                        {{-- Same account the RV will credit, see LoanLedgerService::liabilityAccountId() --}}
                        @php $liabilityAccount = $settlement->loanType?->liabilityAccountFor($settlement->master_bank_id); @endphp
                        <div class="form-group mb-1">
                            <label>Liability Account (Credit):</label>
                            <input type="text" class="form-control" disabled
                                value="{{ $liabilityAccount ? $liabilityAccount->name . ' (' . $liabilityAccount->hierarchy_path . ')' : 'Not set' }}">
                            @if (!$liabilityAccount)
                                <small class="text-danger d-block">
                                    No liability account of {{ $settlement->bank->name ?? 'this bank' }} is set on loan type
                                    "{{ $settlement->loan_type_label }}". Set it in Loan &gt; Setup &gt; Loan Types.
                                </small>
                            @endif
                        </div>
                        <small class="text-muted d-block">
                            Amount: <strong>{{ number_format($settlement->loan_amount, 2) }}</strong> on
                            {{ $settlement->disbursement_date->format('d-m-Y') }}.
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <div class="row bottom-button-bar">
            <div class="col-12">
                <a type="button" class="btn btn-danger modal-sidebar-close position-relative top-1 closebutton">Close</a>
                <button type="submit" class="btn btn-primary submitbutton">Create Receipt Voucher</button>
            </div>
        </div>
    </form>

    <script>
        $(document).ready(function() {
            $('.ls-rv-bank').last().select2();
        });
    </script>
@endif

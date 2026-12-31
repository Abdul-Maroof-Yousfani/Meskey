<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\LoanSettlementRequest;
use App\Models\Finance\BankLoanLimit;
use App\Models\Finance\LoanRequest;
use App\Models\Finance\LoanSettlement;
use App\Models\Finance\LoanType;
use App\Models\Export\Bank as BankAccount;
use App\Models\Master\MasterBank;
use App\Models\ReceiptVoucher;
use App\Services\Finance\LoanLedgerService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LoanSettlementController extends Controller
{
    public function index()
    {
        return view('management.finance.loan_settlement.index');
    }

    public function getList(Request $request)
    {
        // repayments: for the Status column (Open / Pending SBP Docs / Closed)
        $settlements = LoanSettlement::with('bank', 'loanType', 'loanRequest', 'receiptVoucher', 'rejectedReceiptVoucher', 'repayments')
            ->where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->where('loan_amount', 'like', $searchTerm)
                        ->orWhereHas('bank', function ($bq) use ($searchTerm) {
                            $bq->where('name', 'like', $searchTerm)
                                ->orWhere('short_name', 'like', $searchTerm);
                        });
                });
            })
            ->latest()
            ->paginate($request->input('per_page', 25));

        return view('management.finance.loan_settlement.getList', compact('settlements'));
    }

    public function create(Request $request)
    {
        $banks = $this->activeBanks($request->company_id);
        $loanRequests = $this->openRequests($request->company_id);
        $loanTypes = LoanType::options($request->company_id);

        return view('management.finance.loan_settlement.create', compact('banks', 'loanRequests', 'loanTypes'));
    }

    public function store(LoanSettlementRequest $request)
    {
        $data = $this->prepareData($request);
        $data['company_id'] = $request->company_id;
        $data['created_by'] = auth()->user()->id;

        $settlement = LoanSettlement::create($data);

        return response()->json(['success' => 'Loan disbursement created successfully.', 'data' => $settlement], 201);
    }

    public function show(Request $request, $id)
    {
        $settlement = LoanSettlement::with('bank', 'loanType', 'loanRequest.bank', 'receiptVoucher', 'rejectedReceiptVoucher')
            ->where('company_id', $request->company_id)
            ->findOrFail($id);

        // "Received in": only this loan bank's accounts (Master > Bank Accounts)
        $bankAccounts = $settlement->receiptVoucher ? collect() : $this->loanBankAccounts($settlement->master_bank_id)->get();

        // Who rejected the last RV, and why
        $rejectedRv = $settlement->rejectedReceiptVoucher;
        $rejection = $rejectedRv?->approvalLogs()
            ->with('user')
            ->where('module_id', $rejectedRv->getApprovalModule()?->id)
            ->where('action', 'rejected')
            ->latest('id')
            ->first();

        return view('management.finance.loan_settlement.show', compact('settlement', 'bankAccounts', 'rejectedRv', 'rejection'));
    }

    /**
     * Direct RV for the loan received:
     * Debit selected bank account, Credit the liability account of the loan type.
     * The ledger is posted when the RV is approved, not here.
     */
    public function createReceiptVoucher(Request $request, $id)
    {
        $request->validate(
            ['bank_account_id' => ['required', 'integer']],
            ['bank_account_id.required' => 'Please select the bank account the loan was received in.']
        );

        try {
            $rv = DB::transaction(function () use ($request, $id) {
                $settlement = LoanSettlement::with('bank')
                    ->where('company_id', $request->company_id)
                    ->lockForUpdate()
                    ->findOrFail($id);

                if ($settlement->hasReceiptVoucher()) {
                    throw new \RuntimeException('Receipt voucher is already created for this disbursement.');
                }

                // Must be an account of the same bank the loan is taken from
                $bankAccount = $this->loanBankAccounts($settlement->master_bank_id)
                    ->find($request->bank_account_id);
                if (!$bankAccount) {
                    throw new \RuntimeException('Selected bank account does not belong to ' . $settlement->bank->name . '.');
                }

                $loanAccountId = app(LoanLedgerService::class)->liabilityAccountId($settlement);
                $bankAccountId = (int) $bankAccount->account_id;
                $amount = (float) $settlement->loan_amount;
                $date = $settlement->disbursement_date;
                $desc = 'Loan received from ' . $settlement->bank->name
                    . ' (' . $settlement->loan_type_label . ') - Disbursement #' . $settlement->id;

                $rv = ReceiptVoucher::create([
                    'unique_no' => generateUniqueNumberByDate('receipt_vouchers', 'BRV-' . $date->format('m-d-Y') . '-', null, 'unique_no', false),
                    'rv_date' => $date,
                    'ref_bill_no' => 'LOAN-' . $settlement->id,
                    'bill_date' => $date,
                    'account_id' => $bankAccountId,
                    'voucher_type' => 'bank_payment_voucher',
                    // module_type is an enum without a loan value; link is loan_settlements.receipt_voucher_id
                    'remarks' => $desc,
                    'total_amount' => $amount,
                    'company_id' => $request->company_id,
                    'is_direct' => 1,
                ]);

                $rv->items()->create([
                    'reference_type' => 'direct',
                    'reference_id' => $settlement->id,
                    'amount' => $amount,
                    'tax_id' => null,
                    'tax_amount' => 0,
                    'net_amount' => $amount,
                    'line_desc' => $desc,
                    'account_id' => $loanAccountId,
                ]);

                $settlement->update(['receipt_voucher_id' => $rv->id]);

                return $rv;
            });
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'errors' => ['receipt_voucher' => [$e->getMessage()]]], 422);
        }

        return response()->json(['success' => 'Receipt voucher ' . $rv->unique_no . ' created successfully. Ledger will be posted when it is approved.', 'data' => $rv], 201);
    }

    // Payoff calculator: amount to close an open loan on a chosen date
    public function payoff(Request $request, $id)
    {
        $settlement = LoanSettlement::with('bank', 'loanType', 'receiptVoucher', 'repayments')
            ->where('company_id', $request->company_id)
            ->findOrFail($id);

        $schedule = $settlement->buildSchedule($settlement->repayments);

        return view('management.finance.loan_settlement.payoff', compact('settlement', 'schedule'));
    }

    public function edit(Request $request, $id)
    {
        $settlement = LoanSettlement::where('company_id', $request->company_id)->findOrFail($id);
        $banks = $this->activeBanks($request->company_id, $settlement->master_bank_id);
        $loanRequests = $this->openRequests($request->company_id, $settlement->loan_request_id, $settlement->id);
        $loanTypes = LoanType::options($request->company_id, $settlement->loan_type_id);

        return view('management.finance.loan_settlement.edit', compact('settlement', 'banks', 'loanRequests', 'loanTypes'));
    }

    public function update(LoanSettlementRequest $request, $id)
    {
        $settlement = LoanSettlement::where('company_id', $request->company_id)->findOrFail($id);

        if ($settlement->hasReceiptVoucher()) {
            return response()->json([
                'success' => false,
                'errors' => ['receipt_voucher' => ['Receipt voucher is created for this disbursement, it cannot be edited.']],
            ], 422);
        }

        $data = $this->prepareData($request);

        // New total payable cannot go below what is already settled
        // USD loan: compared in USD, as settlements can be at another rate
        $isUsd = $data['loan_amount_usd'] !== null;
        $paid = $isUsd ? round((float) $settlement->repayments()->sum('amount_usd'), 2) : $settlement->paidAmount();
        $payable = $isUsd
            ? round($data['loan_amount_usd'] + $data['interest_amount'] / $data['conversion_rate'], 2)
            : round($data['loan_amount'] + $data['interest_amount'], 2);
        if ($payable < $paid) {
            return response()->json([
                'success' => false,
                'errors' => ['loan_amount' => ['Total payable cannot be less than the amount already settled (' . ($isUsd ? 'USD ' : '') . number_format($paid, 2) . ').']],
            ], 422);
        }

        $settlement->update($data);

        return response()->json(['success' => 'Loan disbursement updated successfully.', 'data' => $settlement], 200);
    }

    public function destroy(Request $request, $id)
    {
        $settlement = LoanSettlement::where('company_id', $request->company_id)->findOrFail($id);

        if ($settlement->repayments()->exists()) {
            return response()->json([
                'error' => 'This disbursement has settlement payments.',
                'details' => 'Delete its settlements first.',
            ], 422);
        }

        if ($settlement->hasReceiptVoucher()) {
            return response()->json([
                'error' => 'Receipt voucher is created for this disbursement.',
                'details' => 'Delete the receipt voucher ' . $settlement->receiptVoucher->unique_no . ' first.',
            ], 422);
        }

        $settlement->delete();

        return response()->json(['success' => 'Loan disbursement deleted successfully.'], 200);
    }

    // Active bank accounts (Master > Bank Accounts) of a registered bank, having a COA account
    private function loanBankAccounts($masterBankId)
    {
        return BankAccount::where('master_bank_id', $masterBankId)
            ->where('status', 'active')
            ->whereNotNull('account_id')
            ->orderBy('account_title');
    }

    // Days and interest are always recalculated on the server
    private function prepareData(LoanSettlementRequest $request): array
    {
        $data = $request->validated();
        $calc = LoanSettlement::calculate(
            (float) $data['loan_amount'],
            (float) $data['markup_rate'],
            $data['disbursement_date'],
            $data['maturity_date']
        );

        $data['days'] = $calc['days'];
        $data['interest_amount'] = $calc['interest_amount'];

        return $data;
    }

    // Active banks that have a loan limit, plus the saved one on edit
    private function activeBanks($companyId, $includeId = null)
    {
        return MasterBank::where('company_id', $companyId)
            ->where(function ($q) use ($companyId, $includeId) {
                $q->where(function ($aq) use ($companyId) {
                    $aq->where('status', 'active')
                        ->whereIn('id', BankLoanLimit::where('company_id', $companyId)->pluck('master_bank_id'));
                });
                if ($includeId) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    /**
     * Requests with an amount still left to disburse (plus the current one on edit).
     * disbursed_before = disbursed amount without the disbursement being edited.
     */
    private function openRequests($companyId, $includeId = null, $exceptDisbursementId = null)
    {
        return LoanRequest::with('bank', 'loanType')
            ->withSum(['disbursements as disbursed_before' => function ($q) use ($exceptDisbursementId) {
                if ($exceptDisbursementId) {
                    $q->where('loan_settlements.id', '!=', $exceptDisbursementId);
                }
            }], 'loan_amount')
            ->where('company_id', $companyId)
            ->latest('request_date')
            ->get()
            ->filter(fn ($r) => ((float) $r->loan_amount - (float) $r->disbursed_before) > 0.004 || $r->id == $includeId)
            ->values();
    }
}

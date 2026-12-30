<?php

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Http\Requests\Finance\BankLoanLimitRequest;
use App\Models\Finance\BankLoanLimit;
use App\Models\Finance\InsuranceAsset;
use App\Models\Master\MasterBank;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BankLoanLimitController extends Controller
{
    public function index()
    {
        return view('management.finance.bank_loan_limit.index');
    }

    public function getList(Request $request)
    {
        $limits = BankLoanLimit::with('bank')
            ->withCount('securities')
            ->withSum('securities as securities_value', 'value')
            ->where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $searchTerm = '%' . $request->search . '%';
                return $q->where(function ($sq) use ($searchTerm) {
                    $sq->where('limit_amount', 'like', $searchTerm)
                        ->orWhereHas('bank', function ($bq) use ($searchTerm) {
                            $bq->where('name', 'like', $searchTerm)
                                ->orWhere('short_name', 'like', $searchTerm);
                        });
                });
            })
            ->latest()
            ->paginate($request->input('per_page', 25));

        return view('management.finance.bank_loan_limit.getList', compact('limits'));
    }

    public function create(Request $request)
    {
        $banks = $this->bankOptions($request->company_id);
        $assets = $this->assetOptions($request->company_id);
        return view('management.finance.bank_loan_limit.create', compact('banks', 'assets'));
    }

    public function store(BankLoanLimitRequest $request)
    {
        $limit = DB::transaction(function () use ($request) {
            $limit = BankLoanLimit::create([
                'company_id' => $request->company_id,
                'master_bank_id' => $request->master_bank_id,
                'limit_amount' => $request->limit_amount,
                'created_by' => auth()->user()->id,
            ]);
            $this->syncSecurities($limit, $request);

            return $limit;
        });

        return response()->json(['success' => 'Bank loan limit saved successfully.', 'data' => $limit], 201);
    }

    public function show(Request $request, $id)
    {
        $limit = BankLoanLimit::with('bank', 'securities.asset.activeCover.policy')->where('company_id', $request->company_id)->findOrFail($id);
        return view('management.finance.bank_loan_limit.show', compact('limit'));
    }

    public function edit(Request $request, $id)
    {
        $limit = BankLoanLimit::with('securities')->where('company_id', $request->company_id)->findOrFail($id);
        $banks = $this->bankOptions($request->company_id, $limit->master_bank_id);
        $assets = $this->assetOptions($request->company_id, $limit->securities->pluck('insurance_asset_id')->filter()->all());

        return view('management.finance.bank_loan_limit.edit', compact('limit', 'banks', 'assets'));
    }

    public function update(BankLoanLimitRequest $request, $id)
    {
        $limit = BankLoanLimit::where('company_id', $request->company_id)->findOrFail($id);

        DB::transaction(function () use ($limit, $request) {
            $limit->update([
                'master_bank_id' => $request->master_bank_id,
                'limit_amount' => $request->limit_amount,
            ]);
            $this->syncSecurities($limit, $request);
        });

        return response()->json(['success' => 'Bank loan limit updated successfully.', 'data' => $limit], 200);
    }

    public function destroy(Request $request, $id)
    {
        $limit = BankLoanLimit::with('securities')->where('company_id', $request->company_id)->findOrFail($id);
        $files = $limit->securities->pluck('attachment')->filter()->all();

        $limit->delete(); // securities are removed by cascade
        Storage::disk('public')->delete($files);

        return response()->json(['success' => 'Bank loan limit deleted successfully.'], 200);
    }

    /**
     * Rows with an id are updated, new rows created, missing rows deleted.
     * A new file replaces the old one; no file keeps the old one.
     */
    private function syncSecurities(BankLoanLimit $limit, Request $request): void
    {
        $existing = $limit->securities()->get()->keyBy('id');
        $keepIds = [];
        $oldFiles = [];

        foreach ($request->input('securities', []) as $key => $row) {
            $data = [
                'insurance_asset_id' => $row['insurance_asset_id'] ?? null,
                'description' => $row['description'],
                'value' => $row['value'],
            ];

            $file = $request->file("securities.$key.attachment");
            if ($file) {
                $data['attachment'] = $file->store('finance/loan_limit_securities', 'public');
                $data['attachment_name'] = $file->getClientOriginalName();
            }

            $security = !empty($row['id']) ? $existing->get((int) $row['id']) : null;

            if ($security) {
                if ($file && $security->attachment) {
                    $oldFiles[] = $security->attachment;
                }
                $security->update($data);
            } else {
                $security = $limit->securities()->create($data);
            }

            $keepIds[] = $security->id;
        }

        foreach ($existing->except($keepIds) as $removed) {
            if ($removed->attachment) {
                $oldFiles[] = $removed->attachment;
            }
            $removed->delete();
        }

        // Delete files only after the DB changes are committed
        DB::afterCommit(fn () => Storage::disk('public')->delete($oldFiles));
    }

    // Assets insured today; saved ones are listed too so an expired cover shows on edit
    private function assetOptions($companyId, array $includeIds = [])
    {
        return InsuranceAsset::with('activeCover.policy')
            ->where('company_id', $companyId)
            ->where(fn ($q) => $q->where(fn ($aq) => $aq->where('status', 'active')->whereHas('activeCover'))
                ->orWhereIn('id', $includeIds))
            ->orderBy('asset_code')
            ->get();
    }

    // Active banks without a limit yet (plus the current one on edit)
    private function bankOptions($companyId, $includeId = null)
    {
        $usedIds = BankLoanLimit::where('company_id', $companyId)
            ->when($includeId, fn ($q) => $q->where('master_bank_id', '!=', $includeId))
            ->pluck('master_bank_id');

        return MasterBank::where('company_id', $companyId)
            ->whereNotIn('id', $usedIds)
            ->where(function ($q) use ($includeId) {
                $q->where('status', 'active');
                if ($includeId) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->orderBy('name')
            ->get();
    }
}

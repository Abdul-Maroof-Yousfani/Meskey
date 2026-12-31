<?php

namespace App\Http\Controllers\Export;

use App\Http\Controllers\Controller;
use App\Models\Acl\Company;
use App\Models\Export\Bank;
use App\Models\Master\Account\Account;
use App\Models\Master\MasterBank;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class BankController extends Controller
{
    public function __construct()
    {
        // Manage Banks: create / edit / delete (list aur view bhi). View Banks: sirf list aur view.
        $this->middleware('check.company:manage banks', ['only' => ['create', 'store', 'edit', 'update', 'destroy']]);

        // List / view: Manage Banks ya View Banks me se koi ek kaafi hai
        $this->middleware('check.company', ['only' => ['index', 'getBankTable', 'show']]);
        $this->middleware(function ($request, $next) {
            if (!canAccess('manage banks') && !canAccess('view banks')) {
                abort(403, 'User does not have the required permission for this company.');
            }
            return $next($request);
        }, ['only' => ['index', 'getBankTable', 'show']]);
    }

    public function index(Request $request): View
    {
        $banks = Bank::orderBy('id', 'ASC')->paginate(0);

        return view('management.export.bank.index', compact('banks'))->with('i', ($request->input('page', 1) - 1) * 5);
    }

    public function create(): View
    {
        $companies = Company::get();
        $masterBanks = $this->masterBankOptions();

        return view('management.export.bank.create', compact('companies', 'masterBanks'));
    }

    public function store(Request $request): JsonResponse
    {
        $rules = [
            'company' => 'required|exists:companies,id',
            'master_bank_id' => ['required', Rule::exists('master_banks', 'id')],
            'account_title' => 'required|string|max:255',
            'bank_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('banks')->where(function ($query) use ($request) {
                    return $query->where('branch', $request->input('branch'));
                })
            ],
            'branch' => 'required|string|max:255',
            'iban' => 'required|string|max:34', // IBAN max length
            'account_no' => 'required|string|max:20', // Account No max length
            'swift_code' => 'nullable|string|max:20',
            'bank_address' => 'nullable|string|max:255', // Added bank_address
            'description' => 'nullable|string|max:1000',
            'status' => 'required|in:active,inactive',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            // Create Chart of Account
            $accountName = trim($request->input('bank_name') . ' ' . $request->input('branch'));
            $accountParams = getParamsForAccountCreationByPath($request->input('company'), $accountName, '1-1', 'banks');
            $account = Account::create($accountParams);

            $bank = Bank::create([
                'company_id' => $request->input('company'),
                'master_bank_id' => $request->input('master_bank_id'),
                'account_id' => $account->id,
                'account_title' => $request->input('account_title'),
                'bank_name' => $request->input('bank_name'),
                'branch' => $request->input('branch'),
                'iban' => strtoupper($request->input('iban')),
                'account_no' => $request->input('account_no'),
                'swift_code' => $request->input('swift_code'),
                'bank_address' => $request->input('bank_address'),
                'description' => $request->input('description'),
                'status' => $request->input('status'),
            ]);

            DB::commit();

            return response()->json([
                'success' => 'Bank account successfully saved.',
                'data' => $bank,
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'error' => 'Something went wrong: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function show(int $id)
    {
        $bank = Bank::with('masterBank')->findOrFail($id);

        $companies = Company::get();

        return view('management.export.bank.show', compact('bank', 'companies'));
    }

    public function edit(int $id)
    {
        $bank = Bank::findOrFail($id);
        $companies = Company::get();
        $masterBanks = $this->masterBankOptions($bank->master_bank_id);

        return view('management.export.bank.edit', compact('bank', 'companies', 'masterBanks'));
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $bank = Bank::findOrFail($id);

        $rules = [
            'company' => 'required|exists:companies,id',
            'master_bank_id' => ['required', Rule::exists('master_banks', 'id')],
            'account_title' => 'required|string|max:255',
            'bank_name' => [
                'required',
                'string',
                'max:255',
                Rule::unique('banks')->where(function ($query) use ($request) {
                    return $query->where('branch', $request->input('branch'));
                })->ignore($bank->id)
            ],
            'branch' => 'required|string|max:255',
            'iban' => 'required|string|max:34',
            'account_no' => 'required|string|max:20',
            'swift_code' => 'nullable|string|max:20',
            'bank_address' => 'nullable|string|max:255',
            'description' => 'nullable|string|max:1000',
            'status' => 'required|in:active,inactive',
        ];

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        DB::beginTransaction();

        try {
            $accountName = trim($request->input('bank_name') . ' ' . $request->input('branch'));
            
            if ($bank->account_id) {
                $account = Account::find($bank->account_id);
                if ($account) {
                    $account->update(['name' => $accountName]);
                } else {
                    // Account ID exists but account missing, recreate
                    $accountParams = getParamsForAccountCreationByPath($request->input('company'), $accountName, '1-1', 'banks');
                    $account = Account::create($accountParams);
                    $bank->account_id = $account->id;
                }
            } else {
                $accountParams = getParamsForAccountCreationByPath($request->input('company'), $accountName, '1-1', 'banks');
                $account = Account::create($accountParams);
                $bank->account_id = $account->id;
            }

            $bank->update([
                'company_id' => $request->input('company'),
                'master_bank_id' => $request->input('master_bank_id'),
                'account_title' => $request->input('account_title'),
                'bank_name' => $request->input('bank_name'),
                'branch' => $request->input('branch'),
                'iban' => strtoupper($request->input('iban')),
                'account_no' => $request->input('account_no'),
                'swift_code' => $request->input('swift_code'),
                'bank_address' => $request->input('bank_address'),
                'description' => $request->input('description'),
                'status' => $request->input('status'),
            ]);

            DB::commit();

            return response()->json([
                'success' => 'Bank account successfully updated.',
                'data' => $bank,
            ], 200);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'error' => 'Something went wrong: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function destroy(int $id): JsonResponse
    {
        DB::beginTransaction();

        try {
            $bank = Bank::find($id);

            if (! $bank) {
                return response()->json([
                    'error' => 'Bank account not found.',
                ], 404);
            }

            $bank->delete();

            DB::commit();

            return response()->json([
                'success' => 'Bank account deleted successfully.',
            ], 200);

        } catch (\Exception $e) {

            DB::rollBack();

            return response()->json([
                'error' => 'Something went wrong: '.$e->getMessage(),
            ], 500);
        }
    }

    // Registered banks (Master > Manage Banks) of the current company, plus the saved one on edit
    private function masterBankOptions($includeId = null)
    {
        return MasterBank::where('company_id', request('company_id'))
            ->where(function ($q) use ($includeId) {
                $q->where('status', 'active');
                if ($includeId) {
                    $q->orWhere('id', $includeId);
                }
            })
            ->orderBy('name')
            ->get();
    }

    public function getBankTable(Request $request)
    {
        $banks = Bank::when($request->filled('search'), function ($q) use ($request) {
            $searchTerm = '%'.$request->search.'%';

            return $q->where(function ($sq) use ($searchTerm) {
                $sq->where('name', 'like', $searchTerm);
            });
        })
            ->latest()
            ->paginate($request->input('per_page', 25));

        return view('management.export.bank.getList', compact('banks'));
    }
}

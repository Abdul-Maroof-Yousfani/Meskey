<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;

use App\Http\Requests\Master\FumigationCompanyRequest;
use App\Models\Master\FumigationCompany;
use App\Models\Master\FumigationCompanyRate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class FumigationCompanyController extends Controller
{
   /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('management.master.fumigation-company.index');
    }

    /**
     * Get list of categories.
     */
    public function getList(Request $request)
    {
        $fumigationCompanies = FumigationCompany::when($request->filled('search'), function ($q) use ($request) {
            $searchTerm = '%' . $request->search . '%';
            return $q->where(function ($sq) use ($searchTerm) {
                $sq->where('name', 'like', $searchTerm);
            });
        })
            ->latest()
            ->paginate(request('per_page', 25));

        // Aaj ki date par chalne wala rate + har company ke rates ki ginti (list me dikhane ke liye)
        $today = now()->toDateString();
        $companyIds = $fumigationCompanies->pluck('id');
        $currentRates = FumigationCompanyRate::whereIn('fumigation_company_id', $companyIds)
            ->whereDate('start_date', '<=', $today)
            ->whereDate('end_date', '>=', $today)
            ->get()
            ->keyBy('fumigation_company_id');
        $rateCounts = FumigationCompanyRate::whereIn('fumigation_company_id', $companyIds)
            ->selectRaw('fumigation_company_id, COUNT(*) as total')
            ->groupBy('fumigation_company_id')
            ->pluck('total', 'fumigation_company_id');

        return view('management.master.fumigation-company.getList', compact('fumigationCompanies', 'currentRates', 'rateCounts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('management.master.fumigation-company.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(FumigationCompanyRequest $request)
    {
        $data = $request->validated();

        $fumigationCompany = DB::transaction(function () use ($request, $data) {
            $fumigationCompany = FumigationCompany::create(collect($request->all())->except('rates')->all());
            $this->syncRates($fumigationCompany, $data['rates'] ?? []);

            return $fumigationCompany;
        });

        return response()->json(['success' => 'Fumigation Company created successfully.', 'data' => $fumigationCompany], 201);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $fumigationCompany = FumigationCompany::findOrFail($id);
        $rates = $fumigationCompany->rates()->get();

        return view('management.master.fumigation-company.edit', compact('fumigationCompany', 'rates'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(FumigationCompanyRequest $request, $id)
    {
        $data = $request->validated();
        $broker = FumigationCompany::findOrFail($id);

        DB::transaction(function () use ($broker, $data) {
            $broker->update(collect($data)->except('rates')->all());
            $this->syncRates($broker, $data['rates'] ?? []);
        });

        return response()->json(['success' => 'Fumigation Company updated successfully.', 'data' => $broker], 200);
    }

    /**
     * Form ke rates DB me: id wali rows update, nayi rows create, form se hati rows delete.
     */
    private function syncRates(FumigationCompany $fumigationCompany, array $rates): void
    {
        $keptIds = [];
        foreach ($rates as $row) {
            $payload = [
                'start_date' => $row['start_date'],
                'end_date' => $row['end_date'],
                'rate' => $row['rate'],
            ];

            $existing = !empty($row['id'])
                ? FumigationCompanyRate::where('fumigation_company_id', $fumigationCompany->id)->find($row['id'])
                : null;

            if ($existing) {
                $existing->update($payload);
                $keptIds[] = $existing->id;
            } else {
                $keptIds[] = $fumigationCompany->rates()->create($payload)->id;
            }
        }

        FumigationCompanyRate::where('fumigation_company_id', $fumigationCompany->id)
            ->whereNotIn('id', $keptIds)
            ->delete();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $broker = FumigationCompany::findOrFail($id);

        $broker->delete();
        return response()->json(['success' => 'Fumigation Company deleted successfully.'], 200);
    }
}

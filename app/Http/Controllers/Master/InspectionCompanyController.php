<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Http\Requests\Master\InspectionCompanyRequest;
use App\Models\Master\InspectionCompany;
use App\Models\Master\InspectionCompanyRate;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InspectionCompanyController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        return view('management.master.inspection-company.index');
    }

    /**
     * Get list of categories.
     */
    public function getList(Request $request)
    {
        $inspectionCompanies = InspectionCompany::withCount('rates')->when($request->filled('search'), function ($q) use ($request) {
            $searchTerm = '%' . $request->search . '%';
            return $q->where(function ($sq) use ($searchTerm) {
                $sq->where('name', 'like', $searchTerm);
            });
        })
            ->latest()
            ->paginate(request('per_page', 25));

        return view('management.master.inspection-company.getList', compact('inspectionCompanies'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $commodities = $this->commodities();

        return view('management.master.inspection-company.create', compact('commodities'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(InspectionCompanyRequest $request)
    {
        $data = $request->validated();

        $inspectionCompany = DB::transaction(function () use ($request, $data) {
            $inspectionCompany = InspectionCompany::create(collect($request->all())->except('rates')->all());
            $this->syncRates($inspectionCompany, $data['rates'] ?? []);

            return $inspectionCompany;
        });

        return response()->json(['success' => 'Inspection Company created successfully.', 'data' => $inspectionCompany], 201);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit($id)
    {
        $inspectionCompany = InspectionCompany::findOrFail($id);
        $rates = $inspectionCompany->rates()->get();
        $commodities = $this->commodities($rates->pluck('product_id')->all());

        return view('management.master.inspection-company.edit', compact('inspectionCompany', 'rates', 'commodities'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(InspectionCompanyRequest $request, $id)
    {
        $data = $request->validated();
        $broker = InspectionCompany::findOrFail($id);

        DB::transaction(function () use ($broker, $data) {
            $broker->update(collect($data)->except('rates')->all());
            $this->syncRates($broker, $data['rates'] ?? []);
        });

        return response()->json(['success' => 'Inspection Company updated successfully.', 'data' => $broker], 200);
    }

    /** Main (parent) commodities for the rate rows; a commodity already saved stays listed even if inactive. */
    private function commodities(array $keepIds = [])
    {
        return Product::whereNull('parent_id')
            ->where(function ($q) use ($keepIds) {
                $q->whereIn('status', ['active', 1])->orWhereIn('id', $keepIds ?: [0]);
            })
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /**
     * Form ke rates DB me: company ke rates form jaise ho jaate hain (purane hata kar form wale save).
     * Rate rows kahin aur refer nahi hoti (Export DO apna rate snapshot me rakhta hai), aur is tarah do rows
     * ki commodity aapas me badalne par bhi unique key ka masla nahi aata. Caller transaction me hai.
     */
    private function syncRates(InspectionCompany $inspectionCompany, array $rates): void
    {
        InspectionCompanyRate::where('inspection_company_id', $inspectionCompany->id)->delete();

        foreach ($rates as $row) {
            $inspectionCompany->rates()->create([
                'product_id' => $row['product_id'],
                'rate' => $row['rate'],
            ]);
        }

        // List ka "rates count" InspectionCompany ki cached query hai: sirf rates badlein to bhi naya dikhe
        InspectionCompany::flushModelCache();
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy($id)
    {
        $broker = InspectionCompany::findOrFail($id);

        $broker->delete();
        return response()->json(['success' => 'Inspection Company deleted successfully.'], 200);
    }
}

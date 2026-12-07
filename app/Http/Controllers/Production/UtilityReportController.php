<?php

namespace App\Http\Controllers\Production;

use App\Http\Controllers\Controller;
use App\Models\Master\PlantPowerSupply;
use App\Models\Production\PlantBreakdown;
use App\Models\Production\PowerBreakdown;
use App\Models\Production\ProductionVoucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

// Utility report per production voucher: units / cost per utility variable + plant breakdowns (load shedding)
class UtilityReportController extends Controller
{
    public function index()
    {
        return view('management.production.utility_report.index');
    }

    public function getList(Request $request)
    {
        $powerBreakdowns = PowerBreakdown::with(['productionVoucher', 'createdBy', 'items'])
            ->where('company_id', $request->company_id)
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->whereHas('productionVoucher', fn($sq) => $sq->where('prod_no', 'like', '%' . $request->search . '%'));
            })
            ->latest('date')
            ->latest('id')
            ->paginate(request('per_page', 25));

        return view('management.production.utility_report.getList', compact('powerBreakdowns'));
    }

    public function create(Request $request)
    {
        $productionVouchers = $this->voucherOptions($request->company_id);

        return view('management.production.utility_report.create', compact('productionVouchers'));
    }

    /**
     * AJAX: sections (one per utility variable) + plant breakdowns for the selected voucher.
     */
    public function sections(Request $request)
    {
        $voucher = ProductionVoucher::where('company_id', $request->company_id)->findOrFail($request->production_voucher_id);
        if (!$voucher->isVerified()) {
            return response()->json(['error' => "Production Voucher {$voucher->prod_no} is not verified yet: its utility report can be made after verification."], 422);
        }

        return response()->json([
            'produced_qty' => (float) $voucher->produced_qty_kg,
            'html' => $this->sectionsHtml($voucher),
        ]);
    }

    public function store(Request $request)
    {
        $voucher = $this->validateForm($request);

        DB::transaction(function () use ($request, $voucher) {
            $powerBreakdown = PowerBreakdown::create([
                'company_id' => $request->company_id,
                'production_voucher_id' => $voucher->id,
                'date' => $voucher->prod_date,
                'total_produced_qty' => (float) $voucher->produced_qty_kg,
                'remarks' => $request->remarks,
                'created_by' => auth()->user()->id,
            ]);
            $this->saveItems($powerBreakdown, $request->input('items', []));
        });

        // Utility Report made: with its Quality Check also done, the voucher goes to approval
        \App\Services\Production\ProductionVoucherApprovalService::submitIfReady($voucher->id);

        return response()->json(['success' => 'Utility report created successfully.'], 201);
    }

    public function edit(Request $request, $id)
    {
        $powerBreakdown = PowerBreakdown::with(['items', 'productionVoucher'])
            ->where('company_id', $request->company_id)
            ->findOrFail($id);
        $voucher = $powerBreakdown->productionVoucher;
        $sectionsHtml = $voucher ? $this->sectionsHtml($voucher, $powerBreakdown) : '';

        return view('management.production.utility_report.edit', compact('powerBreakdown', 'voucher', 'sectionsHtml'));
    }

    /** Printable sheet (same layout as the Excel sheet). */
    public function print(Request $request, $id)
    {
        $powerBreakdown = PowerBreakdown::with(['items', 'productionVoucher', 'createdBy'])
            ->where('company_id', $request->company_id)
            ->findOrFail($id);

        $plantBreakdowns = PlantBreakdown::with(['items.breakdownType', 'plant'])
            ->where('production_voucher_id', $powerBreakdown->production_voucher_id)
            ->orderBy('date')
            ->get();

        return view('management.production.utility_report.print', compact('powerBreakdown', 'plantBreakdowns'));
    }

    public function update(Request $request, $id)
    {
        $powerBreakdown = PowerBreakdown::where('company_id', $request->company_id)->findOrFail($id);
        $request->merge(['production_voucher_id' => $powerBreakdown->production_voucher_id]);
        $voucher = $this->validateForm($request, $powerBreakdown->id);

        DB::transaction(function () use ($request, $voucher, $powerBreakdown) {
            $powerBreakdown->update([
                'date' => $voucher->prod_date,
                'total_produced_qty' => (float) $voucher->produced_qty_kg,
                'remarks' => $request->remarks,
            ]);
            $powerBreakdown->items()->delete();
            $this->saveItems($powerBreakdown, $request->input('items', []));
        });

        \App\Services\Production\ProductionVoucherApprovalService::submitIfReady($voucher->id);

        return response()->json(['success' => 'Utility report updated successfully.'], 200);
    }

    public function destroy(Request $request, $id)
    {
        $powerBreakdown = PowerBreakdown::where('company_id', $request->company_id)->findOrFail($id);
        $powerBreakdown->delete(); // items cascade

        return response()->json(['success' => 'Utility report deleted successfully.'], 200);
    }

    /** Vouchers for the select: verified, not draft, no utility report yet (except the one being edited). */
    private function voucherOptions($companyId, $exceptId = null)
    {
        return ProductionVoucher::where('company_id', $companyId)
            ->where('verify_status', 'verified') // the utility report comes after the plant has verified the voucher
            ->where(fn($q) => $q->where('is_draft', 0)->orWhereNull('is_draft'))
            ->whereNotIn('id', PowerBreakdown::when($exceptId, fn($q) => $q->where('id', '!=', $exceptId))->pluck('production_voucher_id'))
            ->orderByDesc('prod_date')
            ->orderByDesc('id')
            ->get(['id', 'prod_no', 'prod_date', 'produced_qty_kg', 'net_total_output']);
    }

    private function sectionsHtml(ProductionVoucher $voucher, ?PowerBreakdown $powerBreakdown = null): string
    {
        $savedItems = $powerBreakdown ? $powerBreakdown->items->keyBy('plant_power_supply_id') : collect();

        // Active supplies + any inactive one already saved on this record
        $powerSupplies = PlantPowerSupply::where('company_id', $voucher->company_id)
            ->where(function ($q) use ($savedItems) {
                $q->where('status', 'active')->orWhereIn('id', $savedItems->keys()->filter());
            })
            ->orderBy('id')
            ->get();

        $plantBreakdowns = PlantBreakdown::with(['items.breakdownType', 'plant'])
            ->where('production_voucher_id', $voucher->id)
            ->orderBy('date')
            ->get();

        return view('management.production.utility_report.partials.sections', [
            'voucher' => $voucher,
            'producedQty' => (float) $voucher->produced_qty_kg,
            'powerSupplies' => $powerSupplies,
            'savedItems' => $savedItems,
            'plantBreakdowns' => $plantBreakdowns,
        ])->render();
    }

    private function validateForm(Request $request, $ignoreId = null): ProductionVoucher
    {
        $request->validate([
            'production_voucher_id' => [
                'required',
                Rule::exists('production_vouchers', 'id')->where('company_id', $request->company_id),
                Rule::exists('production_vouchers', 'id')->where('verify_status', 'verified'),
                Rule::unique('power_breakdowns', 'production_voucher_id')->ignore($ignoreId),
            ],
            'items' => 'required|array|min:1',
            'items.*.plant_power_supply_id' => 'required|exists:plant_power_supplies,id',
            'items.*.start_units' => 'required|numeric|min:0',
            'items.*.end_units' => 'required|numeric|min:0',
            'items.*.consumption_kwh' => 'required|numeric|min:0',
            'items.*.avg_unit_cost' => 'required|numeric|min:0',
            'items.*.total_prod_kgs' => 'required|numeric|min:0',
            'remarks' => 'nullable|string|max:1000',
        ], [
            'production_voucher_id.required' => 'Please select a Production Voucher.',
            'production_voucher_id.unique' => 'A utility report already exists for this Production Voucher.',
            'production_voucher_id.exists' => 'The Production Voucher must be verified before its utility report is made.',
            'items.required' => 'Please turn on at least one utility variable and fill its values.',
            'items.min' => 'Please turn on at least one utility variable and fill its values.',
            'items.*.start_units.required' => 'Start Units/Kwh is required in every utility variable that is turned on.',
            'items.*.end_units.required' => 'End Units/Kwh is required in every utility variable that is turned on.',
            'items.*.consumption_kwh.required' => 'Total Consumption/Kwh is required in every utility variable that is turned on.',
            'items.*.avg_unit_cost.required' => 'Avg Unit Cost is required in every utility variable that is turned on.',
            'items.*.total_prod_kgs.required' => 'Total Prod/Kgs is required in every utility variable that is turned on.',
            'items.*.*.numeric' => 'Section values must be numbers.',
            'items.*.*.min' => 'Section values cannot be negative.',
        ]);

        $voucher = ProductionVoucher::findOrFail($request->production_voucher_id);
        $producedQty = (float) $voucher->produced_qty_kg;
        $errors = [];
        $prodSum = 0;

        foreach ($request->input('items', []) as $i => $item) {
            $prodSum += is_numeric($item['total_prod_kgs'] ?? null) ? (float) $item['total_prod_kgs'] : 0;
            $name = PlantPowerSupply::find($item['plant_power_supply_id'])->name ?? 'Utility variable';
            $start = $item['start_units'] ?? null;
            $end = $item['end_units'] ?? null;
            if (is_numeric($start) && is_numeric($end) && (float) $end < (float) $start) {
                $errors["items.$i.end_units"] = "$name: End Units cannot be less than Start Units.";
            }
            if (is_numeric($item['total_prod_kgs'] ?? null) && (float) $item['total_prod_kgs'] > $producedQty) {
                $errors["items.$i.total_prod_kgs"] = "$name: Total Prod/Kgs cannot be more than the produced qty ("
                    . number_format($producedQty, 2) . ' kg).';
            }
        }

        // Sum of all sections must stay within the voucher qty
        if ($prodSum - $producedQty > 0.0001) {
            $errors['items'] = 'Total Prod/Kgs of all sections (' . number_format($prodSum, 2)
                . ' kg) cannot be more than the produced qty (' . number_format($producedQty, 2)
                . ' kg). Exceeded by ' . number_format($prodSum - $producedQty, 2) . ' kg.';
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $voucher;
    }

    /** Save rows; derived values are recalculated here, not trusted from the browser. */
    private function saveItems(PowerBreakdown $powerBreakdown, array $items): void
    {
        $num = fn($v) => is_numeric($v) ? (float) $v : null;

        foreach ($items as $item) {
            $start = $num($item['start_units'] ?? null);
            $end = $num($item['end_units'] ?? null);
            $kwh = ($start !== null && $end !== null) ? $end - $start : $num($item['consumption_kwh'] ?? null);
            $rate = $num($item['avg_unit_cost'] ?? null);
            $prod = $num($item['total_prod_kgs'] ?? null);

            // Skip fully empty sections
            if ($start === null && $end === null && $kwh === null && $rate === null) {
                continue;
            }

            $totalCost = ($kwh !== null && $rate !== null) ? $kwh * $rate : null;
            $perKg = ($totalCost !== null && $prod) ? $totalCost / $prod : null;
            $supply = PlantPowerSupply::find($item['plant_power_supply_id']);

            $powerBreakdown->items()->create([
                'plant_power_supply_id' => $supply?->id,
                'power_supply_name' => $supply?->name,
                'start_units' => $start,
                'end_units' => $end,
                'consumption_kwh' => $kwh,
                'consumption_mwh' => $kwh !== null ? $kwh / 1000 : null,
                'avg_unit_cost' => $rate,
                'total_cost' => $totalCost,
                'total_prod_kgs' => $prod,
                'per_kg_cost' => $perKg,
                'per_ton_cost' => $perKg !== null ? $perKg * 1000 : null,
            ]);
        }
    }
}

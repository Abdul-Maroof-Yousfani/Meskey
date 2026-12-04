<?php

namespace App\Http\Controllers\Fumigation;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Production\JobOrderRawMaterialQcController;
use App\Models\Master\FumigationCompany;
use App\Models\Production\JobOrder\JobOrderRawMaterialQcItem;
use App\Models\Fumigation\FumigationWorkOrder;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class ComplianceDecisionController extends Controller
{
    public function index()
    {
        return view('management.fumigation.compliance_decision.index');
    }

    /** Product-wise rows of the Job Order Raw Material QCs, one row per QC item. */
    public function getList(Request $request)
    {
        $query = JobOrderRawMaterialQcItem::with([
            'qc.jobOrder',
            'qc.location',
            'qc.items:id,job_order_rm_qc_id,suggested_quantity',
            'product',
            'arrivalLocation',
            'arrivalSubLocation',
            'fumigationWorkOrder:id,reference_type,reference_id,work_order_no',
        ])->whereHas('qc');

        // Decision filter: generate (default) = rows not marked "No"; no = only "No"; all = everything
        $decision = $request->input('decision', 'generate');
        if ($decision === 'no') {
            $query->where('fumigation_decision', JobOrderRawMaterialQcItem::FUMIGATION_DECISION_NO);
        } elseif ($decision !== 'all') {
            $query->where(function ($q) {
                $q->whereNull('fumigation_decision')
                    ->orWhere('fumigation_decision', '!=', JobOrderRawMaterialQcItem::FUMIGATION_DECISION_NO);
            });
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('qc', function ($qc) use ($search) {
                    $qc->where('qc_no', 'like', "%{$search}%")
                        ->orWhereHas('jobOrder', fn ($jo) => $jo->where('job_order_no', 'like', "%{$search}%"));
                })
                    ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('arrivalLocation', fn ($l) => $l->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('arrivalSubLocation', fn ($l) => $l->where('name', 'like', "%{$search}%"));
            });
        }

        $items = $query->orderByDesc('job_order_rm_qc_id')
            ->orderBy('id')
            ->paginate(request('per_page', 25))
            ->withQueryString();

        return view('management.fumigation.compliance_decision.getList', compact('items'));
    }

    /** Details of a single QC row (one commodity at one location / sub location). */
    public function show($id)
    {
        return view('management.fumigation.compliance_decision.show', $this->rowDetails($id));
    }

    /** Same row details, plus the fumigation company and inventory inputs. */
    public function generate($id)
    {
        $existing = FumigationWorkOrder::where('reference_type', JobOrderRawMaterialQcItem::class)
            ->where('reference_id', $id)->first();
        if ($existing) {
            return '<div class="alert alert-warning">Work order <strong>' . e($existing->work_order_no)
                . '</strong> is already generated for this row.</div>';
        }
        if (JobOrderRawMaterialQcItem::whereKey($id)->value('fumigation_decision') === JobOrderRawMaterialQcItem::FUMIGATION_DECISION_NO) {
            return '<div class="alert alert-warning">This row is marked <strong>No</strong> (fumigation not required).</div>';
        }

        $fumigationCompanies = FumigationCompany::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('management.fumigation.compliance_decision.show', $this->rowDetails($id) + [
            'generate' => true,
            'fumigationCompanies' => $fumigationCompanies,
            'fumigationTypes' => Setting::getFumigationTypes(),
            'workOrderDate' => date('Y-m-d'),
            'workOrderNo' => self::generateWorkOrderNumber(date('Y-m-d')),
        ]);
    }

    /** "No": the row will not be fumigated. Not allowed once a work order is generated. */
    public function markNo($id)
    {
        try {
            $item = DB::transaction(function () use ($id) {
                $item = JobOrderRawMaterialQcItem::whereKey($id)->lockForUpdate()->firstOrFail();

                $workOrderNo = FumigationWorkOrder::where('reference_type', JobOrderRawMaterialQcItem::class)
                    ->where('reference_id', $item->id)->value('work_order_no');
                if ($workOrderNo) {
                    throw new \RuntimeException("Work order {$workOrderNo} is already generated for this row.");
                }
                if ($item->fumigation_decision === JobOrderRawMaterialQcItem::FUMIGATION_DECISION_NO) {
                    throw new \RuntimeException('This row is already marked No.');
                }

                $item->update([
                    'fumigation_decision' => JobOrderRawMaterialQcItem::FUMIGATION_DECISION_NO,
                    'fumigation_decided_by' => auth()->user()->id,
                    'fumigation_decided_at' => now(),
                ]);

                return $item;
            });
        } catch (\Throwable $e) {
            return response()->json(['catchError' => $e->getMessage()]);
        }

        return response()->json(['success' => 'Marked as No: fumigation will not be done for this row.', 'data' => ['id' => $item->id]]);
    }

    /** Next work order number for the picked date (shown in the form). */
    public function getWorkOrderNumber(Request $request)
    {
        return response()->json([
            'success' => true,
            'work_order_no' => self::generateWorkOrderNumber($request->work_order_date ?: date('Y-m-d')),
        ]);
    }

    /** Save the work order generated from an RM QC row. */
    public function store(Request $request)
    {
        $request->validate([
            'reference_type' => ['required', Rule::in(FumigationWorkOrder::REFERENCE_TYPES)],
            'reference_id' => ['required', 'integer', function ($attribute, $value, $fail) use ($request) {
                $model = $request->reference_type;
                if (in_array($model, FumigationWorkOrder::REFERENCE_TYPES, true) && !$model::whereKey($value)->exists()) {
                    $fail('The selected record no longer exists.');
                }
            }],
            'work_order_date' => ['required', 'date'],
            'fumigation_by' => ['required', Rule::in(['internal', 'external'])],
            'fumigation_type' => ['required', Rule::in(Setting::getFumigationTypes())],
            'fumigation_company_id' => ['nullable', 'required_if:fumigation_by,external', 'exists:fumigation_companies,id'],
            'inventory_owner' => ['nullable', 'required_if:fumigation_by,external', Rule::in(['own', 'fumigation_company'])],
            'dosage' => ['nullable', 'string', 'max:100'],
            'quantity_mt' => ['nullable', 'integer', 'min:0'],
            'review' => ['nullable', 'string'],
        ], [
            'fumigation_company_id.required_if' => 'The fumigation company is required for external fumigation.',
            'inventory_owner.required_if' => 'The inventory is required for external fumigation.',
        ]);

        $isExternal = $request->fumigation_by === 'external';

        try {
            $workOrder = DB::transaction(function () use ($request, $isExternal) {
                // One work order per row: checked under a lock so a double click / two users can't both save
                $model = $request->reference_type;
                $reference = $model::whereKey($request->reference_id)->lockForUpdate()->first();
                if (($reference->fumigation_decision ?? null) === JobOrderRawMaterialQcItem::FUMIGATION_DECISION_NO) {
                    throw new \RuntimeException('This row is marked No (fumigation not required).');
                }
                $existing = FumigationWorkOrder::where('reference_type', $model)
                    ->where('reference_id', $request->reference_id)->first();
                if ($existing) {
                    throw new \RuntimeException("Work order {$existing->work_order_no} is already generated for this row.");
                }

                // Number is made again on save, so two users on the same date never get the same one
                return FumigationWorkOrder::create([
                    'reference_type' => $request->reference_type,
                    'reference_id' => $request->reference_id,
                    'company_id' => $request->company_id ?? auth()->user()?->company_id,
                    'work_order_no' => self::generateWorkOrderNumber($request->work_order_date),
                    'work_order_date' => $request->work_order_date,
                    'fumigation_by' => $request->fumigation_by,
                    'fumigation_type' => $request->fumigation_type,
                    'fumigation_company_id' => $isExternal ? $request->fumigation_company_id : null,
                    'inventory_owner' => $isExternal ? $request->inventory_owner : null,
                    'dosage' => $request->dosage,
                    'quantity_mt' => $request->filled('quantity_mt') ? (int) $request->quantity_mt : null,
                    'review' => $request->review,
                    'created_by' => auth()->user()->id,
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json(['catchError' => $e->getMessage()]);
        }

        return response()->json([
            'success' => "Work order {$workOrder->work_order_no} saved successfully.",
            'data' => $workOrder,
        ], 201);
    }

    /** FWO-<sequence of the date>-<dd-mm-YYYY>, e.g. FWO-001-04-12-2026; unique across all work orders. */
    public static function generateWorkOrderNumber($date): string
    {
        try {
            $datePart = Carbon::parse($date)->format('d-m-Y');
        } catch (\Exception $e) {
            $datePart = date('d-m-Y');
        }

        $prefix = 'FWO';
        $existing = FumigationWorkOrder::withTrashed()
            ->where('work_order_no', 'like', "{$prefix}-%-{$datePart}")
            ->lockForUpdate()
            ->pluck('work_order_no');

        $max = 0;
        $regex = '/^' . $prefix . '-(\d+)-' . preg_quote($datePart, '/') . '$/';
        foreach ($existing as $no) {
            if (preg_match($regex, $no, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        do {
            $max++;
            $candidate = $prefix . '-' . str_pad($max, 3, '0', STR_PAD_LEFT) . '-' . $datePart;
        } while (FumigationWorkOrder::withTrashed()->where('work_order_no', $candidate)->exists());

        return $candidate;
    }

    private function rowDetails($id): array
    {
        $item = JobOrderRawMaterialQcItem::with([
            'qc.jobOrder.product',
            'qc.location',
            'qc.items:id,job_order_rm_qc_id,suggested_quantity',
            'product',
            'arrivalLocation',
            'arrivalSubLocation',
            'parameters',
        ])->whereHas('qc')->findOrFail($id);

        $qc = $item->qc;
        $specs = JobOrderRawMaterialQcController::commoditySpecs($item->product_id);
        $qcTotalQty = (float) $qc->items->sum('suggested_quantity');
        $percentage = $qcTotalQty > 0 ? ((float) $item->suggested_quantity / $qcTotalQty) * 100 : 0;

        // Stock saved with the QC; QCs saved before this was added fall back to the live stock
        $locationStock = $item->location_stock !== null
            ? (float) $item->location_stock
            : JobOrderRawMaterialQcController::stockBalance($item->product_id, $qc->location_id, $item->arrival_location_id, $item->arrival_sub_location_id);

        return compact('item', 'qc', 'specs', 'percentage', 'locationStock');
    }
}

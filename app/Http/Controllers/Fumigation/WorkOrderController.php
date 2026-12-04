<?php

namespace App\Http\Controllers\Fumigation;

use App\Http\Controllers\Controller;
use App\Models\Fumigation\FumigationWorkOrder;
use App\Models\Product;
use App\Models\Production\JobOrder\JobOrderRawMaterialQcItem;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkOrderController extends Controller
{
    public function index()
    {
        return view('management.fumigation.work_order.index');
    }

    /** Work orders generated from Compliance Decision. */
    public function getList(Request $request)
    {
        $query = FumigationWorkOrder::with([
            'fumigationCompany:id,name',
            'reference' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    JobOrderRawMaterialQcItem::class => [
                        'qc:id,qc_no,job_order_id',
                        'qc.jobOrder:id,job_order_no',
                        'product:id,name',
                        'arrivalLocation:id,name',
                        'arrivalSubLocation:id,name',
                    ],
                ]);
            },
        ]);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('work_order_no', 'like', "%{$search}%")
                    ->orWhere('fumigation_type', 'like', "%{$search}%")
                    ->orWhere('dosage', 'like', "%{$search}%")
                    ->orWhereHas('fumigationCompany', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                    ->orWhereHasMorph('reference', [JobOrderRawMaterialQcItem::class], function ($item) use ($search) {
                        $item->whereHas('qc', fn ($qc) => $qc->where('qc_no', 'like', "%{$search}%"))
                            ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        $workOrders = $query->orderByDesc('work_order_date')
            ->orderByDesc('id')
            ->paginate(request('per_page', 25))
            ->withQueryString();

        return view('management.fumigation.work_order.getList', compact('workOrders'));
    }

    /** Work order details (read only) + status; on "completed" the completion / exposure inputs. */
    public function edit($id)
    {
        $workOrder = FumigationWorkOrder::with([
            'fumigationCompany:id,name',
            'items',
            'reference' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    JobOrderRawMaterialQcItem::class => [
                        'qc:id,qc_no,qc_date,job_order_id',
                        'qc.jobOrder:id,job_order_no',
                        'product:id,name',
                        'arrivalLocation:id,name',
                        'arrivalSubLocation:id,name',
                    ],
                ]);
            },
        ])->findOrFail($id);

        if ($workOrder->status === 'completed') {
            return '<div class="alert alert-warning">Work order <strong>' . e($workOrder->work_order_no)
                . '</strong> is completed and cannot be edited.</div>';
        }

        // Items for the line items (fumigation material is kept as general items)
        $items = Product::where('product_type', 'general_items')
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);

        return view('management.fumigation.work_order.edit', compact('workOrder', 'items'));
    }

    /** Save the status; on "completed" also the completion, exposure, dosage and items used. */
    public function update(Request $request, $id)
    {
        $workOrder = FumigationWorkOrder::findOrFail($id);

        if ($workOrder->status === 'completed') {
            return response()->json(['catchError' => "Work order {$workOrder->work_order_no} is completed and cannot be edited."]);
        }

        // Item rows left fully empty are ignored
        $rows = collect($request->input('items', []))
            ->filter(fn ($row) => filled($row['item_id'] ?? null) || filled($row['quantity'] ?? null))
            ->values();
        $request->merge(['items' => $rows->all()]);

        $completed = $request->status === 'completed';

        $request->validate([
            'status' => ['required', Rule::in(['pending', 'completed'])],
            'completion_date' => [Rule::requiredIf($completed), 'nullable', 'date'],
            'completion_time' => [Rule::requiredIf($completed), 'nullable', 'date_format:H:i'],
            'exposure_days' => [Rule::requiredIf($completed), 'nullable', 'integer', 'min:0'],
            'dosage' => ['nullable', 'string', 'max:100'],
            'items' => ['array'],
            'items.*.item_id' => ['required', 'integer'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
        ], [
            'items.*.item_id.required' => 'Select the item in row :position.',
            'items.*.quantity.required' => 'Enter the quantity in row :position.',
            'items.*.quantity.gt' => 'The quantity in row :position must be greater than 0.',
        ]);

        try {
            DB::transaction(function () use ($request, $workOrder, $completed, $rows) {
                if ($completed) {
                    $exposureEnd = Carbon::parse($request->completion_date . ' ' . $request->completion_time)
                        ->addDays((int) $request->exposure_days);

                    $workOrder->update([
                        'status' => 'completed',
                        'completion_date' => $request->completion_date,
                        'completion_time' => $request->completion_time,
                        'exposure_days' => (int) $request->exposure_days,
                        'exposure_end_at' => $exposureEnd,
                        'completion_dosage' => $request->dosage,
                    ]);
                } else {
                    // Back to pending: completion details no longer apply
                    $workOrder->update([
                        'status' => 'pending',
                        'completion_date' => null,
                        'completion_time' => null,
                        'exposure_days' => null,
                        'exposure_end_at' => null,
                        'completion_dosage' => null,
                    ]);
                }

                $workOrder->items()->delete();
                if ($completed) {
                    foreach ($rows as $row) {
                        $workOrder->items()->create([
                            'item_id' => (int) $row['item_id'],
                            'quantity' => $row['quantity'],
                        ]);
                    }
                }
            });
        } catch (\Throwable $e) {
            return response()->json(['catchError' => $e->getMessage()]);
        }

        return response()->json([
            'success' => "Work order {$workOrder->work_order_no} updated successfully.",
            'data' => $workOrder->fresh('items'),
        ]);
    }
}

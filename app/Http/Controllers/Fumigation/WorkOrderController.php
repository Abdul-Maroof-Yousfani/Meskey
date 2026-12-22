<?php

namespace App\Http\Controllers\Fumigation;

use App\Http\Controllers\Controller;
use App\Models\Fumigation\FumigationRequest;
use App\Models\Fumigation\FumigationWorkOrder;
use App\Models\Product;
use App\Traits\ChecksViewManagePermission;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class WorkOrderController extends Controller
{
    use ChecksViewManagePermission;

    // View: list + View popup; manage: also Edit (status / completion)
    protected const VIEW_PERMISSION = 'view_fumigation_work_order';
    protected const MANAGE_PERMISSION = 'manage_fumigation_work_order';

    public function index()
    {
        $this->authorizeView();

        return view('management.fumigation.work_order.index');
    }

    /** Work orders generated from Fumigation Request. */
    public function getList(Request $request)
    {
        $this->authorizeView();

        $query = FumigationWorkOrder::with(array_merge([
            'fumigationCompany:id,name',
            'parentWorkOrder:id,work_order_no',
            'childWorkOrders:id,parent_work_order_id,work_order_no',
            'fumigationRequest',
        ], FumigationRequest::detailRelations('fumigationRequest.')));

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('work_order_no', 'like', "%{$search}%")
                    ->orWhere('fumigation_type', 'like', "%{$search}%")
                    ->orWhere('dosage', 'like', "%{$search}%")
                    ->orWhereHas('fumigationCompany', fn ($c) => $c->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('fumigationRequest', fn ($r) => $r->search($search));
            });
        }

        $workOrders = $query->orderByDesc('work_order_date')
            ->orderByDesc('id')
            ->paginate(request('per_page', 25))
            ->withQueryString();

        $canManage = $this->canManage();

        return view('management.fumigation.work_order.getList', compact('workOrders', 'canManage'));
    }

    /** Same popup as edit, read only (completed work orders too). */
    public function show($id)
    {
        $this->authorizeView();

        $workOrder = $this->findWithDetails($id);
        $items = $this->itemOptions();
        $readOnly = true;

        return view('management.fumigation.work_order.edit', compact('workOrder', 'items', 'readOnly'));
    }

    /** Work order details (read only) + status; on "completed" the completion / exposure inputs. */
    public function edit($id)
    {
        $this->authorizeManage();

        $workOrder = $this->findWithDetails($id);

        if ($workOrder->status === 'completed') {
            return '<div class="alert alert-warning">Work order <strong>' . e($workOrder->work_order_no)
                . '</strong> is completed and cannot be edited.</div>';
        }

        $items = $this->itemOptions();
        $readOnly = false;

        return view('management.fumigation.work_order.edit', compact('workOrder', 'items', 'readOnly'));
    }

    private function findWithDetails($id): FumigationWorkOrder
    {
        return FumigationWorkOrder::with(array_merge([
            'fumigationCompany:id,name',
            'items',
            'fumigationRequest',
        ], FumigationRequest::detailRelations('fumigationRequest.')))->findOrFail($id);
    }

    /** Items for the line items (fumigation material is kept as general items). */
    private function itemOptions()
    {
        return Product::where('product_type', 'general_items')
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    /** Save the status; on "completed" also the completion, exposure, dosage and items used. */
    public function update(Request $request, $id)
    {
        $this->authorizeManage();

        $workOrder = FumigationWorkOrder::findOrFail($id);

        if ($workOrder->status === 'completed') {
            return response()->json(['catchError' => "Work order {$workOrder->work_order_no} is completed and cannot be edited."]);
        }

        // Item rows left fully empty are ignored; none for external + company inventory
        $rows = collect($workOrder->usesOwnItems() ? $request->input('items', []) : [])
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
                        'completed_by' => auth()->user()->id,
                        'completed_at' => now(),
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
                        'completed_by' => null,
                        'completed_at' => null,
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

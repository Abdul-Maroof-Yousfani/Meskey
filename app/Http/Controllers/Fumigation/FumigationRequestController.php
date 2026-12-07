<?php

namespace App\Http\Controllers\Fumigation;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Production\JobOrderRawMaterialQcController;
use App\Models\Master\ArrivalLocation;
use App\Models\Master\ArrivalSubLocation;
use App\Models\Master\CompanyLocation;
use App\Models\Master\FumigationCompany;
use App\Models\Product;
use App\Models\Production\JobOrder\JobOrderRawMaterialQcItem;
use App\Models\Fumigation\FumigationRequest;
use App\Models\Fumigation\FumigationWorkOrder;
use App\Models\Setting;
use App\Traits\ChecksViewManagePermission;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class FumigationRequestController extends Controller
{
    use ChecksViewManagePermission;

    // Manage: create requests, see only own custom requests. View: all rows (read only).
    // Decision maker: all rows + Generate / No. Everyone (except super-admin) only at assigned locations.
    protected const VIEW_PERMISSION = 'view_fumigation_request';
    protected const MANAGE_PERMISSION = 'manage_fumigation_request';
    protected const DECISION_PERMISSION = 'fumigation_request_decision_maker';

    public function index()
    {
        $this->authorizeView();
        $canCreate = $this->canCreate();

        return view('management.fumigation.fumigation_request.index', compact('canCreate'));
    }

    /* ---------------- Access ---------------- */

    private function canDecide(): bool
    {
        return $this->hasPagePermission(self::DECISION_PERMISSION);
    }

    private function canCreate(): bool
    {
        return $this->canManage() || $this->canDecide();
    }

    /** View / decision maker see every row of their locations; manage only sees own custom requests. */
    private function canSeeAllRows(): bool
    {
        return $this->canDecide() || $this->hasPagePermission(self::VIEW_PERMISSION);
    }

    /** Page access: view, manage or decision maker. */
    protected function authorizeView(): void
    {
        abort_unless($this->canManage() || $this->canSeeAllRows(), 403, 'You do not have permission to view this page.');
    }

    private function authorizeCreate(): void
    {
        abort_unless($this->canCreate(), 403, 'You do not have permission to create a fumigation request.');
    }

    private function authorizeDecide(): void
    {
        abort_unless($this->canDecide(), 403, 'You do not have permission to take a fumigation decision.');
    }

    /** Requests the user may see (list, view, generate, no). */
    private function visibleRequests()
    {
        $query = FumigationRequest::query()->activeSource();

        $user = auth()->user();
        if ($user?->user_type === 'super-admin') {
            return $query;
        }

        // Only the user's assigned company locations (e.g. Port Qasim)
        $query->forLocations(FumigationWorkOrder::userLocationIds($user));

        if (!$this->canSeeAllRows()) {
            // Manage only: own custom requests
            $query->whereNull('reference_type')->where('created_by', $user->id);
        }

        return $query;
    }

    /** Fumigation requests: one row per RM QC item (and custom requests). */
    public function getList(Request $request)
    {
        $this->authorizeView();

        $query = $this->visibleRequests()->with(array_merge(FumigationRequest::detailRelations(), [
            // QC total for the % column
            'reference' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    JobOrderRawMaterialQcItem::class => [
                        'qc:id,qc_no,qc_date,job_order_id,location_id',
                        'qc.jobOrder:id,job_order_no',
                        'qc.location:id,name',
                        'qc.items:id,job_order_rm_qc_id,suggested_quantity',
                        'product:id,name',
                        'arrivalLocation:id,name',
                        'arrivalSubLocation:id,name',
                    ],
                ]);
            },
            'fumigationWorkOrder:id,fumigation_request_id,parent_work_order_id,work_order_no',
            'createdBy:id,name',
        ]));

        // Decision filter: generate (default) = rows not marked "No"; no = only "No"; all = everything
        $decision = $request->input('decision', 'generate');
        if ($decision === 'no') {
            $query->where('fumigation_decision', FumigationRequest::DECISION_NO);
        } elseif ($decision !== 'all') {
            $query->where(function ($q) {
                $q->whereNull('fumigation_decision')
                    ->orWhere('fumigation_decision', '!=', FumigationRequest::DECISION_NO);
            });
        }

        if ($request->filled('search')) {
            $query->search($request->search);
        }

        $items = $query->orderByDesc('id')
            ->paginate(request('per_page', 25))
            ->withQueryString();

        $canDecide = $this->canDecide();

        return view('management.fumigation.fumigation_request.getList', compact('items', 'canDecide'));
    }

    /** Custom request form: location, sub location, gala, commodity and quantity (MT). */
    public function create()
    {
        $this->authorizeCreate();

        $companyLocations = $this->userCompanyLocations();
        $commodities = Product::whereIn('product_type', ['raw_material', 'finish_good'])
            ->where('status', 'active')
            ->orderBy('name')
            ->get(['id', 'name']);
        $requestDate = date('Y-m-d');
        $requestNo = FumigationRequest::generateRequestNo($requestDate);

        return view('management.fumigation.fumigation_request.create', compact('companyLocations', 'commodities', 'requestDate', 'requestNo'));
    }

    /** Sub locations (arrival locations) and galas (arrival sub locations) of a company location. */
    public function locationOptions(Request $request)
    {
        $this->authorizeCreate();

        $companyLocationId = (int) $request->company_location_id;
        if (!$this->userCompanyLocations()->contains('id', $companyLocationId)) {
            return response()->json(['sub_locations' => [], 'galas' => []]);
        }

        return response()->json([
            'sub_locations' => ArrivalLocation::where('company_location_id', $companyLocationId)
                ->where('status', 'active')->orderBy('name')->get(['id', 'name']),
            'galas' => ArrivalSubLocation::where('company_location_id', $companyLocationId)
                ->where('status', 'active')->orderBy('name')->get(['id', 'name', 'arrival_location_id']),
        ]);
    }

    /** Save a custom request (no model / id; details on the request itself). */
    public function store(Request $request)
    {
        $this->authorizeCreate();

        $allowedLocationIds = $this->userCompanyLocations()->pluck('id')->all();

        $request->validate([
            'request_date' => ['required', 'date'],
            'company_location_id' => ['required', 'integer', Rule::in($allowedLocationIds)],
            'arrival_location_id' => ['required', 'integer',
                Rule::exists('arrival_locations', 'id')->where('company_location_id', $request->company_location_id)],
            'arrival_sub_location_id' => ['required', 'integer',
                Rule::exists('arrival_sub_locations', 'id')->where('arrival_location_id', $request->arrival_location_id)],
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'quantity_mt' => ['required', 'numeric', 'gt:0'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'company_location_id.in' => 'You do not have access to the selected location.',
            'arrival_location_id.exists' => 'The selected sub location does not belong to the location.',
            'arrival_sub_location_id.exists' => 'The selected gala does not belong to the sub location.',
        ], [
            'company_location_id' => 'location',
            'arrival_location_id' => 'sub location',
            'arrival_sub_location_id' => 'gala',
            'product_id' => 'commodity',
            'quantity_mt' => 'quantity (MT)',
        ]);

        try {
            $fumigationRequest = DB::transaction(function () use ($request) {
                // Number is made again on save, so two users on the same date never get the same one
                return FumigationRequest::create([
                    'company_id' => $request->company_id ?? auth()->user()?->company_id,
                    'request_no' => FumigationRequest::generateRequestNo($request->request_date),
                    'request_date' => $request->request_date,
                    'product_id' => $request->product_id,
                    // Saved in kgs (same as the RM QC rows)
                    'quantity' => round((float) $request->quantity_mt * 1000, 2),
                    'company_location_id' => $request->company_location_id,
                    'arrival_location_id' => $request->arrival_location_id,
                    'arrival_sub_location_id' => $request->arrival_sub_location_id,
                    'remarks' => $request->remarks,
                    'created_by' => auth()->user()->id,
                    'updated_by' => auth()->user()->id,
                ]);
            });
        } catch (\Throwable $e) {
            return response()->json(['catchError' => $e->getMessage()]);
        }

        return response()->json([
            'success' => "Fumigation request {$fumigationRequest->request_no} generated successfully.",
            'data' => $fumigationRequest,
        ], 201);
    }

    /** Company locations of the user (all active ones for a super-admin). */
    private function userCompanyLocations()
    {
        $query = CompanyLocation::where('status', 'active')->orderBy('name');
        if (auth()->user()?->user_type !== 'super-admin') {
            $query->whereIn('id', FumigationWorkOrder::userLocationIds());
        }

        return $query->get(['id', 'name']);
    }

    /** Details of a single request (one commodity at one location / sub location). */
    public function show($id)
    {
        $this->authorizeView();

        return view('management.fumigation.fumigation_request.show', $this->rowDetails($id));
    }

    /** Same row details, plus the fumigation company and inventory inputs. */
    public function generate($id)
    {
        $this->authorizeDecide();
        // Only a row the user may see (own locations)
        $this->visibleRequests()->findOrFail($id);

        $existing = FumigationWorkOrder::where('fumigation_request_id', $id)->first();
        if ($existing) {
            return '<div class="alert alert-warning">Work order <strong>' . e($existing->work_order_no)
                . '</strong> is already generated for this row.</div>';
        }
        if (FumigationRequest::whereKey($id)->value('fumigation_decision') === FumigationRequest::DECISION_NO) {
            return '<div class="alert alert-warning">This row is marked <strong>No</strong> (fumigation not required).</div>';
        }

        $fumigationCompanies = FumigationCompany::where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('management.fumigation.fumigation_request.show', $this->rowDetails($id) + [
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
        $this->authorizeDecide();

        try {
            $item = DB::transaction(function () use ($id) {
                $item = $this->visibleRequests()->whereKey($id)->lockForUpdate()->firstOrFail();

                $workOrderNo = FumigationWorkOrder::where('fumigation_request_id', $item->id)->value('work_order_no');
                if ($workOrderNo) {
                    throw new \RuntimeException("Work order {$workOrderNo} is already generated for this row.");
                }
                if ($item->isMarkedNo()) {
                    throw new \RuntimeException('This row is already marked No.');
                }

                $item->update([
                    'fumigation_decision' => FumigationRequest::DECISION_NO,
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
        $this->authorizeDecide();

        return response()->json([
            'success' => true,
            'work_order_no' => self::generateWorkOrderNumber($request->work_order_date ?: date('Y-m-d')),
        ]);
    }

    /** Save the work order generated from a request. */
    public function storeWorkOrder(Request $request)
    {
        $this->authorizeDecide();

        $request->validate([
            'fumigation_request_id' => ['required', 'integer', Rule::exists('fumigation_requests', 'id')->whereNull('deleted_at')],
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
                $fumigationRequest = $this->visibleRequests()->whereKey($request->fumigation_request_id)->lockForUpdate()->firstOrFail();
                if ($fumigationRequest->isMarkedNo()) {
                    throw new \RuntimeException('This row is marked No (fumigation not required).');
                }
                $existing = FumigationWorkOrder::where('fumigation_request_id', $fumigationRequest->id)->first();
                if ($existing) {
                    throw new \RuntimeException("Work order {$existing->work_order_no} is already generated for this row.");
                }

                // Number is made again on save, so two users on the same date never get the same one
                return FumigationWorkOrder::create([
                    'fumigation_request_id' => $fumigationRequest->id,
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

    /** Request details; an RM QC request also gets its QC, parameters, % and stock. */
    private function rowDetails($id): array
    {
        $fumigationRequest = $this->visibleRequests()->with(array_merge(FumigationRequest::detailRelations(), [
            'reference' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    JobOrderRawMaterialQcItem::class => [
                        'qc.jobOrder.product',
                        'qc.location',
                        'qc.items:id,job_order_rm_qc_id,suggested_quantity',
                        'product',
                        'arrivalLocation',
                        'arrivalSubLocation',
                        'parameters',
                    ],
                ]);
            },
        ]))->findOrFail($id);

        $item = $fumigationRequest->reference instanceof JobOrderRawMaterialQcItem ? $fumigationRequest->reference : null;
        $qc = $item?->qc;
        $specs = [];
        $percentage = 0;
        $locationStock = null;

        if ($item) {
            $specs = JobOrderRawMaterialQcController::commoditySpecs($item->product_id);
            $qcTotalQty = (float) $qc->items->sum('suggested_quantity');
            $percentage = $qcTotalQty > 0 ? ((float) $item->suggested_quantity / $qcTotalQty) * 100 : 0;

            // Stock saved with the QC; QCs saved before this was added fall back to the live stock
            $locationStock = $item->location_stock !== null
                ? (float) $item->location_stock
                : JobOrderRawMaterialQcController::stockBalance($item->product_id, $qc->location_id, $item->arrival_location_id, $item->arrival_sub_location_id);
        }

        return compact('fumigationRequest', 'item', 'qc', 'specs', 'percentage', 'locationStock');
    }
}

<?php

namespace App\Http\Controllers\Reports\Arrival;

use App\Http\Controllers\Controller;
use App\Models\Arrival\ArrivalTicket;
use App\Models\Master\ArrivalCompulsoryQcParam;
use App\Models\Master\CompanyLocation;
use App\Models\Master\Miller;
use App\Models\Master\ProductSlabType;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use App\Services\ArrivalDashboardService;

class QcAnalysisReportController extends Controller
{
    public function index()
    {
        $commodities = Product::all();
        $millers = Miller::all();
        $product_slab_types = ProductSlabType::getForArrivalReport();
        $arrival_compulsory_qc_params = ArrivalCompulsoryQcParam::get();
        $locations = CompanyLocation::when(auth()->user()->user_type != 'super-admin', function ($q) {
            return $q->whereIn('id', getUserCurrentCompanyLocations());
        })->get();

        return view('management.reports.arrival.qc-analysis.index', compact('commodities', 'millers', 'locations', 'product_slab_types', 'arrival_compulsory_qc_params'));
    }

    public function getList(Request $request)
    {
        ini_set('memory_limit', '512M');
        ini_set('max_execution_time', 300);

        $arrival_compulsory_qc_params = ArrivalCompulsoryQcParam::get();

        $authUser = auth()->user();
        $isSuperAdmin = $authUser && $authUser->user_type === 'super-admin';
        $isOutSourcePurchaser = false;
        $decisionUserIds = [];
        if (!$isSuperAdmin && $authUser) {
            [$isOutSourcePurchaser, $decisionUserIds] = app(ArrivalDashboardService::class)
                ->resolveOutSourcePurchaserContext($authUser, $authUser->current_company_id);
        }

        // Only what getQcAnalysis.blade.php shows. Loading every relation (and the slab type / qc param model
        // of every QC result, for two samplings per ticket) ran out of memory on a big date range.
        $userColumns = fn ($q) => $q->select('id', 'name');

        $tickets = ArrivalTicket::select(
            'arrival_tickets.id',
            'arrival_tickets.unique_no',
            'arrival_tickets.created_at',
            'arrival_tickets.first_qc_status',
            'arrival_tickets.qc_product',
            'arrival_tickets.product_id'
        )
            ->with([
                'qcProduct:id,name',
                'lastInitialSampling' => function ($q) use ($userColumns) {
                    $q->select(
                        'arrival_sampling_requests.id',
                        'arrival_sampling_requests.arrival_ticket_id',
                        'arrival_sampling_requests.created_at',
                        'arrival_sampling_requests.sample_taken_by',
                        'arrival_sampling_requests.done_by',
                        'arrival_sampling_requests.approved_by',
                        'arrival_sampling_requests.approved_status',
                        'arrival_sampling_requests.decision_making',
                        'arrival_sampling_requests.remark'
                    )->where('is_done', 'yes')->with([
                        'takenByUser' => $userColumns,
                        'approvedByUser' => $userColumns,
                        'doneByUser' => $userColumns,
                        // QC result values are read separately as plain arrays (qcResultValues)
                    ]);
                },
                // Only used for "Taken By" when the last sampling has no one
                'firstInitialSampling' => function ($q) use ($userColumns) {
                    $q->select(
                        'arrival_sampling_requests.id',
                        'arrival_sampling_requests.arrival_ticket_id',
                        'arrival_sampling_requests.sample_taken_by'
                    )->with(['takenByUser' => $userColumns]);
                },
            ])
            ->withCount(['arrivalSamplingRequests as inner_samples_count' => function ($q) {
                $q->where('sampling_type', 'inner');
            }])
            ->when($request->filled('truck_no'), function ($q) use ($request) {
                return $q->where('arrival_tickets.truck_no', 'like', '%' . $request->truck_no . '%');
            })
            ->when($request->filled('bilty_no'), function ($q) use ($request) {
                return $q->where('arrival_tickets.bilty_no', 'like', '%' . $request->bilty_no . '%');
            })
            ->when($request->filled('arrival_ticket_no'), function ($q) use ($request) {
                return $q->where('arrival_tickets.unique_no', 'like', '%' . $request->arrival_ticket_no . '%');
            })
            ->when($request->filled('commodity_id'), function ($q) use ($request) {
                return $q->where(function ($subQuery) use ($request) {
                    $subQuery->whereHas('qcProduct', function ($query) use ($request) {
                        $query->whereIn('id', (array)$request->commodity_id);
                    })->orWhereHas('product', function ($query) use ($request) {
                        $query->whereIn('id', (array)$request->commodity_id);
                    });
                });
            })
            ->when($request->filled('miller_id'), function ($q) use ($request) {
                return $q->where('arrival_tickets.miller_id', $request->miller_id);
            })
            ->when($request->filled('sauda_type_id'), function ($q) use ($request) {
                return $q->where('arrival_tickets.sauda_type_id', $request->sauda_type_id);
            })
            ->when($request->filled('company_location_id'), function ($q) use ($request) {
                return $q->whereIn('arrival_tickets.location_id', (array)$request->company_location_id);
            })
            ->when($request->filled('supplier_id'), function ($q) use ($request) {
                return $q->where('arrival_tickets.accounts_of_id', $request->supplier_id);
            })
            ->when($request->filled('daterange'), function ($q) use ($request) {
                $dates = explode(' - ', $request->daterange);
                if (count($dates) == 2) {
                    $startDate = \Carbon\Carbon::createFromFormat('m/d/Y', trim($dates[0]))->format('Y-m-d');
                    $endDate = \Carbon\Carbon::createFromFormat('m/d/Y', trim($dates[1]))->format('Y-m-d');
                    return $q->whereDate('arrival_tickets.created_at', '>=', $startDate)
                        ->whereDate('arrival_tickets.created_at', '<=', $endDate);
                }
            })
            ->when($isOutSourcePurchaser, function ($q) use ($decisionUserIds) {
                return $q->whereIn('arrival_tickets.decision_id', $decisionUserIds);
            })
            ->when(auth()->user()->user_type != 'super-admin', function ($q) {
                return $q->whereIn('arrival_tickets.location_id', getUserCurrentCompanyLocations());
            })
            ->orderBy('arrival_tickets.created_at', 'asc')
            ->get();

        $commodityIds = $tickets->pluck('qc_product')
            ->merge($tickets->pluck('product_id'))
            ->filter()
            ->unique()
            ->values()
            ->toArray();

        if (empty($commodityIds) && $request->filled('commodity_id')) {
            $commodityIds = (array) $request->commodity_id;
        }

        $product_slab_types = ProductSlabType::getForCommodities($commodityIds);

        [$slabValues, $compulsoryValues] = $this->qcResultValues(
            $tickets->pluck('lastInitialSampling.id')->filter()->unique()->values()->all()
        );

        return view('management.reports.arrival.qc-analysis.getQcAnalysis', compact(
            'tickets',
            'product_slab_types',
            'arrival_compulsory_qc_params',
            'slabValues',
            'compulsoryValues'
        ));
    }

    /**
     * QC values of the given samplings as plain arrays (no models: there are tens of thousands of result rows):
     *   $slabValues[sampling id][product_slab_type_id] = actual checklist value
     *   $compulsoryValues[sampling id][arrival_compulsory_qc_param_id] = compulsory checklist value
     * Rows are read in id order, so a later row of the same type wins (as with the old model loop).
     */
    private function qcResultValues(array $samplingIds): array
    {
        $slabValues = [];
        $compulsoryValues = [];

        // Some databases do not have this column; the report then shows 0 (the model gave null before too)
        $hasActualValue = Schema::hasColumn('arrival_sampling_results', 'actual_checklist_value');

        foreach (array_chunk($samplingIds, 1000) as $ids) {
            DB::table('arrival_sampling_results')
                ->whereIn('arrival_sampling_request_id', $ids)
                ->whereNotNull('product_slab_type_id')
                ->orderBy('id')
                ->select(array_filter([
                    'arrival_sampling_request_id',
                    'product_slab_type_id',
                    $hasActualValue ? 'actual_checklist_value' : null,
                ]))
                ->get()
                ->each(function ($row) use (&$slabValues) {
                    $slabValues[$row->arrival_sampling_request_id][$row->product_slab_type_id] = $row->actual_checklist_value ?? null;
                });

            DB::table('arrival_sampling_results_for_compulsury')
                ->whereIn('arrival_sampling_request_id', $ids)
                ->whereNotNull('arrival_compulsory_qc_param_id')
                ->orderBy('id')
                ->select('arrival_sampling_request_id', 'arrival_compulsory_qc_param_id', 'compulsory_checklist_value')
                ->get()
                ->each(function ($row) use (&$compulsoryValues) {
                    $compulsoryValues[$row->arrival_sampling_request_id][$row->arrival_compulsory_qc_param_id] = $row->compulsory_checklist_value;
                });
        }

        return [$slabValues, $compulsoryValues];
    }
}

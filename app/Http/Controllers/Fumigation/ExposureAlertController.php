<?php

namespace App\Http\Controllers\Fumigation;

use App\Http\Controllers\Controller;
use App\Models\Fumigation\FumigationWorkOrder;
use App\Models\Production\JobOrder\JobOrderRawMaterialQcItem;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Http\Request;

class ExposureAlertController extends Controller
{
    public function index()
    {
        return view('management.fumigation.exposure_alert.index');
    }

    /** Completed work orders with their exposure end, the nearest end first. */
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
        ])
            ->where('status', 'completed')
            ->whereNotNull('exposure_end_at');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('work_order_no', 'like', "%{$search}%")
                    ->orWhere('fumigation_type', 'like', "%{$search}%")
                    ->orWhereHasMorph('reference', [JobOrderRawMaterialQcItem::class], function ($item) use ($search) {
                        $item->whereHas('qc', fn ($qc) => $qc->where('qc_no', 'like', "%{$search}%"))
                            ->orWhereHas('product', fn ($p) => $p->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('arrivalLocation', fn ($l) => $l->where('name', 'like', "%{$search}%"))
                            ->orWhereHas('arrivalSubLocation', fn ($l) => $l->where('name', 'like', "%{$search}%"));
                    });
            });
        }

        $workOrders = $query->orderBy('exposure_end_at')
            ->paginate(request('per_page', 25))
            ->withQueryString();

        return view('management.fumigation.exposure_alert.getList', compact('workOrders'));
    }
}

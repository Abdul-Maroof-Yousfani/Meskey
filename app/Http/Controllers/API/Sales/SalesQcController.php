<?php

namespace App\Http\Controllers\API\Sales;

use App\Http\Controllers\Sales\SalesQcController as WebSalesQcController;
use App\Models\Sales\SalesQc;
use App\Models\Sales\LoadingProgramItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class SalesQcController extends QcApiController
{
    public function __construct(WebSalesQcController $web)
    {
        parent::__construct($web, 'sales-qc', 'Sales QC');
    }

    protected function tickets(): Builder
    {
        return LoadingProgramItem::availableForSalesQc();
    }

    protected function qcs(): Builder
    {
        return SalesQc::query();
    }

    /** Same status as the web list: a rejection first waits for approval. */
    protected function qcStatus(Model $qc): string
    {
        if ($qc->status !== 'reject') {
            return 'accepted';
        }

        return ($qc->am_approval_status ?? 'pending') === 'pending' ? 'pending_approval' : 'rejected';
    }
}

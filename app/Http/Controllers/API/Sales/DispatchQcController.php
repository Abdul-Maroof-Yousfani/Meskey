<?php

namespace App\Http\Controllers\API\Sales;

use App\Http\Controllers\Sales\DispatchQCController as WebDispatchQCController;
use App\Models\Sales\DispatchQc;
use App\Models\Sales\LoadingProgramItem;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class DispatchQcController extends QcApiController
{
    public function __construct(WebDispatchQCController $web)
    {
        parent::__construct($web, 'dispatch-qc', 'Dispatch QC');
    }

    protected function tickets(): Builder
    {
        return LoadingProgramItem::availableForDispatchQc();
    }

    protected function qcs(): Builder
    {
        return DispatchQc::query();
    }

    protected function qcStatus(Model $qc): string
    {
        return $qc->status === 'accept' ? 'accepted' : 'rejected';
    }
}

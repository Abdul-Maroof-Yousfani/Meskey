{{-- List cell lines: which work order $wo was re-fumigated from, and which one was generated from it --}}
@if($wo->parentWorkOrder)
    <br><small class="text-info" title="Generated after the un-success result of {{ $wo->parentWorkOrder->work_order_no }} was approved">
        <i class="ft-corner-down-right"></i> Re-fumigation of {{ $wo->parentWorkOrder->work_order_no }}
    </small>
@endif
@foreach($wo->childWorkOrders as $child)
    <br><small class="text-warning" title="Re-fumigation work order generated from this one">
        <i class="ft-repeat"></i> Re-fumigated: {{ $child->work_order_no }}
    </small>
@endforeach

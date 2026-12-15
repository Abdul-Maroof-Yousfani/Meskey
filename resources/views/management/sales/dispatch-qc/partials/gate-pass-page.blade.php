{{-- One gate pass sheet. $DispatchQc, $copy: copy name printed under the title --}}
@php
    $ticket = $DispatchQc->loadingProgramItem;
    $loadingSlip = $ticket?->loadingSlip;
    $program = $ticket?->loadingProgram;

    $saleOrders = $ticket?->saleOrders ?? collect();
    if ($saleOrders->isEmpty()) {
        $saleOrders = collect([$program?->saleOrder])->filter();
    }

    $deliveryOrders = $ticket?->deliveryOrders ?? collect();
    if ($deliveryOrders->isEmpty()) {
        $deliveryOrders = collect([$program?->deliveryOrder])->filter();
    }
    $firstDo = $deliveryOrders->first();

    $doNumbers = $deliveryOrders
        ->map(fn($do) => $do->do_no_with_ref . ($do->is_auto_created_from_so ? ' (Dummy DO)' : ''))
        ->implode(', ');
    $labour = ['paid' => 'Paid', 'not_paid' => 'Not Paid'][$loadingSlip?->labour] ?? 'N/A';

    $leftFields = [
        'Date:' => $DispatchQc->created_at->format('d/m/Y'),
        'SO #:' => $saleOrders->pluck('reference_no')->implode(', ') ?: 'N/A',
        'Commodity #:' => $DispatchQc->commodity ?? ($firstDo?->delivery_order_data->first()?->item?->name ?? 'N/A'),
        'Trucks No.:' => $ticket?->truck_number ?? 'N/A',
        'No. of Bags:' => $loadingSlip?->no_of_bags ?? 'N/A',
        'Loader Name:' => $labour,
        'Net Weight:' => number_format($loadingSlip?->secondWeighbridge?->net_weight ?? 0),
        'Location:' => $DispatchQc->factory ?? ($ticket?->arrivalLocation?->name ?? 'N/A'),
    ];
    $rightFields = [
        'G.P. NO. :' => $DispatchQc->id + 3000,
        'Party Name:' => $DispatchQc->customer ?? ($firstDo?->customer?->name ?? 'N/A'),
        'Delivery Order No.:' => $doNumbers ?: 'N/A',
        'Container No.:' => $ticket?->container_number ?? '0',
        'Bag Packing:' => $ticket?->packing ?? 'N/A',
        'Prepared By:' => 'Factory',
        'Gala:' => $DispatchQc->gala ?? ($ticket?->subArrivalLocation?->name ?? 'N/A'),
    ];
@endphp

<div class="page">
    @include('management.sales.print.header')

    <div class="iso-code">ISO Code: MFT/QR/033</div>

    <div class="pass-title-section">
        <div class="pass-title">LOCAL GATE PASS</div>
        <div class="pass-subtitle">{{ $copy }}</div>
    </div>

    <div class="main-content">
        @foreach ([$leftFields, $rightFields] as $fields)
            <div>
                @foreach ($fields as $label => $value)
                    <div class="field-row">
                        <div class="field-label">{{ $label }}</div>
                        <div class="field-value">{{ $value }}</div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>

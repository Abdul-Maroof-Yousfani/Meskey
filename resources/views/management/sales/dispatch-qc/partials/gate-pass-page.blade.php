{{-- One gate pass sheet. $DispatchQc, $copy: copy name printed on top --}}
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

    $rows = [
        ['G.P. No.', $DispatchQc->id + 3000, 'Date', $DispatchQc->created_at->format('d/m/Y')],
        ['Party Name', $DispatchQc->customer ?? ($firstDo?->customer?->name ?? 'N/A'), 'Truck No.', $ticket?->truck_number ?? 'N/A'],
        ['Commodity', $DispatchQc->commodity ?? ($firstDo?->delivery_order_data->first()?->item?->name ?? 'N/A'), 'Container No.', $ticket?->container_number ?? '0'],
        ['SO #', $saleOrders->pluck('reference_no')->implode(', ') ?: 'N/A', 'Delivery Order No.', $doNumbers ?: 'N/A'],
        ['No. of Bags', $loadingSlip?->no_of_bags ?? 'N/A', 'Bag Packing', $ticket?->packing ?? 'N/A'],
        ['Net Weight', number_format($loadingSlip?->secondWeighbridge?->net_weight ?? 0), 'Labour', $labour],
        ['Location', $DispatchQc->factory ?? ($ticket?->arrivalLocation?->name ?? 'N/A'), 'Gala', $DispatchQc->gala ?? ($ticket?->subArrivalLocation?->name ?? 'N/A')],
    ];
@endphp

<div class="page">
    @include('management.sales.print.header')

    <div class="title-bar">
        <div class="copy-name"><span>{{ $copy }}</span></div>
        <div class="title">LOCAL GATE PASS</div>
        <div class="iso-code">ISO Code: MFT/QR/033</div>
    </div>

    @include('management.sales.print.details', ['rows' => $rows])

    {{-- <table class="signatures">
        <tr>
            <th>Confirmed From</th>
            <th>Contact Number</th>
            <th>Prepared By (Factory)</th>
        </tr>
        <tr>
            <td></td>
            <td></td>
            <td></td>
        </tr>
    </table> --}}
</div>

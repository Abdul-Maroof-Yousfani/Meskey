<?php

namespace App\Http\Controllers\API\Sales;

use App\Models\Master\ArrivalLocation;
use App\Models\Master\ArrivalSubLocation;
use App\Models\Sales\DeliveryOrder;
use App\Models\Sales\LoadingProgramItem;
use Illuminate\Support\Collection;

/** Orders of a ticket, shared by the loading slip and QC lists. */
trait TicketOrders
{
    /** Names by id, loaded once for all the records of a response. */
    private ?Collection $factoryNames = null;
    private ?Collection $galaNames = null;

    /** Relations formatOrders() and totalDoQty() need, from a record that has loadingProgramItem. */
    private function orderRelations(): array
    {
        return [
            'loadingProgramItem.brand',
            'loadingProgramItem.arrivalLocation',
            'loadingProgramItem.subArrivalLocation',
            'loadingProgramItem.deliveryOrders.customer',
            'loadingProgramItem.deliveryOrders.delivery_order_data.item',
            'loadingProgramItem.deliveryOrders.delivery_order_data.salesOrderData',
            'loadingProgramItem.saleOrders.customer',
            'loadingProgramItem.saleOrders.sales_order_data.item',
            'loadingProgramItem.loadingProgram.deliveryOrder.customer',
            'loadingProgramItem.loadingProgram.deliveryOrder.delivery_order_data.item',
            'loadingProgramItem.loadingProgram.deliveryOrder.delivery_order_data.salesOrderData',
            'loadingProgramItem.loadingProgram.saleOrder.customer',
            'loadingProgramItem.loadingProgram.saleOrder.sales_order_data.item',
        ];
    }

    /** Slips and QCs only store the first DO's qty, so a ticket with several DOs takes it from the DOs. */
    private function totalDoQty(?LoadingProgramItem $ticket, $savedQty): float
    {
        $deliveryOrders = $ticket?->deliveryOrders ?? collect();

        return (float) ($deliveryOrders->count() > 1
            ? $deliveryOrders->sum(fn($do) => $do->delivery_order_data->sum('qty'))
            : $savedQty);
    }

    /** Orders of the ticket as on the web view, with the same keys as ticketDetails(). */
    private function formatOrders(?LoadingProgramItem $ticket): array
    {
        if (!$ticket) {
            return [];
        }

        $program = $ticket->loadingProgram;

        $deliveryOrders = $ticket->deliveryOrders->isNotEmpty()
            ? $ticket->deliveryOrders
            : collect([$program?->deliveryOrder])->filter();

        if ($deliveryOrders->isNotEmpty()) {
            return $deliveryOrders->map(fn($do) => $this->formatDeliveryOrder($do, $ticket))->values()->all();
        }

        $saleOrder = $ticket->saleOrders->first() ?? $program?->saleOrder;
        if (!$saleOrder) {
            return [];
        }

        $firstLine = $saleOrder->sales_order_data->first();

        return [[
            'type' => 'SO',
            'number' => $saleOrder->reference_no,
            'is_dummy' => false,
            'customer' => $saleOrder->customer?->name,
            'commodity' => $firstLine?->item?->name,
            'brand' => $ticket->brand?->name,
            'so_qty' => (float) $saleOrder->sales_order_data->sum('qty'),
            'do_qty' => 0.0,
            'bag_size' => (float) $firstLine?->bag_size,
            'factories' => array_values(array_filter([$ticket->arrivalLocation?->name])),
            'galas' => array_values(array_filter([$ticket->subArrivalLocation?->name])),
        ]];
    }

    private function formatDeliveryOrder(DeliveryOrder $do, LoadingProgramItem $ticket): array
    {
        $this->factoryNames ??= ArrivalLocation::pluck('name', 'id');
        $this->galaNames ??= ArrivalSubLocation::pluck('name', 'id');

        $lines = $do->delivery_order_data;
        $firstLine = $lines->first();

        return [
            'type' => 'DO',
            'number' => $do->do_no_with_ref,
            'is_dummy' => (bool) $do->is_auto_created_from_so,
            'customer' => $do->customer?->name,
            'commodity' => $firstLine?->item?->name,
            'brand' => $ticket->brand?->name,
            'so_qty' => (float) $lines->sum(fn($line) => $line->salesOrderData->qty ?? 0),
            'do_qty' => (float) $lines->sum('qty'),
            'bag_size' => (float) $firstLine?->bag_size,
            // The DO keeps its locations as comma separated ids
            'factories' => $this->factoryNames->only(explode(',', (string) $do->arrival_location_id))->values()->all(),
            'galas' => $this->galaNames->only(explode(',', (string) $do->sub_arrival_location_id))->values()->all(),
        ];
    }
}

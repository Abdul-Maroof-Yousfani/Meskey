<?php

namespace App\Services;

use App\Models\Sales\DeliveryOrder;
use App\Models\Sales\FirstWeighbridge;
use App\Models\Sales\LoadingProgram;
use App\Models\Sales\LoadingProgramItem;
use App\Models\Sales\LoadingSlip;
use App\Models\Sales\SalesQc;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Puts a new Delivery Order on the loading programs its Sale Order already has.
 */
class LoadingProgramAttachService
{
    /**
     * Trucks of the Sale Order that can still take a DO: same company location,
     * no second weighbridge yet and not confirmed as QC rejected.
     */
    public function openTrucks(int $saleOrderId, int $companyLocationId): Collection
    {
        return LoadingProgramItem::with('deliveryOrders')
            ->whereIn('loading_program_id', LoadingProgram::where('company_location_id', $companyLocationId)->select('id'))
            ->where(function ($q) use ($saleOrderId) {
                $q->whereIn('id', DB::table('loading_program_item_sale_order')
                    ->where('sale_order_id', $saleOrderId)
                    ->select('loading_program_item_id'))
                    ->orWhereIn('id', DB::table('loading_program_item_delivery_order as p')
                        ->join('delivery_order as d', 'd.id', '=', 'p.delivery_order_id')
                        ->where('d.so_id', $saleOrderId)
                        ->select('p.loading_program_item_id'));
            })
            ->where('qc_reject_confirmed', false)
            ->whereDoesntHave('secondWeighbridge')
            ->orderBy('id')
            ->get();
    }

    /** Attach the DO to every open truck of its Sale Order. Returns the number of trucks. */
    public function attach(DeliveryOrder $deliveryOrder): int
    {
        if (!$deliveryOrder->so_id || !$deliveryOrder->location_id || $deliveryOrder->isClosed()) {
            return 0;
        }

        return DB::transaction(function () use ($deliveryOrder) {
            $trucks = $this->openTrucks((int) $deliveryOrder->so_id, (int) $deliveryOrder->location_id);
            $bagSizes = $deliveryOrder->delivery_order_data()->pluck('bag_size')->filter()->all();

            foreach ($trucks as $truck) {
                $truck->deliveryOrders()->syncWithoutDetaching([$deliveryOrder->id]);

                $values = ['packing' => $this->mergePacking($truck->packing, $bagSizes)];
                // Main DO of the truck is set only when it had none
                if (!$truck->delivery_order_id) {
                    $values['delivery_order_id'] = $deliveryOrder->id;
                    foreach ([FirstWeighbridge::class, SalesQc::class, LoadingSlip::class] as $model) {
                        $model::where('loading_program_item_id', $truck->id)
                            ->whereNull('delivery_order_id')
                            ->update(['delivery_order_id' => $deliveryOrder->id]);
                    }
                }
                $truck->update($values);
            }

            foreach (LoadingProgram::whereIn('id', $trucks->pluck('loading_program_id')->unique())->get() as $program) {
                $program->deliveryOrders()->syncWithoutDetaching([$deliveryOrder->id]);
                $program->update([
                    'delivery_order_id' => $program->delivery_order_id ?: $deliveryOrder->id,
                    'arrival_locations' => $this->mergeIds($program->arrival_locations, $deliveryOrder->arrival_location_id),
                    'sub_arrival_locations' => $this->mergeIds($program->sub_arrival_locations, $deliveryOrder->sub_arrival_location_id),
                ]);
            }

            return $trucks->count();
        });
    }

    private function mergeIds($current, $commaSeparated): array
    {
        return collect((array) $current)
            ->merge(explode(',', (string) $commaSeparated))
            ->map(fn ($id) => trim((string) $id))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    // Packing is saved as "50, 40"; 50 and 50.00 are the same size
    private function mergePacking(?string $packing, array $bagSizes): ?string
    {
        return collect(explode(',', (string) $packing))
            ->merge($bagSizes)
            ->map(fn ($size) => trim((string) $size))
            ->filter()
            ->unique(fn ($size) => is_numeric($size) ? (string) (float) $size : $size)
            ->implode(', ') ?: null;
    }
}

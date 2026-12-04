<?php

namespace App\Models\Export;

use App\Models\Master\Customer;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ExportDeliveryChallanData extends Model
{
    use HasFactory;

    protected $table = 'delivery_challan_data';

    protected $guarded = ['id', 'created_at', 'updated_at'];

    public function product()
    {
        return $this->belongsTo(Product::class, 'item_id');
    }

    public function deliveryChallan()
    {
        return $this->belongsTo(ExportDeliveryChallan::class, 'delivery_challan_id');
    }

    public function deliveryOrderData()
    {
        return $this->belongsTo(ExportDeliveryOrderPackingItem::class, 'do_data_id');
    }

    public function exportPackingItem()
    {
        return $this->belongsTo(ExportDeliveryOrderPackingItem::class, 'do_data_id');
    }

    public function loadingProgramItem()
    {
        return $this->belongsTo(\App\Models\Sales\LoadingProgramItem::class, 'ticket_id');
    }

    public static function booted()
    {
        static::created(function ($deliveryChallanData) {
            $customerId = $deliveryChallanData->deliveryChallan->customer_id;
            $debitAccount = Customer::select('id', 'account_id')->find($customerId);
            $voucherTypeId = 3;
            $voucherNo = $deliveryChallanData->deliveryChallan->dc_no;
            $creditAccountId = $deliveryChallanData->product->account_id ?? null;

            if (!$debitAccount?->account_id || !$creditAccountId) {
                return;
            }

            createTransaction(
                $deliveryChallanData->qty * $deliveryChallanData->rate,
                $debitAccount->account_id,
                $voucherTypeId,
                $voucherNo,
                'debit',
                'no',
                [
                    'payment_against' => 'Delivery challan',
                    'remarks' => $deliveryChallanData->deliveryChallan->remarks,
                ]
            );

            createTransaction(
                $deliveryChallanData->qty * $deliveryChallanData->rate,
                $creditAccountId,
                $voucherTypeId,
                $voucherNo,
                'credit',
                'no',
                [
                    'payment_against' => 'Delivery challan',
                    'remarks' => $deliveryChallanData->deliveryChallan->remarks,
                ]
            );

            // Stock-out of the line's product (not its account), at its rate, from the DC's location /
            // the loading ticket's storage, linked to this line (ExportDeliveryChallan::clearPostings removes it)
            if ((float) $deliveryChallanData->qty > 0) {
                $dc = $deliveryChallanData->deliveryChallan;
                $ticket = $deliveryChallanData->loadingProgramItem;
                $single = fn($csv) => ctype_digit(trim((string) $csv)) ? (int) trim((string) $csv) : null;
                $latestStockIn = \App\Models\Master\Account\Stock::where('product_id', $deliveryChallanData->item_id)
                    ->where('type', 'stock-in')
                    ->where('avg_cost_price', '>', 0)
                    ->latest('id')
                    ->first();
                $avgCostPrice = $latestStockIn ? (float) $latestStockIn->avg_cost_price : 0;

                createStockTransaction(
                    (int) $deliveryChallanData->item_id,
                    'delivery_challan',
                    $voucherNo,
                    (float) $deliveryChallanData->qty,
                    'stock-out',
                    $deliveryChallanData->qty * $deliveryChallanData->rate,
                    (float) $deliveryChallanData->rate,
                    $dc->remarks ?: "Export DC Stock Out: {$voucherNo}",
                    [
                        'company_id' => $dc->company_id,
                        'company_location_id' => $dc->location_id ?: null,
                        'arrival_id' => $ticket?->arrival_location_id ?: $single($dc->arrival_id),
                        'subarrival_id' => $ticket?->sub_arrival_location_id ?: $single($dc->section_id),
                        'brand_id' => $deliveryChallanData->brand_id ?: ($ticket?->brand_id ?: null),
                        'parentable_type' => self::class,
                        'parentable_id' => $deliveryChallanData->id,
                    ],
                    $avgCostPrice
                );
            }
        });
    }
}


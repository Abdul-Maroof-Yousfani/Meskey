<?php

namespace App\Models\Sales;

use App\Models\Master\Customer;
use App\Models\Master\PayType;
use App\Models\Procurement\Store\FactoryLocation;
use App\Models\Procurement\Store\Location;
use App\Models\Procurement\Store\SectionLocation;
use App\Traits\HasApprovalSalesOrder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SalesOrder extends Model
{
    use HasFactory;
    use HasApprovalSalesOrder {
        onApprovalComplete as traitOnApprovalComplete;
        onApprovalRejected as traitOnApprovalRejected;
        onApprovalReverted as traitOnApprovalReverted;
        getApprovalStatus as traitGetApprovalStatus;
    }

    protected $fillable = [
        "contract_status",
        "delivery_date",
        "order_date",
        "reference_no",
        "so_reference_no",
        "customer_id",
        "inquiry_id",
        "sauda_type",
        "payment_term_id",
        "company_id",
        "am_approval_status",
        "pay_type_id",
        "token_money",
        "remarks",
        "contact_person",
        "arrival_location_id",
        "arrival_sub_location_id",
        "created_by",
        "am_change_made",
        "transporter_used",
        "broker_id",
        "parent_user_id",
        "commission_per_kg",
        "seller_commission_per_kg",
        "receipt_voucher_item_ids",
        "payment_on_kaanta",
        "is_bardana",
        "so_approval_stage",
        "pre_sale_inspection_id"
    ];

    protected $casts = [
        'receipt_voucher_item_ids' => 'array',
        'is_bardana' => 'boolean',
    ];

    public function preSaleInspection()
    {
        return $this->belongsTo(PreSaleInspection::class, 'pre_sale_inspection_id');
    }

    public function parent_user() {
        return $this->belongsTo(\App\Models\User::class, "parent_user_id");
    }

    protected function paymentTermId(): Attribute{
        return Attribute::make(
            get: function($value) {
                if($this->pay_type_id == 8) {
                    return $value;
                }
                return null;
            }
        );
    }

    public function sales_order_data() {
        return $this->hasMany(SalesOrderData::class, "sale_order_id");
    }


    public function sale_inquiry() {
        return $this->belongsTo(SalesInquiry::class, "inquiry_id", "id");
    }

     public function locations() {
        return $this->morphMany(Location::class, 'locationable');
    }

    public function factories() {
        return $this->morphMany(FactoryLocation::class, 'factoryable');
    }

    public function sections() {
        return $this->morphMany(SectionLocation::class, 'sectionable');
    }

    public function delivery_orders() {
        return $this->hasMany(DeliveryOrder::class, "so_id");
    }

    public function delivery_order_transactions() {
        return $this->hasMany(DeliveryOrderTransaction::class, "sale_order_id");
    }

    public function pay_type() {
        return $this->belongsTo(PayType::class, "pay_type_id");
    }
    public function delivery_order_data() {
        return $this->hasMany(DeliveryOrderData::class, "so_data_id");
    }

    public function customer() {
        return $this->belongsTo(Customer::class, "customer_id");
    }
    public function saleSecondWeighbridge() {
        return $this->hasMany(SecondWeighbridge::class, "sale_order_id");
    }

    public function logistics() {
        return $this->hasMany(Logistics::class, "sale_order_id");
    }

    public function broker() {
        return $this->belongsTo(\App\Models\Master\Broker::class, "broker_id");
    }

    public function seller() {
        return $this->belongsTo(\App\Models\User::class, "parent_user_id");
    }

    protected static function booted()
    {
        static::updating(function ($salesOrder) {
            $originalStage = strtolower($salesOrder->getOriginal('so_approval_stage') ?? '');
            $isDirtyNotApproval = collect($salesOrder->getDirty())->keys()->reject(function ($key) {
                return in_array($key, ['am_approval_status', 'so_approval_stage', 'am_change_made', 'updated_at']);
            })->isNotEmpty();

            if ($originalStage === 'headoffice_pending' && $isDirtyNotApproval) {
                throw new \Exception("Sale Order has been approved at Stage 1 and is pending Head Office approval. It cannot be edited unless reverted by Head Office.");
            }

            $originalStatus = strtolower($salesOrder->getOriginal('am_approval_status') ?? '');
            $newStatus = strtolower($salesOrder->am_approval_status ?? '');
            if ($salesOrder->isDirty('am_approval_status')) {
                // Allow approved -> pending transition if a delivery date amendment is in progress
                $isAmendment = \Illuminate\Support\Facades\Cache::store('database')->has("so_amendment_{$salesOrder->id}");
                if ($originalStatus === 'approved' && $newStatus === 'pending' && $isAmendment) {
                    // Allowed for delivery date amendment re-approval cycle
                } elseif (in_array($originalStatus, ['approved', 'rejected'])) {
                    throw new \Exception("Sale Order is already {$originalStatus} and status cannot be changed.");
                }
                if ($originalStatus === 'reverted' && $newStatus !== 'pending') {
                    throw new \Exception("Sale Order is reverted and cannot be {$newStatus} directly. It must be updated to pending first.");
                }
            }
        });

        static::deleting(function ($salesOrder) {
            $status = strtolower($salesOrder->am_approval_status ?? '');
            if (in_array($status, ['approved', 'rejected'])) {
                throw new \Exception("Sale Order is already {$status} and cannot be deleted.");
            }
        });

        static::updated(function ($salesOrder) {
            if ($salesOrder->isDirty('am_approval_status') && $salesOrder->am_approval_status === 'approved') {
                if ($salesOrder->payment_on_kaanta) {
                    self::autoCreateDeliveryOrder($salesOrder);
                }
            }
        });
    }

    public function isClosed(): bool
    {
        return in_array($this->contract_status, [
            'close-contract-due-to-market-down',
            'close-with-market-rate-penalty',
            'closed',
            'close'
        ]) || in_array($this->status, ['cancelled', 'closed']);
    }

    public function hasPendingDeliveryDateAmendment(): bool
    {
        return \Illuminate\Support\Facades\Cache::store('database')->has("so_amendment_{$this->id}");
    }

    public function getPendingDeliveryDateAmendment(): ?array
    {
        return \Illuminate\Support\Facades\Cache::store('database')->get("so_amendment_{$this->id}");
    }

    public function scopeActiveContract($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('contract_status')
              ->orWhereNotIn('contract_status', [
                  'close-contract-due-to-market-down',
                  'close-with-market-rate-penalty',
                  'closed',
                  'close',
              ]);
        })->where(function ($q) {
            $q->whereNull('status')
              ->orWhereNotIn('status', ['cancelled', 'closed']);
        });
    }

    public function scopeClosedContract($query)
    {
        return $query->where(function ($q) {
            $q->whereIn('contract_status', [
                'close-contract-due-to-market-down',
                'close-with-market-rate-penalty',
                'closed',
                'close',
            ])->orWhereIn('status', ['cancelled', 'closed']);
        });
    }

    /**
     * Get all factory/arrival location IDs assigned to the given user.
     * Checks company_user_role pivot, users.arrival_location_ids, and users.arrival_location_id.
     */
    public static function getUserFactoryLocationIds($user = null): array
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return [];
        }

        $locs = [];
        $currentCompanyId = $user->current_company_id ?? session('company_id') ?? 1;

        // 1. Current Company pivot arrival_locations (Authoritative in Meskey)
        if ($currentCompanyId) {
            $company = $user->relationLoaded('companies')
                ? $user->companies->where('id', $currentCompanyId)->first()
                : (method_exists($user, 'companies') ? $user->companies()->where('company_id', $currentCompanyId)->first() : null);

            if ($company && isset($company->pivot->arrival_locations) && $company->pivot->arrival_locations !== null) {
                $pArrivals = json_decode($company->pivot->arrival_locations, true);
                if (is_array($pArrivals)) {
                    return array_values(array_unique(array_filter(array_map('intval', $pArrivals))));
                }
            }
        }

        // 2. Helper fallback if pivot was not loaded/empty and current user is logged in
        if (function_exists('getUserCurrentCompanyArrivalLocations') && auth()->check() && auth()->id() === $user->id) {
            try {
                $companyLocs = getUserCurrentCompanyArrivalLocations();
                if (!empty($companyLocs) && is_array($companyLocs)) {
                    return array_values(array_unique(array_filter(array_map('intval', $companyLocs))));
                }
            } catch (\Throwable $e) {}
        }

        // 3. Direct arrival_location_ids on users table (fallback if company pivot wasn't found)
        if (!empty($user->arrival_location_ids)) {
            $arrIds = is_array($user->arrival_location_ids)
                ? $user->arrival_location_ids
                : (json_decode($user->arrival_location_ids, true) ?: []);

            $compLocs = [];
            if (!empty($arrIds) && is_array($arrIds)) {
                foreach ($arrIds as $val) {
                    if (is_array($val)) {
                        $compLocs = array_merge($compLocs, $val);
                    } elseif (is_numeric($val)) {
                        $compLocs[] = (int)$val;
                    }
                }
            }
            if (!empty($compLocs)) {
                return array_values(array_unique(array_filter(array_map('intval', $compLocs))));
            }
        }

        // 4. Direct arrival_location_id on users table (final fallback)
        if (!empty($user->arrival_location_id)) {
            return [(int)$user->arrival_location_id];
        }

        return [];
    }

    /**
     * Scope query to only Sale Orders visible to the given user based on parent-child and factory permissions.
     */
    public function scopeVisibleToUser($query, $user = null)
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        // Super-admin: sees everything without conditions
        $isSuperAdmin = $user->user_type === 'super-admin'
            || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Super Admin', 'super-admin', 'Admin', 'admin']));

        // In-House Sellers see everything, like a super-admin
        if ($isSuperAdmin || \App\Services\PermissionService::isInHouseSeller($user)) {
            return $query;
        }

        $userFactoryIds = static::getUserFactoryLocationIds($user);
        $parentId = $user->parent_user_id;
        $childUserIds = \App\Models\User::where('parent_user_id', $user->id)->pluck('id')->toArray();
        $siblingUserIds = !empty($parentId)
            ? \App\Models\User::where('parent_user_id', $parentId)->where('id', '!=', $user->id)->pluck('id')->toArray()
            : [];

        $matchFactory = function ($q, array $factoryIds) {
            if (empty($factoryIds)) {
                return $q->whereRaw('1 = 0');
            }
            return $q->where(function ($subQ) use ($factoryIds) {
                $subQ->whereIn('sales_orders.arrival_location_id', $factoryIds)
                     ->orWhereHas('factories', function ($fq) use ($factoryIds) {
                         $fq->whereIn('arrival_location_id', $factoryIds);
                     });
            });
        };

        return $query->where(function ($q) use ($user, $parentId, $childUserIds, $siblingUserIds, $userFactoryIds, $matchFactory) {
            // 1. Own created SOs (or where user is parent_user_id and created_by is null)
            $q->where(function ($sub) use ($user) {
                $sub->where('sales_orders.created_by', $user->id)
                    ->orWhere(function ($ssub) use ($user) {
                        $ssub->where('sales_orders.parent_user_id', $user->id)
                             ->whereNull('sales_orders.created_by');
                    });
            });

            // 2. All SOs created by their children (Parent sees ALL child SOs regardless of location/factory)
            if (!empty($childUserIds)) {
                $q->orWhereIn('sales_orders.created_by', $childUserIds);
            }

            // 3. SOs created by their parent or siblings (Child sees parent and sibling SOs matching child's assigned factories)
            if (!empty($parentId)) {
                $familyUserIds = array_merge([$parentId], $siblingUserIds);

                $q->orWhere(function ($familyQ) use ($parentId, $familyUserIds, $userFactoryIds, $matchFactory) {
                    $familyQ->where(function ($sub) use ($parentId, $familyUserIds) {
                        $sub->whereIn('sales_orders.created_by', $familyUserIds)
                            ->orWhere(function ($ssub) use ($parentId) {
                                $ssub->where('sales_orders.parent_user_id', $parentId)
                                     ->whereNull('sales_orders.created_by');
                            });
                    });
                    $matchFactory($familyQ, $userFactoryIds);
                });
            }

            // 4. Head Office Approvers can see SOs matching their assigned factories
            if ($user->can('headoffice-saleorder-approval')) {
                $q->orWhere(function ($hoQ) use ($userFactoryIds, $matchFactory) {
                    $matchFactory($hoQ, $userFactoryIds);
                });
            }
        });
    }

    /**
     * Check if a specific Sale Order instance is accessible by the given user.
     */
    public function isAccessibleByUser($user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return false;
        }

        $isSuperAdmin = $user->user_type === 'super-admin'
            || (method_exists($user, 'hasAnyRole') && $user->hasAnyRole(['Super Admin', 'super-admin', 'Admin', 'admin']));

        if ($isSuperAdmin) {
            return true;
        }

        return static::visibleToUser($user)->where('sales_orders.id', $this->id)->exists();
    }

    protected function onApprovalComplete()
    {
        $this->traitOnApprovalComplete();

        // Check if there is an amended delivery date stored in database cache
        $cacheKey = "so_amendment_{$this->id}";
        $amendment = \Illuminate\Support\Facades\Cache::store('database')->get($cacheKey);
        if ($amendment) {
            $oldDate = $amendment['old_delivery_date'] ?? null;
            $newDate = $amendment['delivery_date'] ?? $this->delivery_date;
            
            $this->delivery_date = $newDate;
            $this->saveQuietly();

            // Audit log
            \App\Services\AuditLogService::log(
                $this,
                'delivery_date_amended_approved',
                "Delivery date amended and approved from {$oldDate} to {$newDate}",
                ['delivery_date' => $oldDate],
                ['delivery_date' => $newDate],
                $amendment['requested_by'] ?? null
            );

            // Clear cache
            \Illuminate\Support\Facades\Cache::store('database')->forget($cacheKey);
        }
    }

    public function getApprovalStatus()
    {
        if ($this->am_approval_status === 'approved') {
            return 'approved';
        }
        return $this->traitGetApprovalStatus();
    }

    protected function onApprovalRejected()
    {
        $cacheKey = "so_amendment_{$this->id}";
        $amendment = \Illuminate\Support\Facades\Cache::store('database')->get($cacheKey);
        if ($amendment) {
            // An amendment on an already-approved SO was rejected/declined
            // 1. Restore original delivery date
            if (!empty($amendment['old_delivery_date'])) {
                $this->delivery_date = $amendment['old_delivery_date'];
            }
            // 2. SO itself remains Approved!
            $this->am_approval_status = 'approved';
            $this->am_change_made = 1;
            $this->saveQuietly();

            // 3. Remove the extra pending cycle rows created by reject()
            $module = $this->getApprovalModule();
            if ($module) {
                $maxCycle = $this->approvalRows()->where('module_id', $module->id)->max('approval_cycle');
                $this->approvalRows()
                    ->where('module_id', $module->id)
                    ->where('approval_cycle', $maxCycle)
                    ->where('status', 'pending')
                    ->delete();
            }

            \App\Services\AuditLogService::log(
                $this,
                'delivery_date_amendment_rejected',
                "Delivery date amendment declined. Retained original delivery date {$this->delivery_date} and restored Approved status.",
                ['delivery_date' => $amendment['delivery_date'] ?? null],
                ['delivery_date' => $this->delivery_date],
                auth()->id() ?? 1
            );

            \Illuminate\Support\Facades\Cache::store('database')->forget($cacheKey);
            return;
        }

        $this->traitOnApprovalRejected();
    }

    protected function onApprovalReverted()
    {
        $cacheKey = "so_amendment_{$this->id}";
        $amendment = \Illuminate\Support\Facades\Cache::store('database')->get($cacheKey);
        if ($amendment) {
            // An amendment on an already-approved SO was reverted/declined
            if (!empty($amendment['old_delivery_date'])) {
                $this->delivery_date = $amendment['old_delivery_date'];
            }
            $this->am_approval_status = 'approved';
            $this->am_change_made = 1;
            $this->saveQuietly();

            $module = $this->getApprovalModule();
            if ($module) {
                $maxCycle = $this->approvalRows()->where('module_id', $module->id)->max('approval_cycle');
                $this->approvalRows()
                    ->where('module_id', $module->id)
                    ->where('approval_cycle', $maxCycle)
                    ->where('status', 'pending')
                    ->delete();
            }

            \App\Services\AuditLogService::log(
                $this,
                'delivery_date_amendment_reverted',
                "Delivery date amendment reverted. Retained original delivery date {$this->delivery_date} and restored Approved status.",
                ['delivery_date' => $amendment['delivery_date'] ?? null],
                ['delivery_date' => $this->delivery_date],
                auth()->id() ?? 1
            );

            \Illuminate\Support\Facades\Cache::store('database')->forget($cacheKey);
            return;
        }

        $this->traitOnApprovalReverted();
    }

    public static function autoCreateDeliveryOrder(SalesOrder $salesOrder)
    {
        $existingDo = \App\Models\Sales\DeliveryOrder::where('so_id', $salesOrder->id)
            ->where('is_auto_created_from_so', true)
            ->first();

        $companyLocation = $salesOrder->locations->first();
        
        $factoryIds = $salesOrder->factories()->pluck('arrival_location_id')->filter()->unique()->values();
        $arrivalLocationId = $factoryIds->isNotEmpty() 
            ? $factoryIds->implode(',') 
            : ($salesOrder->arrival_location_id ? (string)$salesOrder->arrival_location_id : null);

        $sectionIds = $salesOrder->sections()->pluck('arrival_sub_location_id')->filter()->unique()->values();
        $subArrivalLocationId = $sectionIds->isNotEmpty() 
            ? $sectionIds->implode(',') 
            : ($salesOrder->arrival_sub_location_id ? (string)$salesOrder->arrival_sub_location_id : null);

        if ($existingDo) {
            $existingDo->update([
                'location_id' => $companyLocation ? $companyLocation->location_id : $existingDo->location_id,
                'arrival_location_id' => $arrivalLocationId,
                'sub_arrival_location_id' => $subArrivalLocationId,
            ]);
            return;
        }

        $deliveryOrder = \App\Models\Sales\DeliveryOrder::create([
            'customer_id' => $salesOrder->customer_id,
            'so_id' => $salesOrder->id,
            'advance_amount' => 0,
            'withhold_amount' => 0,
            'withhold_for_rv_id' => null,
            'dispatch_date' => $salesOrder->order_date,
            'reference_no' => app(\App\Http\Controllers\Sales\DeliveryOrderController::class)->getNumber(new \Illuminate\Http\Request(), null, $salesOrder->order_date),
            'ref_no' => null,
            'payment_term_id' => $salesOrder->payment_term_id ?? (\App\Models\PaymentTerm::first())->id,
            'sauda_type' => $salesOrder->sauda_type,
            'location_id' => $companyLocation ? $companyLocation->location_id : null,
            'arrival_location_id' => $arrivalLocationId,
            'sub_arrival_location_id' => $subArrivalLocationId,
            'delivery_date' => $salesOrder->delivery_date,
            'line_desc' => "Auto-generated from Payment on Kaanta SO",
            'remarks' => "Auto-generated from Payment on Kaanta SO",
            'company_id' => $salesOrder->company_id,
            'created_by' => $salesOrder->created_by,
            'am_approval_status' => 'approved',
            'so_withhold_percentage' => 0,
            'so_held_amount' => 0,
            'is_auto_created_from_so' => true
        ]);

        foreach ($salesOrder->sales_order_data as $soData) {
            $deliveryOrder->delivery_order_data()->create([
                'item_id' => $soData->item_id,
                'qty' => $soData->qty,
                'rate' => $soData->rate,
                'brand_id' => $soData->brand_id,
                'bag_type' => $soData->bag_type,
                'bag_size' => $soData->bag_size,
                'no_of_bags' => $soData->no_of_bags,
                'pack_size' => $soData->pack_size,
                'so_data_id' => $soData->id,
                "description" => $soData->description ?? ""
            ]);
        }
    }
}

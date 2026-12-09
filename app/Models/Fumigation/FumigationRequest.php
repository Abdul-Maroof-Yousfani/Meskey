<?php

namespace App\Models\Fumigation;

use App\Models\Arrival\ArrivalSamplingRequest;
use App\Models\Arrival\ArrivalTicket;
use App\Models\ArrivalApprove;
use App\Models\Master\ArrivalLocation;
use App\Models\Master\ArrivalSubLocation;
use App\Models\Master\CompanyLocation;
use App\Models\Product;
use App\Models\Production\JobOrder\JobOrderRawMaterialQcItem;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * What has to be fumigated: a source record (reference_type + reference_id, e.g. an RM QC row)
 * whose details come from that record, or a custom request with its own details.
 */
class FumigationRequest extends Model
{
    use SoftDeletes;

    /** Models a request can come from. */
    public const REFERENCE_TYPES = [
        JobOrderRawMaterialQcItem::class,
        ArrivalTicket::class,
    ];

    /** Decision "No": fumigation will not be done. */
    public const DECISION_NO = 'no';

    protected $fillable = [
        'company_id',
        'request_no',
        'request_date',
        'reference_type',
        'reference_id',
        'product_id',
        'quantity',
        'company_location_id',
        'arrival_location_id',
        'arrival_sub_location_id',
        'remarks',
        'fumigation_decision',
        'fumigation_decided_by',
        'fumigation_decided_at',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'request_date' => 'date',
        'quantity' => 'decimal:2',
        'fumigation_decided_at' => 'datetime',
    ];

    /** User who generated the request. */
    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /** FR-<sequence of the date>-<dd-mm-YYYY>, e.g. FR-001-07-12-2026; unique across all requests. */
    public static function generateRequestNo($date): string
    {
        try {
            $datePart = Carbon::parse($date)->format('d-m-Y');
        } catch (\Exception $e) {
            $datePart = date('d-m-Y');
        }

        $prefix = 'FR';
        $existing = self::withTrashed()
            ->where('request_no', 'like', "{$prefix}-%-{$datePart}")
            ->lockForUpdate()
            ->pluck('request_no');

        $max = 0;
        $regex = '/^' . $prefix . '-(\d+)-' . preg_quote($datePart, '/') . '$/';
        foreach ($existing as $no) {
            if (preg_match($regex, $no, $m)) {
                $max = max($max, (int) $m[1]);
            }
        }

        do {
            $max++;
            $candidate = $prefix . '-' . str_pad($max, 3, '0', STR_PAD_LEFT) . '-' . $datePart;
        } while (self::withTrashed()->where('request_no', $candidate)->exists());

        return $candidate;
    }

    /** Source record (null for a custom request). */
    public function reference()
    {
        return $this->morphTo(__FUNCTION__, 'reference_type', 'reference_id');
    }

    /* Custom request details */

    public function product()
    {
        return $this->belongsTo(Product::class, 'product_id');
    }

    public function companyLocation()
    {
        return $this->belongsTo(CompanyLocation::class, 'company_location_id');
    }

    public function arrivalLocation()
    {
        return $this->belongsTo(ArrivalLocation::class, 'arrival_location_id');
    }

    public function arrivalSubLocation()
    {
        return $this->belongsTo(ArrivalSubLocation::class, 'arrival_sub_location_id');
    }

    /* Work orders */

    public function workOrders()
    {
        return $this->hasMany(FumigationWorkOrder::class, 'fumigation_request_id');
    }

    /** Original work order (re-fumigations link to it as their root). */
    public function fumigationWorkOrder()
    {
        return $this->hasOne(FumigationWorkOrder::class, 'fumigation_request_id')->whereNull('parent_work_order_id');
    }

    public function isCustom(): bool
    {
        return empty($this->reference_type);
    }

    public function isArrivalTicket(): bool
    {
        return $this->reference_type === ArrivalTicket::class;
    }

    /** Custom and arrival ticket requests keep their details on the request; RM QC rows read them from the source. */
    public function hasOwnDetails(): bool
    {
        return $this->reference_type !== JobOrderRawMaterialQcItem::class;
    }

    public function isMarkedNo(): bool
    {
        return $this->fumigation_decision === self::DECISION_NO;
    }

    /* Details: from the RM QC row, else the columns on the request */

    public function getCommodityAttribute(): ?Product
    {
        return $this->hasOwnDetails() ? $this->product : $this->reference?->product;
    }

    /** Quantity in kgs. */
    public function getQtyAttribute(): ?float
    {
        $qty = $this->hasOwnDetails() ? $this->quantity : $this->reference?->suggested_quantity;

        return $qty !== null ? (float) $qty : null;
    }

    /** Company location (e.g. Port Qasim). */
    public function getLocationAttribute(): ?CompanyLocation
    {
        return $this->hasOwnDetails() ? $this->companyLocation : $this->reference?->qc?->location;
    }

    /** Arrival location. */
    public function getSubLocationAttribute(): ?ArrivalLocation
    {
        return $this->hasOwnDetails() ? $this->arrivalLocation : $this->reference?->arrivalLocation;
    }

    /** Arrival sub location. */
    public function getGalaAttribute(): ?ArrivalSubLocation
    {
        return $this->hasOwnDetails() ? $this->arrivalSubLocation : $this->reference?->arrivalSubLocation;
    }

    public function companyLocationId(): ?int
    {
        $id = $this->hasOwnDetails() ? $this->company_location_id : $this->reference?->qc?->location_id;

        return $id ? (int) $id : null;
    }

    /** Eager loads for the details above; $prefix e.g. 'fumigationRequest.' when loaded through a work order. */
    public static function detailRelations(string $prefix = ''): array
    {
        return [
            $prefix . 'reference' => function (MorphTo $morphTo) {
                $morphTo->morphWith([
                    JobOrderRawMaterialQcItem::class => [
                        'qc:id,qc_no,qc_date,job_order_id,location_id',
                        'qc.jobOrder:id,job_order_no',
                        'qc.location:id,name',
                        'product:id,name',
                        'arrivalLocation:id,name',
                        'arrivalSubLocation:id,name',
                    ],
                    ArrivalTicket::class => [],
                ]);
            },
            $prefix . 'product:id,name',
            $prefix . 'companyLocation:id,name',
            $prefix . 'arrivalLocation:id,name',
            $prefix . 'arrivalSubLocation:id,name',
        ];
    }

    /** Custom requests, source rows whose RM QC still exists (not deleted) and arrival tickets not deleted. */
    public function scopeActiveSource($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('reference_type')
                ->orWhereHasMorph('reference', [JobOrderRawMaterialQcItem::class], fn ($item) => $item->whereHas('qc'))
                ->orWhereHasMorph('reference', [ArrivalTicket::class]);
        });
    }

    /** Requests whose details are saved on the request itself (custom + arrival ticket). */
    public function scopeOwnDetails($query)
    {
        return $query->where(function ($q) {
            $q->whereNull('reference_type')->orWhere('reference_type', '!=', JobOrderRawMaterialQcItem::class);
        });
    }

    /** Only requests at the given company locations. */
    public function scopeForLocations($query, array $locationIds)
    {
        return $query->where(function ($q) use ($locationIds) {
            $q->where(fn ($c) => $c->ownDetails()->whereIn('company_location_id', $locationIds))
                ->orWhereHasMorph('reference', [JobOrderRawMaterialQcItem::class], function ($item) use ($locationIds) {
                    $item->whereHas('qc', fn ($qc) => $qc->whereIn('location_id', $locationIds));
                });
        });
    }

    /** QC no / job order / commodity / location / sub location search. */
    public function scopeSearch($query, string $search)
    {
        $like = "%{$search}%";

        return $query->where(function ($q) use ($like) {
            $q->where('request_no', 'like', $like)
                ->orWhereHasMorph('reference', [JobOrderRawMaterialQcItem::class], function ($item) use ($like) {
                $item->where(function ($i) use ($like) {
                    $i->whereHas('qc', function ($qc) use ($like) {
                        $qc->where('qc_no', 'like', $like)
                            ->orWhereHas('jobOrder', fn ($jo) => $jo->where('job_order_no', 'like', $like));
                    })
                        ->orWhereHas('product', fn ($p) => $p->where('name', 'like', $like))
                        ->orWhereHas('arrivalLocation', fn ($l) => $l->where('name', 'like', $like))
                        ->orWhereHas('arrivalSubLocation', fn ($l) => $l->where('name', 'like', $like));
                });
            })
                ->orWhereHasMorph('reference', [ArrivalTicket::class], fn ($t) => $t->where('unique_no', 'like', $like))
                ->orWhere(function ($c) use ($like) {
                    $c->ownDetails()->where(function ($i) use ($like) {
                        $i->whereHas('product', fn ($p) => $p->where('name', 'like', $like))
                            ->orWhereHas('arrivalLocation', fn ($l) => $l->where('name', 'like', $like))
                            ->orWhereHas('arrivalSubLocation', fn ($l) => $l->where('name', 'like', $like));
                    });
                });
        });
    }

    /** Request of an RM QC row (made when the row is saved). */
    public static function forRmQcItem(JobOrderRawMaterialQcItem $item): self
    {
        return self::withTrashed()->firstOrCreate([
            'reference_type' => JobOrderRawMaterialQcItem::class,
            'reference_id' => $item->id,
        ], [
            'company_id' => $item->qc?->company_id,
            'created_by' => auth()->user()->id,
        ]);
    }

    /**
     * Arrival approval: if the last done sampling (initial or inner) has "Live Insects" = Yes,
     * make a fumigation request for the ticket. Null when not needed.
     */
    public static function forArrivalApproval(ArrivalTicket $ticket, ArrivalApprove $approve): ?self
    {
        $lastSampling = ArrivalSamplingRequest::where('arrival_ticket_id', $ticket->id)
            ->whereIn('sampling_type', ['initial', 'inner'])
            ->where('is_done', 'yes')
            ->latest('id')
            ->first();

        if (!$lastSampling) {
            return null;
        }

        $hasLiveInsects = $lastSampling->compulsoryResults()
            ->whereHas('qcParam', fn ($p) => $p->where('name', 'Live Insects'))
            ->where('compulsory_checklist_value', 'Yes')
            ->exists();

        if (!$hasLiveInsects) {
            return null;
        }

        $ticket->loadMissing('unloadingLocation');
        $requestDate = date('Y-m-d');

        return self::withTrashed()->firstOrCreate([
            'reference_type' => ArrivalTicket::class,
            'reference_id' => $ticket->id,
        ], [
            'company_id' => $ticket->company_id,
            'request_no' => self::generateRequestNo($requestDate),
            'request_date' => $requestDate,
            'product_id' => $ticket->qc_product ?: $ticket->product_id,
            // Kgs, same as the other requests
            'quantity' => $ticket->arrived_net_weight ?: $ticket->net_weight,
            'company_location_id' => $ticket->location_id,
            'arrival_location_id' => $ticket->unloadingLocation?->arrival_location_id,
            'arrival_sub_location_id' => $approve->gala_id,
            'remarks' => 'Live insects found in ' . $lastSampling->sampling_type . ' sampling of ticket ' . $ticket->unique_no,
            'created_by' => auth()->user()->id,
            'updated_by' => auth()->user()->id,
        ]);
    }

    /** Source rows removed (RM QC edit re-creates its rows): drop their requests that have no work order. */
    public static function releaseReferences(string $type, $ids): void
    {
        $ids = collect($ids)->filter()->values();
        if ($ids->isEmpty()) {
            return;
        }

        self::where('reference_type', $type)
            ->whereIn('reference_id', $ids)
            ->whereDoesntHave('workOrders')
            ->delete();
    }
}

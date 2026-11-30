<?php

namespace App\Models\Sales;

use App\Models\Export\Bank;
use App\Models\Master\Customer;
use App\Traits\HasApproval;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PaymentIntimation extends Model
{
    use HasFactory, HasApproval;

    protected $fillable = [
        'customer_id',
        'sale_order_id',
        'bank_id',
        'bank',
        'payment_deposit',
        'company_id',
        'created_by',
        'attachment',
        'status',
    ];

    protected $casts = [
        'verified_at' => 'datetime',
    ];

    public const STATUSES = [
        'pending' => 'Pending',
        'verified' => 'Verified',
        'not_verified' => 'Not Verified',
        'rejected' => 'Rejected',
    ];

    protected static function booted(): void
    {
        // Only the change to verified is timed. Not fillable, so a request cannot set it.
        static::updating(function (self $intimation) {
            if ($intimation->isDirty('status') && $intimation->status === 'verified') {
                $intimation->verified_at = now();
            }
        });
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status ?? 'pending'] ?? (string) $this->status;
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function sale_order()
    {
        return $this->belongsTo(SalesOrder::class, 'sale_order_id');
    }

    public function bank()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function bank_relation()
    {
        return $this->belongsTo(Bank::class, 'bank_id');
    }

    public function deposits()
    {
        return $this->hasMany(PaymentIntimationDeposit::class, 'payment_intimation_id');
    }

    /** Table and view button. Managing or verifying includes viewing. */
    public static function canBeViewed(): bool
    {
        return canAccess('view-payment-intimation')
            || canAccess('mange-payment-intimation')
            || canAccess('payment-intimation-status');
    }

    /** Edit / delete: super-admin, or the user who created it and has the manage permission. */
    public function canBeManaged(): bool
    {
        $user = auth()->user();

        return $user?->user_type === 'super-admin'
            || ((int) $this->created_by === (int) $user?->id && canAccess('mange-payment-intimation'));
    }
}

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
        'type',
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

    /** Sales: Sale Order ke against. Export: Form-E ke against. Dono ek hi table me, type se alag. */
    public const TYPE_SALE_ORDER = 'sale_order';
    public const TYPE_EXPORT = 'export';

    /** Har type ki apni permissions - Sales wala Export ki nahi dekhta, Export wala Sales ki nahi */
    public const PERMISSIONS = [
        self::TYPE_SALE_ORDER => [
            'view' => 'view-payment-intimation',
            'manage' => 'mange-payment-intimation',
            'status' => 'payment-intimation-status',
            'notify' => 'payment-intimation',
        ],
        self::TYPE_EXPORT => [
            'view' => 'view-export-payment-intimation',
            'manage' => 'manage-export-payment-intimation',
            'status' => 'export-payment-intimation-status',
            'notify' => 'export-payment-intimation',
        ],
    ];

    public static function permissionFor(string $action, ?string $type = self::TYPE_SALE_ORDER): string
    {
        return self::PERMISSIONS[$type ?: self::TYPE_SALE_ORDER][$action];
    }

    public function scopeOfType($query, string $type)
    {
        return $query->where('type', $type);
    }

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

    /** Export type: jin Form-E ke against payment aayi (multiple) */
    public function formEs()
    {
        return $this->belongsToMany(\App\Models\Export\ExportFormE::class, 'payment_intimation_form_e', 'payment_intimation_id', 'export_form_e_id')
            ->withTimestamps();
    }

    /**
     * Export type: currency Form-E ke Export Order se (aage export me wahi currency chalti hai).
     * formEs.exportOrder.currency eager load kar lein to extra query nahi.
     */
    public function exportCurrencies()
    {
        $fromFormEs = $this->formEs->toBase()->map(fn ($formE) => $formE->exportOrder?->currency);
        // "Other" deposits (no Form-E) carry their own currency
        $fromOther = $this->deposits->toBase()->whereNull('export_form_e_id')->map(fn ($deposit) => $deposit->currency);

        return $fromFormEs->merge($fromOther)->filter()->unique('id')->values();
    }

    /** "USD" (ya kai hon to "USD, EUR"), na ho to null */
    public function getExportCurrencyAttribute(): ?string
    {
        return $this->exportCurrencies()
            ->map(fn ($currency) => $currency->currency_code ?: $currency->currency_name)
            ->filter()->implode(', ') ?: null;
    }

    /** Table and view button. Managing or verifying includes viewing. */
    public static function canBeViewed(string $type = self::TYPE_SALE_ORDER): bool
    {
        return canAccess(self::permissionFor('view', $type))
            || canAccess(self::permissionFor('manage', $type))
            || canAccess(self::permissionFor('status', $type));
    }

    /** Edit / delete: super-admin, or the user who created it and has the manage permission. */
    public function canBeManaged(): bool
    {
        $user = auth()->user();

        return $user?->user_type === 'super-admin'
            || ((int) $this->created_by === (int) $user?->id && canAccess(self::permissionFor('manage', $this->type)));
    }

    /** Status (verify) badalne ki permission, is intimation ke type ki */
    public function canChangeStatus(): bool
    {
        return canAccess(self::permissionFor('status', $this->type));
    }
}

<?php

namespace App\Services\Production;

use App\Models\Production\MachinePlanSetting;
use App\Models\Production\ProductionVoucher;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Who may see / change Production Vouchers (PV) and Machine Plan Settings (MPS).
 *
 *  - The super-admin sees everything. Every other user only sees the PVs / MPS of the plants assigned
 *    to them (company_user_role.plants of their current company), and needs the permission as well.
 *    PV approvers (approval module roles) see the PVs of their company locations, without plants.
 *  - PV: production-voucher-view (list / view), -create, -edit, -verify.
 *    Verify: a pending PV of one of the user's plants (the super-admin may verify any).
 *  - A PV stays editable after verification, until it goes to approval (pending / approved);
 *    a reverted PV is editable again (ProductionVoucherApprovalService).
 *  - A verified PV's MPS can no longer be edited / deleted; only its machine logs (Manage Logs) can.
 *  - MPS: production-machine-plan-setting (menu / list), machine-plan-setting-create / -edit / -delete / -logs.
 *    A user with production-voucher-verify and plants assigned gets the MPS of those plants (list and
 *    Manage Logs) without any MPS permission.
 */
class ProductionAccessService
{
    public const VERIFIED = 'verified';

    private static array $plantMemo = [];

    public static function isSuperAdmin(?User $user = null): bool
    {
        $user = $user ?: auth()->user();
        return $user && $user->user_type === 'super-admin';
    }

    public static function can(string $permission): bool
    {
        return auth()->check() && canAccess($permission);
    }

    /** Plant ids assigned to the user in their current company */
    public static function userPlantIds(?User $user = null): array
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return [];
        }
        $key = $user->id . ':' . $user->current_company_id;
        if (!array_key_exists($key, self::$plantMemo)) {
            $json = DB::table('company_user_role')
                ->where('user_id', $user->id)
                ->where('company_id', $user->current_company_id)
                ->value('plants');
            self::$plantMemo[$key] = array_values(array_unique(array_map('intval', (array) (json_decode((string) $json, true) ?? []))));
        }
        return self::$plantMemo[$key];
    }

    public static function hasPlant($plantId): bool
    {
        return $plantId && in_array((int) $plantId, self::userPlantIds(), true);
    }

    // ---------------------------------------------------------------- Production Voucher

    /** May open the PV list / view page (plant users: their plants; approvers: their locations) */
    public static function canListVouchers(): bool
    {
        return self::can('production-voucher-view') || self::can('production-voucher-verify')
            || ProductionVoucherApprovalService::isApprover();
    }

    /** Approver: the company locations whose vouchers they see and approve (no plants needed) */
    private static function approverLocationIds(): array
    {
        return ProductionVoucherApprovalService::isApprover() ? ProductionVoucherApprovalService::userLocationIds() : [];
    }

    /** Limit a PV query to what the user may see */
    public static function scopeVouchers(Builder $query): Builder
    {
        if (self::isSuperAdmin()) {
            return $query;
        }
        $table = $query->getModel()->getTable();
        $plants = self::userPlantIds();
        $locations = self::approverLocationIds();

        return $query->where(function ($q) use ($table, $plants, $locations) {
            $q->whereIn($table . '.plant_id', $plants ?: [0]);
            if ($locations) {
                $q->orWhereIn($table . '.location_id', $locations);
            }
        });
    }

    public static function canSeeVoucher(?ProductionVoucher $voucher): bool
    {
        return $voucher && (
            self::isSuperAdmin()
            || self::hasPlant($voucher->plant_id)
            || in_array((int) $voucher->location_id, self::approverLocationIds(), true)
        );
    }

    /** With the approvers (pending / partly approved) or approved: the voucher can no longer be edited */
    public static function isInApproval(?ProductionVoucher $voucher): bool
    {
        $status = strtolower((string) $voucher?->am_approval_status);
        return $status === 'approved' || str_starts_with($status, 'pending') || str_starts_with($status, 'partial');
    }

    public static function isVerified(?ProductionVoucher $voucher): bool
    {
        return $voucher && $voucher->verify_status === self::VERIFIED;
    }

    public static function canCreateVoucher(): bool
    {
        return self::can('production-voucher-create');
    }

    /** Editable (also after verification) until it goes to approval; a reverted voucher is editable again */
    public static function canEditVoucher(?ProductionVoucher $voucher): bool
    {
        return $voucher && !self::isInApproval($voucher)
            && self::can('production-voucher-edit')
            && self::canSeeVoucher($voucher);
    }

    public static function canVerifyVoucher(?ProductionVoucher $voucher): bool
    {
        if (!$voucher || self::isVerified($voucher) || !self::can('production-voucher-verify')) {
            return false;
        }
        return self::isSuperAdmin() || self::hasPlant($voucher->plant_id);
    }

    /** Why a PV cannot be changed (null: it can) */
    public static function voucherEditBlock(?ProductionVoucher $voucher): ?string
    {
        if (!$voucher) {
            return 'Production Voucher not found.';
        }
        if (self::isInApproval($voucher)) {
            return strtolower((string) $voucher->am_approval_status) === 'approved'
                ? "Production Voucher {$voucher->prod_no} is approved and can no longer be changed."
                : "Production Voucher {$voucher->prod_no} is with the approvers and cannot be changed (an approver can revert it for changes).";
        }
        if (!self::canSeeVoucher($voucher)) {
            return 'You do not have access to the plant of this Production Voucher.';
        }
        if (!self::can('production-voucher-edit')) {
            return 'You do not have permission to edit Production Vouchers.';
        }
        return null;
    }

    // ---------------------------------------------------------------- Machine Plan Setting

    /** Has production-voucher-verify and plants: gets those plants' MPS (list + Manage Logs) */
    public static function isPlantVerifier(): bool
    {
        return self::can('production-voucher-verify') && !empty(self::userPlantIds());
    }

    public static function canOpenPlans(): bool
    {
        return self::can('production-machine-plan-setting') || self::isPlantVerifier();
    }

    public static function scopePlans(Builder $query): Builder
    {
        if (self::isSuperAdmin()) {
            return $query;
        }
        return $query->whereIn($query->getModel()->getTable() . '.plant_id', self::userPlantIds() ?: [0]);
    }

    public static function canSeePlan(?MachinePlanSetting $plan): bool
    {
        return $plan && (self::isSuperAdmin() || self::hasPlant($plan->plant_id));
    }

    /** The plan's Production Voucher is verified: only its machine logs can still change */
    public static function isPlanLocked(?MachinePlanSetting $plan): bool
    {
        if (!$plan || !$plan->production_voucher_id) {
            return false;
        }
        return ProductionVoucher::where('id', $plan->production_voucher_id)->where('verify_status', self::VERIFIED)->exists();
    }

    public static function canCreatePlan(): bool
    {
        return self::can('machine-plan-setting-create');
    }

    public static function canEditPlan(?MachinePlanSetting $plan): bool
    {
        return $plan && self::can('machine-plan-setting-edit') && self::canSeePlan($plan) && !self::isPlanLocked($plan);
    }

    public static function canDeletePlan(?MachinePlanSetting $plan): bool
    {
        return $plan && self::can('machine-plan-setting-delete') && self::canSeePlan($plan) && !self::isPlanLocked($plan);
    }

    /** Update the plan's machine logs (Manage Logs) - still allowed after its PV is verified */
    public static function canUpdatePlanLogs(?MachinePlanSetting $plan): bool
    {
        return $plan && self::canSeePlan($plan)
            && (self::can('machine-plan-setting-logs') || self::isPlantVerifier());
    }

    /** Why a plan cannot be edited / deleted (null: it can) */
    public static function planChangeBlock(?MachinePlanSetting $plan, string $permission): ?string
    {
        if (!$plan) {
            return 'Machine Plan Setting not found.';
        }
        if (!self::canSeePlan($plan)) {
            return 'You do not have access to the plant of this Machine Plan Setting.';
        }
        if (self::isPlanLocked($plan)) {
            return 'The Production Voucher of this Machine Plan is verified: only its machine logs can still be updated.';
        }
        if (!self::can($permission)) {
            return 'You do not have permission for this action on Machine Plan Settings.';
        }
        return null;
    }

    // ---------------------------------------------------------------- Notifications

    /**
     * Active users of the company who have the plant assigned and at least one of the permissions
     * in their role for that company (the super-admin is not included: it has no plants).
     */
    public static function plantUsersWithAny($companyId, $plantId, array $permissions): Collection
    {
        if (!$plantId) {
            return collect();
        }

        $rows = DB::table('company_user_role')
            ->when($companyId, fn($q) => $q->where('company_id', $companyId))
            ->whereNotNull('plants')
            ->get(['user_id', 'role_id', 'plants'])
            ->filter(fn($row) => in_array((int) $plantId, array_map('intval', (array) (json_decode($row->plants, true) ?? [])), true));
        if ($rows->isEmpty()) {
            return collect();
        }

        $rolesWithPermission = DB::table('role_has_permissions as rp')
            ->join('permissions as p', 'p.id', '=', 'rp.permission_id')
            ->whereIn('p.name', $permissions)
            ->whereIn('rp.role_id', $rows->pluck('role_id')->filter()->unique())
            ->pluck('rp.role_id')->unique()->all();

        // The company role must also be one of the user's roles (same rule as canAccess)
        $userIds = $rows->filter(fn($row) => in_array($row->role_id, $rolesWithPermission))
            ->filter(fn($row) => DB::table('model_has_roles')->where('model_id', $row->user_id)->where('role_id', $row->role_id)->exists())
            ->pluck('user_id')->unique();

        return User::whereIn('id', $userIds)->where('status', 'active')->get();
    }
}

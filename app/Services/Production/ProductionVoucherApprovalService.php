<?php

namespace App\Services\Production;

use App\Models\ApprovalsModule\ApprovalModule;
use App\Models\Production\ProductionVoucher;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * When a Production Voucher goes to approval, and who approves it.
 *
 *  made / edited -> "awaiting" -> plant user verifies -> Quality Check + Utility Report (any order)
 *  -> both done: "pending" (with the approvers, who get a notification) -> approve, or revert
 *  -> reverted: the voucher is edited, saving sends it to approval again (or back to "awaiting").
 *
 * Approvers are the users with a role of the voucher's approval module; they see (and approve) the
 * vouchers of their company locations (e.g. Port Qasim: all its plants), without any plant assigned.
 */
class ProductionVoucherApprovalService
{
    private static ?array $roleIds = null;

    /** Role ids that approve Production Vouchers (approval module roles) */
    public static function approverRoleIds(): array
    {
        if (self::$roleIds === null) {
            $module = ApprovalModule::where('model_class', ProductionVoucher::class)->first();
            self::$roleIds = $module ? $module->roles->pluck('role_id')->map(fn($id) => (int) $id)->all() : [];
        }
        return self::$roleIds;
    }

    /** The user (default: logged in) has a voucher approver role in their current company */
    public static function isApprover(?User $user = null): bool
    {
        $user = $user ?: auth()->user();
        if (!$user || empty(self::approverRoleIds())) {
            return false;
        }
        // Same roles the approval trait checks: the user's roles + their current company role
        $roleIds = $user->roles->pluck('id')->map(fn($id) => (int) $id)->all();
        $companyRoleId = DB::table('company_user_role')->where('user_id', $user->id)
            ->where('company_id', $user->current_company_id)->value('role_id');
        if ($companyRoleId) {
            $roleIds[] = (int) $companyRoleId;
        }
        return !empty(array_intersect($roleIds, self::approverRoleIds()));
    }

    /** Company locations assigned to the user in their current company */
    public static function userLocationIds(?User $user = null): array
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return [];
        }
        $json = DB::table('company_user_role')->where('user_id', $user->id)
            ->where('company_id', $user->current_company_id)->value('locations');
        return array_values(array_unique(array_map('intval', (array) (json_decode((string) $json, true) ?? []))));
    }

    /** Verified, Quality Check done and Utility Report made */
    public static function isReady(ProductionVoucher $voucher): bool
    {
        if (!$voucher->isVerified() || $voucher->status !== 'qc_completed') {
            return false;
        }
        return Schema::hasTable('power_breakdowns')
            && DB::table('power_breakdowns')->where('production_voucher_id', $voucher->id)->exists();
    }

    /** What the voucher still waits for before approval (for the view page) */
    public static function missingSteps(ProductionVoucher $voucher): array
    {
        $missing = [];
        if (!$voucher->isVerified()) {
            $missing[] = 'Verification';
        }
        if ($voucher->status !== 'qc_completed') {
            $missing[] = 'Quality Check';
        }
        if (!Schema::hasTable('power_breakdowns') || !DB::table('power_breakdowns')->where('production_voucher_id', $voucher->id)->exists()) {
            $missing[] = 'Utility Report';
        }
        return $missing;
    }

    /**
     * An "awaiting" voucher whose Quality Check and Utility Report are both done goes to approval.
     * Called after a Quality Check / Utility Report is saved and after the voucher is saved.
     */
    public static function submitIfReady($voucherOrId): bool
    {
        $voucher = $voucherOrId instanceof ProductionVoucher ? $voucherOrId->fresh() : ProductionVoucher::find($voucherOrId);
        if (!$voucher || $voucher->am_approval_status !== ProductionVoucher::APPROVAL_AWAITING || !self::isReady($voucher)) {
            return false;
        }

        // Only one save sends it (two saves at the same moment: one wins)
        $sent = ProductionVoucher::where('id', $voucher->id)
            ->where('am_approval_status', ProductionVoucher::APPROVAL_AWAITING)
            ->update(['am_approval_status' => 'pending', 'am_change_made' => 1]);
        if (!$sent) {
            return false;
        }

        self::notifyApprovers($voucher->fresh());
        return true;
    }

    /**
     * After the voucher is saved: a reverted one is ready for approval again (as soon as its
     * Quality Check and Utility Report are there, which they normally still are).
     */
    public static function afterVoucherSaved(ProductionVoucher $voucher): void
    {
        $voucher = $voucher->fresh();
        if (strtolower((string) $voucher->am_approval_status) === 'reverted') {
            $voucher->update(['am_approval_status' => ProductionVoucher::APPROVAL_AWAITING, 'am_change_made' => 1]);
        }
        self::submitIfReady($voucher);
    }

    /** Active approvers of the voucher's company whose company locations include the voucher's location */
    public static function approvers(ProductionVoucher $voucher): Collection
    {
        $roleIds = self::approverRoleIds();
        if (empty($roleIds) || !$voucher->location_id) {
            return collect();
        }

        $rows = DB::table('company_user_role')
            ->when($voucher->company_id, fn($q) => $q->where('company_id', $voucher->company_id))
            ->whereNotNull('locations')
            ->get(['user_id', 'role_id', 'locations'])
            ->filter(fn($r) => in_array((int) $voucher->location_id, array_map('intval', (array) (json_decode($r->locations, true) ?? [])), true));
        if ($rows->isEmpty()) {
            return collect();
        }

        $userRoles = DB::table('model_has_roles')->whereIn('model_id', $rows->pluck('user_id'))->get(['model_id', 'role_id'])->groupBy('model_id');
        $userIds = $rows->filter(function ($r) use ($roleIds, $userRoles) {
            $ids = array_map('intval', array_merge([$r->role_id], ($userRoles[$r->user_id] ?? collect())->pluck('role_id')->all()));
            return !empty(array_intersect($ids, $roleIds));
        })->pluck('user_id')->unique();

        return User::whereIn('id', $userIds)->where('status', 'active')->get();
    }

    private static function notifyApprovers(ProductionVoucher $voucher): void
    {
        try {
            $users = self::approvers($voucher)->reject(fn($u) => (int) $u->id === (int) auth()->user()?->id);
            if ($users->isEmpty()) {
                return;
            }
            $voucher->loadMissing(['plant', 'location']);
            $url = route('production-voucher.index', ['view_id' => $voucher->id]);
            $message = '<a href="' . $url . '" style="color: inherit; text-decoration: none;">'
                . 'Production Voucher <strong>' . e($voucher->prod_no) . '</strong> ('
                . e($voucher->location?->name ?? '-') . ', ' . e($voucher->plant?->name ?? '-') . ') is verified, its Quality Check and '
                . 'Utility Report are done. It is waiting for your approval.</a>';

            // Not an alarm title: no beep
            NotificationService::send($users, $message, 'Production Voucher Approval', $url, auth()->user()?->id, $voucher->company_id);
        } catch (\Throwable $e) {
            Log::error('Production Voucher approval notification error: ' . $e->getMessage());
        }
    }
}

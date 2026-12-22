<?php

namespace App\Models\Fumigation;

use App\Http\Controllers\Fumigation\FumigationRequestController;
use App\Models\ApprovalsModule\ApprovalLog;
use App\Models\ApprovalsModule\ApprovalRow;
use App\Models\Master\FumigationCompany;
use App\Models\Production\JobOrder\JobOrderRawMaterialQcItem;
use App\Models\User;
use App\Traits\HasApproval;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class FumigationWorkOrder extends Model
{
    use SoftDeletes, HasApproval;

    protected $fillable = [
        'fumigation_request_id',
        'parent_work_order_id',
        'root_work_order_id',
        'company_id',
        'work_order_no',
        'work_order_date',
        'fumigation_by',
        'fumigation_type',
        'fumigation_company_id',
        'inventory_owner',
        'dosage',
        'quantity_mt',
        'review',
        'status',
        'completion_date',
        'completion_time',
        'exposure_days',
        'exposure_end_at',
        'completion_dosage',
        'completed_by',
        'completed_at',
        'exposure_result',
        'inspection_date',
        'inspection_time',
        'insect_found',
        'exposure_suggestion',
        'exposure_remarks',
        'exposure_approval_status',
        'am_change_made',
        'exposure_result_by',
        'exposure_result_at',
        'exposure_approved_by',
        'exposure_approved_at',
        'created_by',
    ];

    /** Permission needed to approve an un-success exposure result. */
    public const EXPOSURE_APPROVAL_PERMISSION = 'exposure-time-alert-un-successfull-approval';

    /** Role stored on the approval row / logs (approvers are decided by the permission, as in Dekh Confirmation). */
    private const APPROVAL_ROLE_ID = 1;

    /** Exposure Alert result options. */
    public const EXPOSURE_RESULTS = [
        'success' => 'Success',
        'un-success' => 'Un-Success',
    ];

    /** Suggestions on an un-successful exposure. */
    public const EXPOSURE_SUGGESTIONS = [
        're_process' => 'Re-Process',
        're_fumigation' => 'Re-Fumigation',
        'extend_exposure' => 'Extend Exposure Time',
        'increase_dosage' => 'Increase Dosage',
        'cleaning_sieving' => 'Cleaning / Sieving',
        'shift_location' => 'Shift to Another Location',
        'hold_stock' => 'Hold Stock (Quarantine)',
        'other' => 'Other',
    ];

    /** New work orders start as pending (database default). */
    protected $attributes = [
        'status' => 'pending',
    ];

    protected $casts = [
        'work_order_date' => 'date',
        'quantity_mt' => 'integer',
        'completion_date' => 'date',
        'exposure_days' => 'integer',
        'exposure_end_at' => 'datetime',
        'completed_at' => 'datetime',
        'inspection_date' => 'date',
        'insect_found' => 'boolean',
        'exposure_result_at' => 'datetime',
        'exposure_approved_at' => 'datetime',
    ];

    /** Work order this one was re-fumigated from (its un-success result was approved). */
    public function parentWorkOrder()
    {
        return $this->belongsTo(self::class, 'parent_work_order_id');
    }

    /** Re-fumigation work order(s) generated from this one. */
    public function childWorkOrders()
    {
        return $this->hasMany(self::class, 'parent_work_order_id');
    }

    /** First work order of the re-fumigation chain. */
    public function rootWorkOrder()
    {
        return $this->belongsTo(self::class, 'root_work_order_id');
    }

    /** Whole chain, oldest first: the root and every re-fumigation of it. */
    public function workOrderChain()
    {
        $rootId = $this->root_work_order_id ?? $this->id;

        return self::where('id', $rootId)
            ->orWhere('root_work_order_id', $rootId)
            ->orderBy('id')
            ->get();
    }

    /** User who marked the work order Completed. */
    public function completedBy()
    {
        return $this->belongsTo(User::class, 'completed_by');
    }

    /** User who approved the exposure result. */
    public function exposureApprovedBy()
    {
        return $this->belongsTo(User::class, 'exposure_approved_by');
    }

    /** Items used are entered only for internal fumigation or own inventory. */
    public function usesOwnItems(): bool
    {
        return $this->fumigation_by === 'internal' || $this->inventory_owner === 'own';
    }

    /** Items used in the fumigation (filled on completion). */
    public function items()
    {
        return $this->hasMany(FumigationWorkOrderItem::class, 'fumigation_work_order_id');
    }

    public function fumigationCompany()
    {
        return $this->belongsTo(FumigationCompany::class, 'fumigation_company_id');
    }

    /** Fumigation request the work order was generated for (RM QC row or custom). */
    public function fumigationRequest()
    {
        return $this->belongsTo(FumigationRequest::class, 'fumigation_request_id');
    }

    /* ---------------- Approval (un-success exposure result only) ---------------- */

    /** A saved result is final; only an un-success result that was reverted can be edited again. */
    public function isExposureResultLocked(): bool
    {
        if (empty($this->exposure_result)) {
            return false;
        }

        return !($this->exposure_result === 'un-success' && $this->exposure_approval_status === 'reverted');
    }

    /** No approval when the work order is created; it starts once an un-success result is saved. */
    public function createApprovalRows()
    {
        // Intentionally empty, see startExposureApproval()
    }

    /** Open a pending approval for a saved un-success result (new cycle if the last one was acted on). */
    public function startExposureApproval(): void
    {
        $module = $this->getApprovalModule();
        if (!$module) {
            return;
        }

        $cycle = $this->getCurrentApprovalCycle();
        $cycleActedOn = $this->approvalLogs()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $cycle)
            ->exists();
        if ($cycleActedOn) {
            $cycle++;
        }

        ApprovalRow::updateOrCreate([
            'module_id' => $module->id,
            'record_id' => $this->id,
            'approval_cycle' => $cycle,
        ], [
            'role_id' => self::APPROVAL_ROLE_ID,
            'required_count' => 1,
            'current_count' => 0,
            'status' => 'pending',
        ]);
    }

    /** Drop a still pending approval (result changed to success). */
    public function clearExposureApproval(): void
    {
        $module = $this->getApprovalModule();
        if (!$module) {
            return;
        }

        $this->approvalRows()
            ->where('module_id', $module->id)
            ->where('status', 'pending')
            ->delete();
    }

    /* ---------------- Location access (company location of the request, e.g. Port Qasim) ---------------- */

    /** Company location of the fumigation request the work order came from. */
    public function companyLocationId(): ?int
    {
        $this->loadMissing('fumigationRequest.reference');
        // Only an RM QC row has a qc (arrival ticket / custom keep the location on the request)
        $reference = $this->fumigationRequest?->reference;
        if ($reference instanceof JobOrderRawMaterialQcItem) {
            $reference->loadMissing('qc');
        }

        return $this->fumigationRequest?->companyLocationId();
    }

    /** Company locations the user is assigned to (project rule: get_locations). */
    public static function userLocationIds(?User $user = null): array
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return [];
        }

        return get_locations($user->id)->pluck('id')->map(fn ($id) => (int) $id)->all();
    }

    public function userHasLocationAccess(?User $user = null): bool
    {
        $user = $user ?? Auth::user();
        // Super-admin: no location check
        if ($user?->user_type === 'super-admin') {
            return true;
        }

        $locationId = $this->companyLocationId();

        return $locationId !== null && in_array($locationId, self::userLocationIds($user), true);
    }

    /** Work orders the user may see: all for a super-admin, else only the user's company locations. */
    public function scopeVisibleTo($query, ?User $user = null)
    {
        $user = $user ?? Auth::user();
        if ($user?->user_type === 'super-admin') {
            return $query;
        }

        return $query->forLocations(self::userLocationIds($user));
    }

    /** Only work orders whose request is at one of the given company locations. */
    public function scopeForLocations($query, array $locationIds)
    {
        return $query->whereHas('fumigationRequest', fn ($request) => $request->forLocations($locationIds));
    }

    /** Active users holding the approval permission (through a role, company role or directly). */
    public static function approvalPermissionUsers()
    {
        $permissionId = DB::table('permissions')->where('name', self::EXPOSURE_APPROVAL_PERMISSION)->value('id');
        if (!$permissionId) {
            return collect();
        }

        $roleIds = DB::table('role_has_permissions')->where('permission_id', $permissionId)->pluck('role_id');

        $userIds = DB::table('model_has_roles')
            ->whereIn('role_id', $roleIds)
            ->where('model_type', User::class)
            ->pluck('model_id')
            ->merge(DB::table('company_user_role')->whereIn('role_id', $roleIds)->pluck('user_id'))
            ->merge(DB::table('model_has_permissions')
                ->where('permission_id', $permissionId)
                ->where('model_type', User::class)
                ->pluck('model_id'))
            ->unique();

        return User::whereIn('id', $userIds)->where('status', 'active')->get();
    }

    /** Approvers for this work order: permission holders assigned to its location (super-admins too, only if they hold it). */
    public function approversForLocation()
    {
        $locationId = $this->companyLocationId();
        if ($locationId === null) {
            return collect();
        }

        return self::approvalPermissionUsers()
            ->filter(fn (User $user) => in_array($locationId, self::userLocationIds($user), true))
            ->values();
    }

    public static function userHasApprovalPermission(?User $user = null): bool
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return false;
        }

        if ($user->user_type === 'super-admin') {
            return true;
        }

        try {
            if (canAccess(self::EXPOSURE_APPROVAL_PERMISSION)) {
                return true;
            }
        } catch (\Throwable $e) {
            // canAccess aborts when the user has no company role
        }

        return $user->can(self::EXPOSURE_APPROVAL_PERMISSION);
    }

    public function canApprove($user = null): bool
    {
        if ($this->exposure_result !== 'un-success' || $this->exposure_approval_status !== 'pending') {
            return false;
        }

        if ((int) $this->am_change_made === 0) {
            return false;
        }

        // Permission + the work order's location (e.g. a Port Qasim approver only approves Port Qasim)
        return self::userHasApprovalPermission($user) && $this->userHasLocationAccess($user);
    }

    public function canUserApprove($user = null): bool
    {
        return $this->canApprove($user);
    }

    public function approve($comments = null): bool
    {
        $user = Auth::user();
        if (!$user || !$this->canApprove($user)) {
            return false;
        }

        $this->logApprovalAction($user, 'approved', $comments ?: 'Exposure result approved');
        $this->setCurrentCycleRowsStatus('approved', 1);

        $this->update([
            'exposure_approval_status' => 'approved',
            'am_change_made' => 1,
            'exposure_approved_by' => $user->id,
            'exposure_approved_at' => now(),
        ]);

        // Only the Re-Fumigation suggestion generates a new work order (other suggestions: decided later).
        // Runs inside ApprovalController's transaction: approval and the new work order succeed or fail together
        if ($this->exposure_suggestion === 're_fumigation') {
            $this->createReFumigationWorkOrder($user);
        }

        return true;
    }

    /** New work order for the approved un-success result, linked to this one (parent) and the chain's root. */
    public function createReFumigationWorkOrder(User $user): ?self
    {
        // Only one re-fumigation per work order
        if ($this->childWorkOrders()->exists()) {
            return null;
        }

        $date = now()->format('Y-m-d');

        return self::create([
            // Same fumigation request as the original
            'fumigation_request_id' => $this->fumigation_request_id,
            'parent_work_order_id' => $this->id,
            'root_work_order_id' => $this->root_work_order_id ?? $this->id,
            'company_id' => $this->company_id,
            'work_order_no' => FumigationRequestController::generateWorkOrderNumber($date),
            'work_order_date' => $date,
            'fumigation_by' => $this->fumigation_by,
            'fumigation_type' => $this->fumigation_type,
            'fumigation_company_id' => $this->fumigation_company_id,
            'inventory_owner' => $this->inventory_owner,
            'dosage' => $this->dosage,
            'quantity_mt' => $this->quantity_mt,
            'review' => "Re-fumigation of work order {$this->work_order_no}",
            'status' => 'pending',
            'created_by' => $user->id,
        ]);
    }

    public function reject($comments = null): bool
    {
        return $this->closeApproval('rejected', $comments ?: 'Exposure result declined');
    }

    public function revert($comments = null): bool
    {
        return $this->closeApproval('reverted', $comments ?: 'Exposure result reverted');
    }

    /** Reject: final (stays read only). Revert: sent back, editable to save again and restart approval. */
    private function closeApproval(string $action, string $comments): bool
    {
        $user = Auth::user();
        if (!$user || !self::userHasApprovalPermission($user) || !$this->userHasLocationAccess($user)) {
            return false;
        }

        $module = $this->getApprovalModule();
        $this->approvalLogs()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $this->getCurrentApprovalCycle())
            ->where('status', 'active')
            ->update(['status' => 'inactive']);

        $this->logApprovalAction($user, $action, $comments);
        $this->setCurrentCycleRowsStatus($action);

        $this->update([
            'exposure_approval_status' => $action,
            // ApprovalController sets 0 before reject; reset it so the page doesn't ask for changes on a final reject
            'am_change_made' => $action === 'reverted' ? 0 : 1,
        ]);

        return true;
    }

    private function logApprovalAction(User $user, string $action, string $comments): void
    {
        ApprovalLog::create([
            'module_id' => $this->getApprovalModule()->id,
            'record_id' => $this->id,
            'user_id' => $user->id,
            // Same role as the approval row, so <x-approval-status> shows the user under it
            'role_id' => self::APPROVAL_ROLE_ID,
            'action' => $action,
            'status' => 'active',
            'approval_cycle' => $this->getCurrentApprovalCycle(),
            'comments' => $comments,
        ]);
    }

    private function setCurrentCycleRowsStatus(string $status, ?int $currentCount = null): void
    {
        $data = ['status' => $status];
        if ($currentCount !== null) {
            $data['current_count'] = $currentCount;
        }

        $this->approvalRows()
            ->where('module_id', $this->getApprovalModule()->id)
            ->where('approval_cycle', $this->getCurrentApprovalCycle())
            ->update($data);
    }

    /** Names shown in <x-approval-status>: approvers of this work order's location. */
    public function getEligibleApproverNamesForRole($role): string
    {
        return $this->approversForLocation()
            ->where('user_type', '!=', 'super-admin')
            ->pluck('name')
            ->implode(', ');
    }
}

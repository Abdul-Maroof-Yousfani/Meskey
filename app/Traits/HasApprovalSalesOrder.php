<?php

namespace App\Traits;

use App\Models\ApprovalsModule\ApprovalLog;
use App\Models\ApprovalsModule\ApprovalModule;
use App\Models\ApprovalsModule\ApprovalModuleRole;
use App\Models\ApprovalsModule\ApprovalRow;
use App\Models\User;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

trait HasApprovalSalesOrder
{
    protected $approvalModuleCache = null;

    protected static function bootHasApprovalSalesOrder()
    {
        static::creating(function ($model) {
            if (empty($model->so_approval_stage)) {
                $model->so_approval_stage = 'stage_1_pending';
            }
            if (empty($model->am_approval_status)) {
                $model->am_approval_status = 'pending';
            }
        });

        static::created(function ($model) {
            $model->createApprovalRows();
        });
    }

    public function approvalLogs(): HasMany
    {
        return $this->hasMany(ApprovalLog::class, 'record_id');
    }

    public function approvalRows(): HasMany
    {
        return $this->hasMany(ApprovalRow::class, 'record_id');
    }

    public function getApprovalModule()
    {
        if ($this->approvalModuleCache === null) {
            $this->approvalModuleCache = ApprovalModule::where('model_class', get_class($this))->first();
        }
        return $this->approvalModuleCache;
    }

    public function getApprovalRowsForModule()
    {
        $module = $this->getApprovalModule();
        if (!$module) {
            return collect();
        }

        return $this->approvalRows()->where('module_id', $module->id)->get();
    }

    public function getCurrentApprovalCycle(): int
    {
        $module = $this->getApprovalModule();
        $moduleId = $module ? $module->id : 16;

        $logCycle = (int) ($this->approvalLogs()
            ->where('module_id', $moduleId)
            ->max('approval_cycle') ?? 1);

        $rowCycle = (int) ($this->approvalRows()
            ->where('module_id', $moduleId)
            ->max('approval_cycle') ?? 1);

        return max(1, $logCycle, $rowCycle);
    }

    public function getRequiredApprovals(): array
    {
        $module = $this->getApprovalModule();
        if (!$module) {
            return [];
        }

        $currentCycle = $this->getCurrentApprovalCycle();
        return $this->approvalRows()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->pluck('required_count', 'role_id')
            ->toArray();
    }

    public function getCurrentApprovals(): array
    {
        $module = $this->getApprovalModule();
        if (!$module) {
            return [];
        }

        $currentCycle = $this->getCurrentApprovalCycle();
        return $this->approvalRows()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->pluck('current_count', 'role_id')
            ->toArray();
    }

    public function getApprovalStatus(): string
    {
        return strtolower($this->am_approval_status ?? 'pending');
    }

    public function getApprovalStage(): string
    {
        return strtolower($this->so_approval_stage ?? 'stage_1_pending');
    }

    /**
     * Check if a user has Sale Order Approval permission.
     */
    public function userHasSalesOrderPermission(User $user): bool
    {
        if ($user->user_type === 'super-admin') {
            return true;
        }

        return $user->can('sale-order-approval');
    }

    /**
     * Does the user have one of this SO's factories (arrival location or its factory rows)?
     * An SO with no factory set is open to all.
     */
    public function userHasSoFactory(User $user): bool
    {
        $soFactoryIds = array_values(array_unique(array_filter(array_merge(
            [$this->arrival_location_id],
            $this->factories ? $this->factories->pluck('arrival_location_id')->toArray() : []
        ))));
        if (empty($soFactoryIds)) {
            return true;
        }

        return !empty(array_intersect($soFactoryIds, static::getUserFactoryLocationIds($user)));
    }

    /**
     * Check if a user is authorized to act (approve/reject/revert) at the current stage.
     */
    public function canAct(User $user = null): bool
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return false;
        }

        // If main status is rejected
        $mainStatus = strtolower($this->am_approval_status ?? '');
        if ($mainStatus === 'rejected') {
            return false;
        }

        $currentStage = $this->getApprovalStage();
        if ($currentStage === 'rejected') {
            return false;
        }

        // -------------------------------------------------------------
        // STAGE 1: Branch / Parent / Self Approval
        // -------------------------------------------------------------
        if ($currentStage === 'stage_1_pending') {
            $creatorId = $this->created_by ?? Auth::id();
            $creator = User::find($creatorId);

            $parentId = $creator?->parent_user_id;
            if (empty($parentId) && !empty($this->parent_user_id) && $this->parent_user_id != $creatorId) {
                $parentId = $this->parent_user_id;
            }

            // Case A: Creator has a parent user (different from himself)
            if (!empty($parentId) && $parentId != $creatorId) {
                // The creator CANNOT approve his own order when he has a parent!
                if ($user->id == $creatorId) {
                    return false;
                }

                // 1. Parent user himself can act
                if ($user->id == $parentId) {
                    return true;
                }

                // 2. Any other child user under the same parent who has sale-order-approval permission
                //    and has the SO's factory (same rule as the SO list and the Stage 1 approver names)
                if ($user->parent_user_id == $parentId && $this->userHasSalesOrderPermission($user)) {
                    return $this->userHasSoFactory($user);
                }

                return false;
            }

            // Case B: Creator has NO parent user (creator is the parent / root user)
            // 1. Creator himself (as parent) can approve at Stage 1
            if ($creator && $user->id == $creator->id) {
                return true;
            }

            // 2. Any child user under this creator who has sale-order-approval permission
            // if ($creator && $user->parent_user_id == $creator->id && $this->userHasSalesOrderPermission($user)) {
            //     return true;
            // }

            return false;
        }

        // -------------------------------------------------------------
        // STAGE 2: Head Office Approval (Mandatory)
        // -------------------------------------------------------------
        if ($currentStage === 'headoffice_pending') {
            // Must have 'headoffice-saleorder-approval' permission OR be super-admin
            return $user->user_type === 'super-admin' || $user->can('headoffice-saleorder-approval');
        }

        return false;
    }

    /**
     * Determine if current authenticated user (or provided user) can approve at the current stage.
     */
    public function canApprove(User $user = null): bool
    {
        $user = $user ?? Auth::user();
        if (!$user) {
            return false;
        }

        // If changes required (reverted) and not yet modified
        if (isset($this->am_change_made) && $this->am_change_made == 0) {
            return false;
        }

        $mainStatus = strtolower($this->am_approval_status ?? '');
        $hasAmendment = method_exists($this, 'hasPendingDeliveryDateAmendment') && $this->hasPendingDeliveryDateAmendment();
        if ($mainStatus === 'approved' && !$hasAmendment) {
            return false;
        }

        $currentStage = $this->getApprovalStage();
        if ($currentStage === 'approved' && !$hasAmendment) {
            return false;
        }

        $currentCycle = $this->getCurrentApprovalCycle();
        $module = $this->getApprovalModule();
        $moduleId = $module ? $module->id : 16;

        // Check if user already took an approved action in this current cycle for this stage
        if ($currentStage === 'stage_1_pending') {
            $alreadyActed = $this->approvalLogs()
                ->where('module_id', $moduleId)
                ->where('approval_cycle', $currentCycle)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->whereIn('action', ['approved', 'partial_approved'])
                ->exists();
            if ($alreadyActed) {
                return false;
            }
        } elseif ($currentStage === 'headoffice_pending') {
            $alreadyApprovedHO = $this->approvalLogs()
                ->where('module_id', $moduleId)
                ->where('approval_cycle', $currentCycle)
                ->where('user_id', $user->id)
                ->where('status', 'active')
                ->where('action', 'approved')
                ->exists();
            if ($alreadyApprovedHO) {
                return false;
            }
        }

        return $this->canAct($user);
    }

    public function canUserApprove(User $user = null): bool
    {
        return $this->canApprove($user);
    }

    /**
     * Create initial approval rows upon creation.
     */
    public function createApprovalRows()
    {
        $module = $this->getApprovalModule();
        $moduleId = $module ? $module->id : null;
        $currentCycle = $this->getCurrentApprovalCycle();
        $creator = User::find($this->created_by ?? Auth::id());

        // Resolve role for Stage 1
        $stage1RoleId = 1;
        $parentId = $creator?->parent_user_id;
        if (empty($parentId) && !empty($this->parent_user_id) && $this->parent_user_id != $creator?->id) {
            $parentId = $this->parent_user_id;
        }
        if (!empty($parentId)) {
            $parent = User::find($parentId);
            $stage1RoleId = $parent?->roles()?->latest()?->first()?->id ?? ($creator?->roles()?->latest()?->first()?->id ?? 1);
        } elseif ($creator) {
            $stage1RoleId = $creator->roles()?->latest()?->first()?->id ?? 1;
        }

        // Resolve role for Stage 2 (Head Office / Admin)
        $hoRoleId = 1; // Admin role

        if ($stage1RoleId == $hoRoleId) {
            $fallbackRole = ApprovalModuleRole::where('module_id', $moduleId)->where('role_id', '!=', $hoRoleId)->first();
            if ($fallbackRole) {
                $stage1RoleId = $fallbackRole->role_id;
            }
        }

        // Stage 1 Row
        ApprovalRow::create([
            'module_id' => $moduleId,
            'record_id' => $this->id,
            'role_id' => $stage1RoleId,
            'required_count' => 1,
            'current_count' => 0,
            'approval_cycle' => $currentCycle,
            'status' => 'pending'
        ]);

        // Stage 2 Row
        if ($stage1RoleId != $hoRoleId) {
            ApprovalRow::create([
                'module_id' => $moduleId,
                'record_id' => $this->id,
                'role_id' => $hoRoleId,
                'required_count' => 1,
                'current_count' => 0,
                'approval_cycle' => $currentCycle,
                'status' => 'pending'
            ]);
        }
    }

    /**
     * Get users eligible to approve Stage 1 for this Sale Order.
     */
    public function getStage1EligibleApprovers()
    {
        $creator = $this->creator ?: User::find($this->created_by);
        $parentId = $creator?->parent_user_id ?: $this->parent_user_id;

        $users = collect();
        if (!empty($parentId) && (!empty($creator?->id) ? $parentId != $creator->id : true)) {
            $parent = User::find($parentId);
            if ($parent && $parent->status === 'active') {
                $users->push($parent);
            }
            $siblings = User::where('parent_user_id', $parentId)
                ->where('status', 'active')
                ->get();
            foreach ($siblings as $s) {
                if ($s->id != $creator?->id && $this->userHasSalesOrderPermission($s)) {
                    $users->push($s);
                }
            }
        } elseif ($creator) {
            if ($creator->status === 'active') {
                $users->push($creator);
            }
            $children = User::where('parent_user_id', $creator->id)
                ->where('status', 'active')
                ->get();
            foreach ($children as $c) {
                if ($this->userHasSalesOrderPermission($c)) {
                    $users->push($c);
                }
            }
        }

        $soFactoryIds = array_values(array_unique(array_filter(array_merge(
            [$this->arrival_location_id],
            $this->factories ? $this->factories->pluck('arrival_location_id')->toArray() : []
        ))));

        return $users->unique('id')->filter(function ($u) use ($soFactoryIds, $parentId) {
            if (!empty($parentId) && $u->id == $parentId) {
                return true;
            }
            if (!empty($soFactoryIds)) {
                $uFactoryIds = static::getUserFactoryLocationIds($u);
                return !empty(array_intersect($soFactoryIds, $uFactoryIds));
            }
            return true;
        })->values();
    }

    /**
     * Get comma-separated names of eligible Stage 1 approvers.
     */
    public function getStage1EligibleApproverNames(): string
    {
        return $this->getStage1EligibleApprovers()->pluck('name')->join(', ');
    }

    /**
     * Get users eligible for Head Office Stage 2 approval.
     */
    public function getStage2EligibleApprovers()
    {
        $hoUsers = User::permission('headoffice-saleorder-approval')
            ->where('status', 'active')
            ->where('user_type', '!=', 'super-admin')
            ->get();

        if ($hoUsers->isEmpty()) {
            $hoUsers = User::permission('headoffice-saleorder-approval')
                ->where('status', 'active')
                ->get();
        }

        $soFactoryIds = array_values(array_unique(array_filter(array_merge(
            [$this->arrival_location_id],
            $this->factories ? $this->factories->pluck('arrival_location_id')->toArray() : []
        ))));

        return $hoUsers->filter(function ($u) use ($soFactoryIds) {
            if (!empty($soFactoryIds)) {
                $uFactoryIds = static::getUserFactoryLocationIds($u);
                return !empty(array_intersect($soFactoryIds, $uFactoryIds));
            }
            return true;
        })->values();
    }

    /**
     * Get comma-separated names of eligible Head Office approvers.
     */
    public function getStage2EligibleApproverNames(): string
    {
        return $this->getStage2EligibleApprovers()->pluck('name')->join(', ');
    }

    /**
     * Resolve the Stage 1 approval log for the given cycle.
     */
    public function getStage1ApprovalLog($cycle = null)
    {
        $cycle = $cycle ?? $this->getCurrentApprovalCycle();

        if ($this->so_approval_stage === 'stage_1_pending') {
            return null;
        }

        $log = $this->approvalLogs()
            ->where('approval_cycle', $cycle)
            ->where('action', 'partial_approved')
            ->latest('id')
            ->first();

        if ($log) {
            return $log;
        }

        if (in_array($this->so_approval_stage, ['headoffice_pending', 'approved'])) {
            return $this->approvalLogs()
                ->where('approval_cycle', $cycle)
                ->whereIn('action', ['approved', 'partial_approved'])
                ->oldest('id')
                ->first();
        }

        if (in_array($this->so_approval_stage, ['rejected', 'reverted'])) {
            return $this->approvalLogs()
                ->where('approval_cycle', $cycle)
                ->whereIn('action', ['rejected', 'reverted'])
                ->latest('id')
                ->first();
        }

        return null;
    }

    /**
     * Resolve the Stage 2 (Head Office) approval log for the given cycle.
     */
    public function getStage2ApprovalLog($cycle = null)
    {
        $cycle = $cycle ?? $this->getCurrentApprovalCycle();

        if ($this->so_approval_stage !== 'approved') {
            return null;
        }

        return $this->approvalLogs()
            ->where('approval_cycle', $cycle)
            ->where('action', 'approved')
            ->latest('id')
            ->first();
    }

    /**
     * Get display role name for Stage 1.
     */
    public function getStage1RoleName($cycle = null): string
    {
        $creator = $this->creator ?: User::find($this->created_by);
        $parentId = $creator?->parent_user_id ?: $this->parent_user_id;
        if (!empty($parentId)) {
            $parent = User::find($parentId);
            $roleName = $parent?->roles()?->latest()?->first()?->name;
            if ($roleName) {
                return $roleName;
            }
        }

        $cycle = $cycle ?? $this->getCurrentApprovalCycle();
        $row = $this->approvalRows()
            ->where('approval_cycle', $cycle)
            ->where('role_id', '!=', 1)
            ->orderBy('id', 'desc')
            ->first();

        if ($row && $row->role) {
            return $row->role->name;
        }

        return 'Branch / Parent';
    }

    /**
     * Create a new approval cycle (for Delivery Date Amendment or Re-submission after revert).
     */
    public function createNewApprovalCycle(): int
    {
        $module = $this->getApprovalModule();
        $moduleId = $module ? $module->id : 16;
        $newCycle = $this->getCurrentApprovalCycle() + 1;

        $creator = User::find($this->created_by ?? Auth::id());
        $stage1RoleId = 1;
        $parentId = $creator?->parent_user_id;
        if (empty($parentId) && !empty($this->parent_user_id) && $this->parent_user_id != $creator?->id) {
            $parentId = $this->parent_user_id;
        }
        if (!empty($parentId)) {
            $parent = User::find($parentId);
            $stage1RoleId = $parent?->roles()?->latest()?->first()?->id ?? ($creator?->roles()?->latest()?->first()?->id ?? 1);
        } elseif ($creator) {
            $stage1RoleId = $creator->roles()?->latest()?->first()?->id ?? 1;
        }

        $hoRoleId = 1;

        if ($stage1RoleId == $hoRoleId) {
            $fallbackRole = ApprovalModuleRole::where('module_id', $moduleId)->where('role_id', '!=', $hoRoleId)->first();
            if ($fallbackRole) {
                $stage1RoleId = $fallbackRole->role_id;
            }
        }

        // Stage 1 Row
        ApprovalRow::create([
            'module_id' => $moduleId,
            'record_id' => $this->id,
            'role_id' => $stage1RoleId,
            'required_count' => 1,
            'current_count' => 0,
            'approval_cycle' => $newCycle,
            'status' => 'pending'
        ]);

        // Stage 2 Row
        if ($stage1RoleId != $hoRoleId) {
            ApprovalRow::create([
                'module_id' => $moduleId,
                'record_id' => $this->id,
                'role_id' => $hoRoleId,
                'required_count' => 1,
                'current_count' => 0,
                'approval_cycle' => $newCycle,
                'status' => 'pending'
            ]);
        }

        $this->so_approval_stage = 'stage_1_pending';
        $this->am_approval_status = 'pending';
        $this->am_change_made = 1;
        $this->saveQuietly();

        return $newCycle;
    }

    /**
     * Approve the Sales Order according to current sequential stage.
     */
    public function approve($comments = null): bool
    {
        $user = Auth::user();
        if (!$user || !$this->canApprove($user)) {
            return false;
        }

        $module = $this->getApprovalModule();
        $moduleId = $module ? $module->id : 16;
        $currentCycle = $this->getCurrentApprovalCycle();
        $userRole = $user->roles()->latest()->first();
        $roleId = $userRole ? $userRole->id : 1;

        $currentStage = $this->getApprovalStage();

        // -------------------------------------------------------------
        // ACTION AT STAGE 1: Move to Head Office Pending
        // -------------------------------------------------------------
        if ($currentStage === 'stage_1_pending') {
            ApprovalLog::create([
                'module_id' => $moduleId,
                'record_id' => $this->id,
                'user_id' => $user->id,
                'role_id' => $roleId,
                'action' => 'partial_approved',
                'status' => 'active',
                'approval_cycle' => $currentCycle,
                'comments' => $comments ?: 'Stage 1 Approved',
            ]);

            // Mark Stage 1 pending row as approved
            $firstPendingRow = $this->approvalRows()
                ->where('module_id', $moduleId)
                ->where('approval_cycle', $currentCycle)
                ->where('status', 'pending')
                ->orderBy('id', 'asc')
                ->first();

            if ($firstPendingRow) {
                $firstPendingRow->update(['status' => 'approved', 'current_count' => 1]);
            }

            $this->so_approval_stage = 'headoffice_pending';
            $this->am_approval_status = 'pending';
            $this->saveQuietly();

            \App\Services\SaleNotificationService::sendSaleOrderHeadOfficeNotification($this);

            return true;
        }

        // -------------------------------------------------------------
        // ACTION AT STAGE 2 (HEAD OFFICE): Final Approval
        // -------------------------------------------------------------
        if ($currentStage === 'headoffice_pending') {
            ApprovalLog::create([
                'module_id' => $moduleId,
                'record_id' => $this->id,
                'user_id' => $user->id,
                'role_id' => $roleId,
                'action' => 'approved',
                'status' => 'active',
                'approval_cycle' => $currentCycle,
                'comments' => $comments ?: 'Head Office Approved',
            ]);

            // Mark Stage 2 pending row as approved
            $hoPendingRow = $this->approvalRows()
                ->where('module_id', $moduleId)
                ->where('approval_cycle', $currentCycle)
                ->where('status', 'pending')
                ->orderBy('id', 'asc')
                ->first();

            if ($hoPendingRow) {
                $hoPendingRow->update(['status' => 'approved', 'current_count' => 1]);
            }

            $this->so_approval_stage = 'approved';
            $this->am_approval_status = 'approved';
            $this->am_change_made = 1;
            $this->saveQuietly();

            $wasDateAmendment = $this->hasPendingDeliveryDateAmendment();

            $this->onApprovalComplete();

            \App\Services\SaleNotificationService::sendSaleOrderDecisionNotification($this, 'approved', null, $wasDateAmendment);

            return true;
        }

        return false;
    }

    /**
     * Reject the Sales Order permanently.
     */
    public function reject($comments = null): bool
    {
        $user = Auth::user();
        if (!$user || !$this->canAct($user)) {
            return false;
        }

        $module = $this->getApprovalModule();
        $moduleId = $module ? $module->id : 16;
        $currentCycle = $this->getCurrentApprovalCycle();
        $userRole = $user->roles()->latest()->first();
        $roleId = $userRole ? $userRole->id : 1;

        $this->approvalLogs()
            ->where('module_id', $moduleId)
            ->where('approval_cycle', $currentCycle)
            ->where('status', 'active')
            ->update(['status' => 'inactive']);

        ApprovalLog::create([
            'module_id' => $moduleId,
            'record_id' => $this->id,
            'user_id' => $user->id,
            'role_id' => $roleId,
            'action' => 'rejected',
            'status' => 'active',
            'approval_cycle' => $currentCycle,
            'comments' => $comments ?: 'Declined',
        ]);

        $this->approvalRows()
            ->where('module_id', $moduleId)
            ->where('approval_cycle', $currentCycle)
            ->update(['status' => 'rejected']);

        $this->so_approval_stage = 'rejected';
        $this->am_approval_status = 'rejected';
        $this->am_change_made = 0;
        $this->saveQuietly();

        $wasDateAmendment = $this->hasPendingDeliveryDateAmendment();

        $this->onApprovalRejected();

        \App\Services\SaleNotificationService::sendSaleOrderDecisionNotification($this, 'rejected', $comments, $wasDateAmendment);

        return true;
    }

    /**
     * Revert the Sales Order for modification.
     */
    public function revert($comments = null): bool
    {
        $user = Auth::user();
        if (!$user || !$this->canAct($user)) {
            return false;
        }

        $module = $this->getApprovalModule();
        $moduleId = $module ? $module->id : 16;
        $currentCycle = $this->getCurrentApprovalCycle();
        $userRole = $user->roles()->latest()->first();
        $roleId = $userRole ? $userRole->id : 1;

        $this->approvalLogs()
            ->where('module_id', $moduleId)
            ->where('approval_cycle', $currentCycle)
            ->where('status', 'active')
            ->update(['status' => 'inactive']);

        ApprovalLog::create([
            'module_id' => $moduleId,
            'record_id' => $this->id,
            'user_id' => $user->id,
            'role_id' => $roleId,
            'action' => 'reverted',
            'status' => 'active',
            'approval_cycle' => $currentCycle,
            'comments' => $comments ?: 'Reverted for modification',
        ]);

        $this->approvalRows()
            ->where('module_id', $moduleId)
            ->where('approval_cycle', $currentCycle)
            ->update(['status' => 'reverted']);

        $this->so_approval_stage = 'reverted';
        $this->am_approval_status = 'reverted';
        $this->am_change_made = 0;
        $this->saveQuietly();

        $wasDateAmendment = $this->hasPendingDeliveryDateAmendment();

        $this->onApprovalReverted();

        \App\Services\SaleNotificationService::sendSaleOrderDecisionNotification($this, 'reverted', $comments, $wasDateAmendment);

        return true;
    }

    /**
     * Resubmit Sales Order after edit. Starts a new cycle and resets to Stage 1.
     */
    public function resubmitAfterEdit(): void
    {
        $this->createNewApprovalCycle();
    }

    protected function onApprovalComplete()
    {
        // Handled in SalesOrder model
    }

    protected function onApprovalRejected()
    {
        // Handled in SalesOrder model
    }

    protected function onApprovalReverted()
    {
        // Handled in SalesOrder model
    }
}

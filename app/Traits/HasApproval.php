<?php

namespace App\Traits;

use App\Models\ApprovalsModule\ApprovalLog;
use App\Models\ApprovalsModule\ApprovalModule;
use App\Models\ApprovalsModule\ApprovalRow;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

trait HasApproval
{
    protected $approvalModuleCache = null;

    protected static function bootHasApproval()
    {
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

    public function getApprovalStatus()
    {
        $module = $this->getApprovalModule();
        if (!$module) {
            return 'not_required';
        }

        if (isset($this->am_change_made) && $this->am_change_made == 0) {
            return 'changes_required';
        }
        $currentCycle = $this->getCurrentApprovalCycle();
        $approvalRows = $this->approvalRows()->where('module_id', $module->id)->where('approval_cycle', $currentCycle)->get();
        foreach ($approvalRows as $row) {
            if ($row->status === 'rejected') {
                return 'rejected';
            }
            if ($row->status === 'pending') {
                return 'pending';
            }
            if ($row->status === 'partial_approved') {
                return 'partial_approved';
            }
        }

        return 'approved';
    }

    public function getCurrentApprovalCycle()
    {
        $module = $this->getApprovalModule();
        if (!$module) {
            return 1;
        }

        return $this->approvalRows()->where('module_id', $module->id)->max('approval_cycle') ?? 1;
    }

    public function createApprovalRows()
    {
        $module = $this->getApprovalModule();
        if (!$module) {
            return;
        }

        $currentCycle = $this->getCurrentApprovalCycle();

        foreach ($module->roles as $moduleRole) {
            ApprovalRow::create([
                'module_id' => $module->id,
                'record_id' => $this->id,
                'role_id' => $moduleRole->role_id,
                'required_count' => $moduleRole->approval_count,
                'current_count' => 0,
                'approval_cycle' => $currentCycle,
                'status' => 'pending'
            ]);
        }
    }

    public function getRequiredApprovals()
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

    public function getCurrentApprovals()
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
    public function getUserRoleIdsForApproval($user = null)
    {
        $user = $user ?: Auth::user();
        if (!$user) {
            return [];
        }

        $userRoleIds = $user->roles->pluck('id')->toArray();
        $currentCompanyId = $user->current_company_id;
        if ($currentCompanyId) {
            $companyRole = $user->companies()->where('company_id', $currentCompanyId)->first();
            if ($companyRole && $companyRole->pivot->role_id) {
                $userRoleIds[] = $companyRole->pivot->role_id;
            }
        }

        return array_values(array_unique(array_filter($userRoleIds)));
    }

    /**
     * Roles allowed to act on this record: the module's current roles plus the roles
     * saved on the record's current approval rows, so approvers removed from the module
     * can still act on records created while they were assigned.
     */
    public function getApproverRoleIds($module = null): array
    {
        $module = $module ?: $this->getApprovalModule();
        if (!$module) {
            return [];
        }

        $moduleRoleIds = $module->roles->pluck('role_id')->toArray();

        $rowRoleIds = $this->exists
            ? $this->approvalRows()
                ->where('module_id', $module->id)
                ->where('approval_cycle', $this->getCurrentApprovalCycle())
                ->pluck('role_id')
                ->toArray()
            : [];

        return array_values(array_unique(array_filter(array_merge($moduleRoleIds, $rowRoleIds))));
    }

    public function getMatchingApprovalRow($user = null, $module = null, $currentCycle = null)
    {
        $user = $user ?: Auth::user();
        $module = $module ?: $this->getApprovalModule();
        $currentCycle = $currentCycle ?: $this->getCurrentApprovalCycle();

        if (!$user || !$module) {
            return null;
        }

        $userRoleIds = $this->getUserRoleIdsForApproval($user);

        if ($module->requires_sequential_approval) {
            $pendingRow = $this->approvalRows()
                ->where('module_id', $module->id)
                ->where('approval_cycle', $currentCycle)
                ->orderBy('id')
                ->whereColumn('current_count', '<', 'required_count')
                ->first();

            if ($pendingRow && in_array($pendingRow->role_id, $userRoleIds)) {
                return $pendingRow;
            }
            return null;
        }

        $row = $this->approvalRows()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->whereIn('role_id', $userRoleIds)
            ->whereColumn('current_count', '<', 'required_count')
            ->first();

        if (!$row) {
            $row = $this->approvalRows()
                ->where('module_id', $module->id)
                ->where('approval_cycle', $currentCycle)
                ->whereIn('role_id', $userRoleIds)
                ->where('status', 'pending')
                ->first();
        }

        if (!$row) {
            $row = $this->approvalRows()
                ->where('module_id', $module->id)
                ->where('approval_cycle', $currentCycle)
                ->whereIn('role_id', $userRoleIds)
                ->first();
        }

        return $row;
    }

    public function canUserApprove() {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        $module = $this->getApprovalModule();
        if (!$module) {
            return false;
        }
        if (isset($this->am_change_made) && $this->am_change_made == 0) {
            return false;
        }
        $statusCol = $module->approval_column ?? 'am_approval_status';
        if (isset($this->$statusCol) && in_array(strtolower($this->$statusCol), ['approved', 'rejected', 'reverted'])) {
            return false;
        }
        $userRoleIds = $this->getUserRoleIdsForApproval($user);
        $requiredRoles = $this->getApproverRoleIds($module);


        if (empty(array_intersect($userRoleIds, $requiredRoles
        ))) {
            return false;
        }

        return true;
    }

    public function canApprove()
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        $module = $this->getApprovalModule();
        if (!$module) {
            return false;
        }
        if (isset($this->am_change_made) && $this->am_change_made == 0) {
            return false;
        }
        $userRoleIds = $this->getUserRoleIdsForApproval($user);
        $requiredRoles = $this->getApproverRoleIds($module);


        if (empty(array_intersect($userRoleIds, $requiredRoles
        ))) {
            return false;
        }

        $statusCol = $module->approval_column ?? 'am_approval_status';
        if (isset($this->$statusCol) && in_array(strtolower($this->$statusCol), ['approved', 'rejected', 'reverted'])) {
            return false;
        }
        
        if (in_array(strtolower($this->getApprovalStatus()), ['approved', 'rejected', 'reverted'])) {
            return false;
        }

        $currentCycle = $this->getCurrentApprovalCycle();

        $userAlreadyApproved = $this->approvalLogs()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->where('user_id', $user->id)
            ->where('action', 'approved')
            ->where('status', 'active')
            ->exists();

        if ($userAlreadyApproved) {
            return false;
        }

        if ($module->requires_sequential_approval) {
            $approvalRows = $this->approvalRows()
                ->where('module_id', $module->id)
                ->where('approval_cycle', $currentCycle)
                ->orderBy('id')
                ->get();

            foreach ($approvalRows as $row) {
                if ($row->current_count < $row->required_count) {
                    return in_array($row->role_id, $userRoleIds);
                }
            }
        }

        $userApprovalRows = $this->approvalRows()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->whereIn('role_id', $userRoleIds)
            ->where('status', 'pending')
            ->get();

        foreach ($userApprovalRows as $row) {
            if ($row->current_count < $row->required_count) {
                return true;
            }
        }

        return false;
    }

    public function partial_approve($comments = null)
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        if (!$this->canApprove()) {
            return false;
        }

        $module = $this->getApprovalModule();
        $statusCol = $module->approval_column ?? 'am_approval_status';
        if (isset($this->$statusCol) && in_array(strtolower($this->$statusCol), ['approved', 'rejected', 'reverted'])) {
            return false;
        }
        $currentCycle = $this->getCurrentApprovalCycle();
        $approvalRow = $this->getMatchingApprovalRow($user, $module, $currentCycle);
        $userRoleIds = $this->getUserRoleIdsForApproval($user);
        $userRoleId = $approvalRow ? $approvalRow->role_id : ($userRoleIds[0] ?? ($user->roles->first()->id ?? 1));

        if ($approvalRow && $approvalRow->current_count < $approvalRow->required_count) {
            $approvalRow->increment('current_count');

            if ($approvalRow->current_count >= $approvalRow->required_count) {
                $approvalRow->update(['status' => 'partial_approved']);
            }
        }

        ApprovalLog::create([
            'module_id' => $module->id,
            'record_id' => $this->id,
            'user_id' => $user->id,
            'role_id' => $userRoleId,
            'action' => 'partial_approved',
            'status' => 'active',
            'approval_cycle' => $currentCycle,
            'comments' => $comments,
        ]);

        if ($this->getApprovalStatus() === 'partial_approved') {
            $this->onPartialApprovalComplete();
        }

        return true;
    }

    public function approve($comments = null)
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        if (!$this->canApprove()) {
            return false;
        }

        $module = $this->getApprovalModule();
        $statusCol = $module->approval_column ?? 'am_approval_status';
        if (isset($this->$statusCol) && in_array(strtolower($this->$statusCol), ['approved', 'rejected', 'reverted'])) {
            return false;
        }
        $currentCycle = $this->getCurrentApprovalCycle();
        $approvalRow = $this->getMatchingApprovalRow($user, $module, $currentCycle);
        $userRoleIds = $this->getUserRoleIdsForApproval($user);
        $userRoleId = $approvalRow ? $approvalRow->role_id : ($userRoleIds[0] ?? ($user->roles->first()->id ?? 1));

        if ($approvalRow && $approvalRow->current_count < $approvalRow->required_count) {
            $approvalRow->increment('current_count');

            if ($approvalRow->current_count >= $approvalRow->required_count) {
                $approvalRow->update(['status' => 'approved']);
            }
        }

        ApprovalLog::create([
            'module_id' => $module->id,
            'record_id' => $this->id,
            'user_id' => $user->id,
            'role_id' => $userRoleId,
            'action' => 'approved',
            'status' => 'active',
            'approval_cycle' => $currentCycle,
            'comments' => $comments,
        ]);

        if ($this->getApprovalStatus() === 'approved') {
            $this->onApprovalComplete();
        } else {
            if ($module && $module->requires_sequential_approval) {
                $nextStage = $this->getCurrentPendingStage();
                if ($nextStage && $nextStage > 1 && !empty($module->approval_column)) {
                    $this->update([$module->approval_column => "pending stage {$nextStage}"]);
                    $this->setAttribute($module->approval_column, "pending stage {$nextStage}");
                }
            }
        }

        return true;
    }

    public function reject($comments = null)
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        $module = $this->getApprovalModule();
        if (!$module) {
            return false;
        }

        $statusCol = $module->approval_column ?? 'am_approval_status';
        if (isset($this->$statusCol) && in_array(strtolower($this->$statusCol), ['approved', 'rejected', 'reverted'])) {
            return false;
        }

        $currentCycle = $this->getCurrentApprovalCycle();
        $approvalRow = $this->getMatchingApprovalRow($user, $module, $currentCycle);
        $userRoleIds = $this->getUserRoleIdsForApproval($user);
        $userRoleId = $approvalRow ? $approvalRow->role_id : ($userRoleIds[0] ?? ($user->roles->first()->id ?? 1));

        $this->approvalLogs()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->where('status', 'active')
            ->update(['status' => 'inactive']);

        $this->approvalRows()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->update(['status' => 'rejected']);

        ApprovalLog::create([
            'module_id' => $module->id,
            'record_id' => $this->id,
            'user_id' => $user->id,
            'role_id' => $userRoleId,
            'action' => 'rejected',
            'status' => 'active',
            'approval_cycle' => $currentCycle,
            'comments' => $comments,
        ]);

        $this->createNewApprovalCycle();

        $this->onApprovalRejected();

        return true;
    }

    public function revert($comments = null)
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        $module = $this->getApprovalModule();
        if (!$module) {
            return false;
        }

        $statusCol = $module->approval_column ?? 'am_approval_status';
        if (isset($this->$statusCol) && in_array(strtolower($this->$statusCol), ['approved', 'rejected', 'reverted'])) {
            return false;
        }

        $currentCycle = $this->getCurrentApprovalCycle();
        $approvalRow = $this->getMatchingApprovalRow($user, $module, $currentCycle);
        $userRoleIds = $this->getUserRoleIdsForApproval($user);
        $userRoleId = $approvalRow ? $approvalRow->role_id : ($userRoleIds[0] ?? ($user->roles->first()->id ?? 1));

        $this->approvalLogs()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->where('status', 'active')
            ->update(['status' => 'inactive']);

        $this->approvalRows()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->update(['status' => 'reverted']);

        // Create rejection log
        ApprovalLog::create([
            'module_id' => $module->id,
            'record_id' => $this->id,
            'user_id' => $user->id,
            'role_id' => $userRoleId,
            'action' => 'reverted',
            'status' => 'active',
            'approval_cycle' => $currentCycle,
            'comments' => $comments,
        ]);

        $this->createNewApprovalCycle();

        $this->onApprovalReverted();

        return true;
    }


    public function createNewApprovalCycle()
    {
        $module = $this->getApprovalModule();
        if (!$module) {
            return;
        }

        $newCycle = $this->getCurrentApprovalCycle() + 1;

        foreach ($module->roles as $moduleRole) {
            ApprovalRow::create([
                'module_id' => $module->id,
                'record_id' => $this->id,
                'role_id' => $moduleRole->role_id,
                'required_count' => $moduleRole->approval_count,
                'current_count' => 0,
                'approval_cycle' => $newCycle,
                'status' => 'pending'
            ]);
        }
    }

    protected function onApprovalComplete()
    {
        $module = $this->getApprovalModule();

        if (!empty($module->approval_column)) {
            $this->update([$module->approval_column => 'approved']);
        }

        if (array_key_exists('am_change_made', $this->attributes) || \Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'am_change_made')) {
            $this->update(['am_change_made' => 1]);
        }
    }

    protected function onPartialApprovalComplete()
    {
        $module = $this->getApprovalModule();

        if (!empty($module->approval_column)) {
            $this->update([$module->approval_column => 'partial approved']);
        }

        if (array_key_exists('am_change_made', $this->attributes) || \Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'am_change_made')) {
            $this->update(['am_change_made' => 1]);
        }
    }

    protected function onApprovalRejected()
    {
        $module = $this->getApprovalModule();

        if (!empty($module->approval_column)) {
            $this->update([$module->approval_column => 'rejected']);
        }

        if (array_key_exists('am_change_made', $this->attributes) || \Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'am_change_made')) {
            $this->update(['am_change_made' => 0]);
        }
    }

    protected function onApprovalReverted()
    {
        $module = $this->getApprovalModule();

        if (!empty($module->approval_column)) {
            $this->update([$module->approval_column => 'reverted']);
        }

        if (array_key_exists('am_change_made', $this->attributes) || \Illuminate\Support\Facades\Schema::hasColumn($this->getTable(), 'am_change_made')) {
            $this->update(['am_change_made' => 0]);
        }
    }

    /**
     * Get the 1-based index of the currently pending approval stage.
     */
    public function getCurrentPendingStage(): ?int
    {
        $module = $this->getApprovalModule();
        if (!$module) {
            return null;
        }

        $statusCol = $module->approval_column ?? 'am_approval_status';
        $status = strtolower($this->$statusCol ?? '');
        if (in_array($status, ['approved', 'rejected', 'reverted'])) {
            return null;
        }

        $currentCycle = $this->getCurrentApprovalCycle();
        $rows = $this->approvalRows()
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->orderBy('id')
            ->get();

        if ($rows->isEmpty()) {
            return null;
        }

        foreach ($rows as $index => $row) {
            if ($row->status !== 'approved' && $row->current_count < $row->required_count) {
                return $index + 1;
            }
        }

        return null;
    }

    /**
     * Get comma-separated names of eligible active approvers for a given role.
     */
    public function getEligibleApproverNamesForRole($role): string
    {
        if (!$role) {
            return '';
        }

        $directUserIds = \Illuminate\Support\Facades\DB::table('model_has_roles')
            ->where('role_id', $role->id)
            ->where('model_type', \App\Models\User::class)
            ->pluck('model_id')
            ->toArray();

        $companyUserIds = \Illuminate\Support\Facades\DB::table('company_user_role')
            ->where('role_id', $role->id)
            ->pluck('user_id')
            ->toArray();

        $roleUserIds = array_values(array_unique(array_filter(array_merge($directUserIds, $companyUserIds))));

        if (empty($roleUserIds)) {
            return '';
        }

        $eligibleUsers = \App\Models\User::whereIn('id', $roleUserIds)
            ->where('status', 'active')
            ->where('user_type', '!=', 'super-admin')
            ->pluck('name')
            ->toArray();

        if (empty($eligibleUsers)) {
            $eligibleUsers = \App\Models\User::whereIn('id', $roleUserIds)
                ->where('status', 'active')
                ->pluck('name')
                ->toArray();
        }

        return implode(', ', $eligibleUsers);
    }
}

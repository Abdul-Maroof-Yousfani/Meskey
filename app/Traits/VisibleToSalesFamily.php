<?php

namespace App\Traits;

use App\Models\ApprovalsModule\ApprovalModuleRole;
use App\Models\Sales\SalesOrder;
use App\Models\User;
use App\Services\PermissionService;

/**
 * Who sees a sales document: it must be of the user's assigned factories, and created by
 * the user, their parent, siblings or children. Approvers of the document see every one of
 * their factories, admins and In-House Sellers see all. Needs HasApproval on the model.
 */
trait VisibleToSalesFamily
{
    /** Column with the id of the user who created the document. */
    abstract protected function creatorColumn(): string;

    /** Column with the factory ids, comma separated. */
    abstract protected function factoryColumn(): string;

    public function scopeVisibleToUser($query, $user = null)
    {
        $user = $user ?: auth()->user();
        if (!$user) {
            return $query->whereRaw('1 = 0');
        }

        if ($user->user_type === 'super-admin' || $user->hasAnyRole(['Admin', 'admin']) || PermissionService::isInHouseSeller($user)) {
            return $query;
        }

        $factoryIds = SalesOrder::getUserFactoryLocationIds($user);
        if (empty($factoryIds)) {
            return $query->whereRaw('1 = 0');
        }

        // One assigned factory is enough
        $factoryColumn = $this->qualifyColumn($this->factoryColumn());
        $query->where(function ($q) use ($factoryIds, $factoryColumn) {
            foreach ($factoryIds as $factoryId) {
                $q->orWhereRaw("FIND_IN_SET(?, {$factoryColumn})", [$factoryId]);
            }
        });

        if ($this->isApproverOfModule($user)) {
            return $query;
        }

        $familyUserIds = User::where('parent_user_id', $user->id)
            ->when($user->parent_user_id, fn($q, $parentId) => $q->orWhere('parent_user_id', $parentId))
            ->pluck('id')
            ->push($user->id, $user->parent_user_id)
            ->filter()
            ->unique();

        $module = $this->getApprovalModule();
        $roleIds = $this->getUserRoleIdsForApproval($user);

        return $query->where(function ($q) use ($familyUserIds, $user, $module, $roleIds) {
            $q->whereIn($this->qualifyColumn($this->creatorColumn()), $familyUserIds);

            // Records still waiting on the user's role (e.g. assigned before the role was removed from the module)
            if ($module && !empty($roleIds)) {
                $q->orWhereHas('approvalRows', function ($r) use ($module, $roleIds) {
                    $r->where('module_id', $module->id)
                        ->whereIn('role_id', $roleIds)
                        ->where('status', 'pending');
                });
            }

            $this->orVisibleThrough($q, $user);
        });
    }

    /** Other ways a document of the user's factories is visible, added with orWhere. */
    protected function orVisibleThrough($query, $user): void
    {
    }

    public function isVisibleToUser($user = null): bool
    {
        return static::visibleToUser($user)->whereKey($this->getKey())->exists();
    }

    private function isApproverOfModule($user): bool
    {
        $roleIds = $this->getUserRoleIdsForApproval($user);
        $module = $this->getApprovalModule();

        return $module && !empty($roleIds) && ApprovalModuleRole::where('module_id', $module->id)
            ->whereIn('role_id', $roleIds)
            ->exists();
    }
}

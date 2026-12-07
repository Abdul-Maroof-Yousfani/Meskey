<?php

namespace App\Traits;

/**
 * View / manage permission pair of a page (e.g. view_fumigation_work_order / manage_fumigation_work_order).
 * The using controller defines VIEW_PERMISSION and MANAGE_PERMISSION.
 * View = list + view popup; manage = view + the actions (create / edit / decide).
 */
trait ChecksViewManagePermission
{
    protected function canManage(): bool
    {
        return $this->hasPagePermission(static::MANAGE_PERMISSION);
    }

    /** The page needs either the view or the manage permission. */
    protected function authorizeView(): void
    {
        abort_unless(
            $this->canManage() || $this->hasPagePermission(static::VIEW_PERMISSION),
            403,
            'You do not have permission to view this page.'
        );
    }

    protected function authorizeManage(): void
    {
        abort_unless($this->canManage(), 403, 'You do not have permission to perform this action.');
    }

    /** Company role permission (super-admin always), or a Spatie permission. */
    protected function hasPagePermission(string $permission): bool
    {
        try {
            if (canAccess($permission)) {
                return true;
            }
        } catch (\Throwable $e) {
            // canAccess aborts when the user has no company role
        }

        return (bool) auth()->user()?->can($permission);
    }
}

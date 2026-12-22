<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

/**
 * Notifications for records approved through the Approvals Module (HasApproval).
 *
 * $doc describes the record in the message:
 *   label   e.g. 'Receipt Voucher'
 *   no      document number
 *   details extra HTML after the number, e.g. ' for: <strong>Customer</strong>'
 *   url     link opened from the notification
 *   filter  optional fn (User $user): bool, e.g. only users who can see the record
 */
class ApprovalNotificationService
{
    /** Created, or edited after a revert: every approver of the module. */
    public static function notifyAllApprovers(Model $record, array $doc, bool $resubmitted = false): void
    {
        try {
            $module = $record->getApprovalModule();
            if (!$module || !$module->is_active) {
                return;
            }

            $recipients = self::approverUsers($record, $record->getApproverRoleIds($module), $doc);
            if ($recipients->isEmpty()) {
                return;
            }

            $action = $resubmitted ? "edited and resubmitted {$doc['label']}:" : "created a {$doc['label']}:";
            $message = self::link($doc, '<strong>' . e(self::actorName()) . '</strong> ' . $action
                . ' <strong>' . e($doc['no']) . '</strong>' . ($doc['details'] ?? '') . ' (Pending Approval)');

            $title = $resubmitted ? "{$doc['label']} Resubmitted" : "{$doc['label']} Approval";
            NotificationService::send($recipients, $message, $title, $doc['url'], self::actorId());
        } catch (\Throwable $e) {
            Log::error("{$doc['label']} Notification Error: " . $e->getMessage());
        }
    }

    /**
     * After an approval: the next pending approver is told it is his turn;
     * once fully approved, $creator (pass null to tell nobody, e.g. auto created records).
     */
    public static function notifyApprovalStep(Model $record, array $doc, ?User $creator = null): void
    {
        try {
            $record->refresh();
            $module = $record->getApprovalModule();
            if (!$module) {
                return;
            }

            // Fully approved: tell the creator
            if ($record->getApprovalStatus() === 'approved') {
                if (!$creator || (int) $creator->id === (int) self::actorId()) {
                    return;
                }

                $message = self::link($doc, $doc['label'] . ': <strong>' . e($doc['no']) . '</strong>' . ($doc['details'] ?? '')
                    . ' has been <strong>fully approved</strong> by <strong>' . e(self::actorName()) . '</strong>.');

                NotificationService::send(collect([$creator]), $message, "{$doc['label']} Approved", $doc['url'], self::actorId());
                return;
            }

            // Next approval still pending (lowest in order)
            $nextRow = $record->approvalRows()
                ->where('module_id', $module->id)
                ->where('approval_cycle', $record->getCurrentApprovalCycle())
                ->whereColumn('current_count', '<', 'required_count')
                ->whereNotIn('status', ['approved', 'rejected', 'reverted'])
                ->orderBy('id')
                ->first();
            if (!$nextRow) {
                return;
            }

            $recipients = self::approverUsers($record, [(int) $nextRow->role_id], $doc);
            if ($recipients->isEmpty()) {
                return;
            }

            $message = self::link($doc, '<strong>' . e(self::actorName()) . '</strong> approved ' . $doc['label']
                . ': <strong>' . e($doc['no']) . '</strong>' . ($doc['details'] ?? '') . ' (Pending your approval)');

            NotificationService::send($recipients, $message, "{$doc['label']} Approval", $doc['url'], self::actorId());
        } catch (\Throwable $e) {
            Log::error("{$doc['label']} Approval Step Notification Error: " . $e->getMessage());
        }
    }

    /** Sent back by an approver and not edited yet. */
    public static function isReverted(Model $record): bool
    {
        return strtolower($record->am_approval_status ?? '') === 'reverted'
            || (isset($record->am_change_made) && (int) $record->am_change_made === 0);
    }

    /** User who created the record, from its first "created" audit log. */
    public static function creatorFromAuditLog(Model $record): ?User
    {
        $userId = \Illuminate\Support\Facades\DB::table('audit_logs')
            ->where('model_type', get_class($record))
            ->where('model_id', $record->getKey())
            ->where('action', 'like', '%created%')
            ->orderBy('id')
            ->value('user_id');

        return $userId ? User::find($userId) : null;
    }

    /** Active users of the roles; never the actor himself. */
    private static function approverUsers(Model $record, array $roleIds, array $doc): Collection
    {
        $actorId = (int) self::actorId();
        $filter = $doc['filter'] ?? null;

        return collect($roleIds)
            ->flatMap(fn ($roleId) => FinanceNotificationService::getUsersForRole((int) $roleId))
            ->unique('id')
            ->reject(fn ($u) => (int) $u->id === $actorId)
            ->filter(fn ($u) => !$filter || $filter($u))
            ->values();
    }

    private static function link(array $doc, string $text): string
    {
        return '<a href="' . $doc['url'] . '" style="color: inherit; text-decoration: none;">' . $text . '</a>';
    }

    private static function actorId(): ?int
    {
        return auth()->user()?->id ? (int) auth()->user()->id : null;
    }

    private static function actorName(): string
    {
        return auth()->user()?->name ?? 'System';
    }
}

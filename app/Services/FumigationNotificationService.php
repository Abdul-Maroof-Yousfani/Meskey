<?php

namespace App\Services;

use App\Models\Fumigation\FumigationRequest;
use App\Models\Fumigation\FumigationWorkOrder;
use App\Models\User;
use Illuminate\Support\Facades\Log;

class FumigationNotificationService
{
    /**
     * Exposure result saved as Un-Success: tell the approvers of the work order's location
     * (users with the exposure approval permission assigned to that company location, e.g. Port Qasim).
     * A super-admin gets it the same way: only with the permission and the location.
     */
    public static function sendExposureUnsuccessNotification(FumigationWorkOrder $workOrder): void
    {
        try {
            $actor = auth()->user();

            // Nobody is told about his own action
            $recipients = $workOrder->approversForLocation()
                ->filter(fn (User $user) => (int) $user->id !== (int) $actor?->id)
                ->values();

            if ($recipients->isEmpty()) {
                Log::info("FumigationNotificationService: no approvers found for the location of work order #{$workOrder->id}");
                return;
            }

            $workOrder->loadMissing(array_merge(['fumigationRequest'], FumigationRequest::detailRelations('fumigationRequest.')));
            $fumigationRequest = $workOrder->fumigationRequest;

            $commodity = $fumigationRequest?->commodity?->name;
            $location = $fumigationRequest?->location?->name;
            $details = ($commodity ? ' • Commodity: <strong>' . e($commodity) . '</strong>' : '')
                . ($location ? ' • Location: <strong>' . e($location) . '</strong>' : '');

            $targetUrl = self::exposureAlertUrl($workOrder);
            $message = '<a href="' . $targetUrl . '" style="color: inherit; text-decoration: none;"><strong>'
                . e($actor?->name ?? 'System') . '</strong> marked the exposure result <strong>Un-Success</strong> for Fumigation Work Order: <strong>'
                . e($workOrder->work_order_no) . '</strong>' . $details . ' (Pending your approval)</a>';

            NotificationService::send($recipients, $message, 'Fumigation Exposure Approval', $targetUrl, $actor?->id);
        } catch (\Throwable $e) {
            Log::error('Fumigation Exposure Un-Success Notification Error: ' . $e->getMessage());
        }
    }

    /** Exposure Alert list, searched to the work order. */
    private static function exposureAlertUrl(FumigationWorkOrder $workOrder): string
    {
        return route('fumigation.exposure-alert.index', ['search' => $workOrder->work_order_no]);
    }
}

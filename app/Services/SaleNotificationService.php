<?php

namespace App\Services;

use App\Models\Sales\DeliveryChallan;
use App\Models\Sales\DeliveryOrder;
use App\Models\Sales\PaymentIntimation;
use App\Models\Sales\SalesOrder;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;

class SaleNotificationService
{
    /**
     * Dispatch notification for newly created Sale Order to authorized family members at the same location.
     */
    public static function sendSaleOrderCreatedNotification(SalesOrder $salesOrder): void
    {
        $stage1 = self::notifyStage1Approvers($salesOrder, 'created Sale Order:');

        // Head Office: for info, their approval comes after Stage 1
        self::notifyHeadOffice($salesOrder, 'created Sale Order:', ' (Head Office approval after Stage 1)', 'Sale Order Created', null, $stage1->pluck('id')->all());
    }

    /**
     * A reverted Sale Order was edited and is back at Stage 1.
     */
    public static function sendSaleOrderResubmittedNotification(SalesOrder $salesOrder): void
    {
        $stage1 = self::notifyStage1Approvers($salesOrder, 'edited and resubmitted Sale Order:', auth()->user());

        // Head Office: for info, their approval comes after Stage 1
        self::notifyHeadOffice($salesOrder, 'edited and resubmitted Sale Order:', ' (Head Office approval after Stage 1)', 'Sale Order Resubmitted', auth()->user(), $stage1->pluck('id')->all());
    }

    /**
     * A delivery date change on an approved Sale Order sent it back to Stage 1.
     */
    public static function sendSaleOrderDateAmendmentNotification(SalesOrder $salesOrder, ?string $newDate = null): void
    {
        $change = $newDate ? 'changed delivery date to ' . e($newDate) . ' on Sale Order:' : 'changed delivery date on Sale Order:';

        self::notifyStage1Approvers($salesOrder, $change, auth()->user());
    }

    /**
     * Tell whoever created the Sale Order what happened to it: approved, reverted or rejected.
     */
    public static function sendSaleOrderDecisionNotification(SalesOrder $salesOrder, string $decision, ?string $comments = null, bool $isDateAmendment = false): void
    {
        try {
            $creator = $salesOrder->created_by ? User::find($salesOrder->created_by) : null;
            $actor = auth()->user();
            if (!$creator || $creator->status !== 'active' || (int) $creator->id === (int) $actor?->id) {
                return;
            }

            $what = $isDateAmendment ? 'the delivery date change on Sale Order:' : 'Sale Order:';
            $after = match (true) {
                $decision === 'approved' && !$isDateAmendment => ' (Final Approved)',
                $decision === 'reverted' && !$isDateAmendment => ' (Please edit and resubmit)',
                $isDateAmendment && $decision !== 'approved' => ' (Original delivery date retained)',
                default => '',
            };
            $reason = $comments ? ' Remarks: ' . e(\Illuminate\Support\Str::limit($comments, 200)) : '';

            $message = self::soMessage($salesOrder, $actor?->name ?? 'User', "{$decision} {$what}", $after . $reason);

            NotificationService::send(collect([$creator]), $message, 'Sale Order ' . ucfirst($decision), self::soUrl($salesOrder), $actor?->id);
        } catch (\Throwable $e) {
            Log::error('Sale Order Decision Notification Error: ' . $e->getMessage());
        }
    }

    /**
     * Parent, and siblings / children who can approve at the Sale Order's factory.
     * The parent gets it for every factory, since all the child's Sale Orders are on his list.
     */
    private static function notifyStage1Approvers(SalesOrder $salesOrder, string $action, ?User $actor = null): Collection
    {
        try {
            $creatorId = $salesOrder->created_by ?: auth()->user()?->id;
            $creator = $creatorId ? User::find($creatorId) : auth()->user();
            if (!$creator) {
                return collect();
            }
            $actor = $actor ?: $creator;

            // 1. Collect potential recipient family members (Parent, Siblings, Children)
            $candidateUserIds = collect();

            // (a) Parent of creator
            if (!empty($creator->parent_user_id)) {
                $candidateUserIds->push($creator->parent_user_id);

                // (b) Siblings of creator (other children under the same parent)
                $siblingIds = User::where('parent_user_id', $creator->parent_user_id)
                    ->where('id', '!=', $creator->id)
                    ->pluck('id');
                $candidateUserIds = $candidateUserIds->merge($siblingIds);
            } else {
                // A creator with no parent approves his own Sale Order, so he needs to hear when someone else sends it back
                $candidateUserIds->push($creator->id);
            }

            // (c) If Sale Order has a specific Sell By / Parent user different from creator
            if (!empty($salesOrder->parent_user_id) && $salesOrder->parent_user_id != $creator->id) {
                $candidateUserIds->push($salesOrder->parent_user_id);
            }

            // (d) Children of creator
            $childIds = User::where('parent_user_id', $creator->id)->pluck('id');
            $candidateUserIds = $candidateUserIds->merge($childIds);

            // Clean candidate IDs (unique, not empty, nobody is told about his own action)
            $candidateUserIds = $candidateUserIds
                ->filter(fn($id) => !empty($id) && (int)$id !== (int)$actor->id)
                ->unique()
                ->values()
                ->all();

            if (empty($candidateUserIds)) {
                return collect();
            }

            // 2. Resolve Sale Order's assigned factory / arrival locations
            $salesOrder->loadMissing(['factories', 'customer', 'locations']);
            $soFactoryIds = array_values(array_unique(array_filter(array_merge(
                [$salesOrder->arrival_location_id],
                $salesOrder->factories ? $salesOrder->factories->pluck('arrival_location_id')->toArray() : []
            ))));

            // 3. Fetch candidate users and filter strictly by:
            //    - Permission: sale-order-approval (or super-admin)
            //    - Location: must be assigned to the Sale Order's factory/location, except the parent
            $candidateUsers = User::whereIn('id', $candidateUserIds)
                ->where('status', 'active')
                ->get();

            $recipients = $candidateUsers->filter(function ($user) use ($creator, $salesOrder, $soFactoryIds) {
                // Rule 1: Approval authority check (Matching View Page logic)
                // - Parent user is naturally authorized to approve by hierarchy
                // - Siblings / Children require 'sale-order-approval' permission (or super-admin)
                $isParent = (!empty($creator->parent_user_id) && (int)$user->id === (int)$creator->parent_user_id)
                    || (!empty($salesOrder->parent_user_id) && (int)$user->id === (int)$salesOrder->parent_user_id)
                    || (empty($creator->parent_user_id) && (int)$user->id === (int)$creator->id);

                if ($isParent) {
                    return true;
                }

                if ($user->user_type !== 'super-admin' && !$user->can('sale-order-approval')) {
                    return false;
                }

                // Rule 2: Must be assigned to the Sale Order's factory location
                if (!empty($soFactoryIds)) {
                    $userFactoryIds = SalesOrder::getUserFactoryLocationIds($user);
                    return !empty(array_intersect($soFactoryIds, $userFactoryIds));
                }

                return true;
            });

            if ($recipients->isEmpty()) {
                return collect();
            }

            // 4. Build notification payload
            $message = self::soMessage($salesOrder, $actor->name ?? 'System', $action, ' (Pending Approval)');

            NotificationService::send($recipients, $message, 'Sale Order Approval Required', self::soUrl($salesOrder), $actor->id);

            return $recipients->values();
        } catch (\Throwable $e) {
            Log::error('Sale Order Notification Error: ' . $e->getMessage());

            return collect();
        }
    }

    /**
     * Users with headoffice-saleorder-approval at the Sale Order's factory, except the actor and $excludeIds.
     */
    private static function notifyHeadOffice(SalesOrder $salesOrder, string $action, string $after, string $title, ?User $actor = null, array $excludeIds = []): void
    {
        try {
            $actor = $actor ?: ($salesOrder->created_by ? User::find($salesOrder->created_by) : auth()->user());
            $excludeIds[] = $actor?->id;
            $excludeIds = array_map('intval', array_filter($excludeIds));

            $salesOrder->loadMissing(['factories', 'customer']);
            $soFactoryIds = array_values(array_unique(array_filter(array_merge(
                [$salesOrder->arrival_location_id],
                $salesOrder->factories ? $salesOrder->factories->pluck('arrival_location_id')->toArray() : []
            ))));

            $recipients = User::permission('headoffice-saleorder-approval')
                ->where('status', 'active')
                ->get()
                ->filter(function ($user) use ($excludeIds, $soFactoryIds) {
                    if (in_array((int) $user->id, $excludeIds, true)) {
                        return false;
                    }
                    if (!empty($soFactoryIds)) {
                        return !empty(array_intersect($soFactoryIds, SalesOrder::getUserFactoryLocationIds($user)));
                    }

                    return true;
                });

            if ($recipients->isEmpty()) {
                return;
            }

            $message = self::soMessage($salesOrder, $actor?->name ?? 'System', $action, $after);

            NotificationService::send($recipients, $message, $title, self::soUrl($salesOrder), $actor?->id);
        } catch (\Throwable $e) {
            Log::error('Sale Order Head Office Notification Error: ' . $e->getMessage());
        }
    }

    /**
     * Delivery Order created, or edited after a revert: every approver who can see it.
     */
    public static function sendDeliveryOrderNotification(DeliveryOrder $deliveryOrder, bool $resubmitted = false): void
    {
        ApprovalNotificationService::notifyAllApprovers($deliveryOrder, self::deliveryOrderDoc($deliveryOrder), $resubmitted);
    }

    /**
     * After an approval on a Delivery Order: the next approver, or the creator once fully approved.
     */
    public static function sendDeliveryOrderApprovalStepNotification(DeliveryOrder $deliveryOrder): void
    {
        try {
            // Auto DOs (from a Payment on Kaanta SO): nobody to tell
            $creator = !$deliveryOrder->is_auto_created_from_so && $deliveryOrder->created_by
                ? User::find($deliveryOrder->created_by)
                : null;

            ApprovalNotificationService::notifyApprovalStep($deliveryOrder, self::deliveryOrderDoc($deliveryOrder), $creator);
        } catch (\Throwable $e) {
            Log::error('Delivery Order Approval Step Notification Error: ' . $e->getMessage());
        }
    }

    private static function deliveryOrderDoc(DeliveryOrder $deliveryOrder): array
    {
        $customerName = $deliveryOrder->customer?->name;
        $soNo = $deliveryOrder->salesOrder?->reference_no;

        return [
            'label' => 'Delivery Order',
            'no' => $deliveryOrder->reference_no ?? ('DO#' . $deliveryOrder->id),
            'details' => ($customerName ? ' for: <strong>' . e($customerName) . '</strong>' : '')
                . ($soNo ? ' (SO: <strong>' . e($soNo) . '</strong>)' : ''),
            'url' => route('sales.delivery-order.index'),
            // Only approvers who can see it (DO's factory / family rules)
            'filter' => fn (User $user) => $deliveryOrder->isVisibleToUser($user),
        ];
    }

    /**
     * Delivery Challan created, or edited after a revert: every approver who can see it.
     */
    public static function sendDeliveryChallanNotification(DeliveryChallan $deliveryChallan, bool $resubmitted = false): void
    {
        ApprovalNotificationService::notifyAllApprovers($deliveryChallan, self::deliveryChallanDoc($deliveryChallan), $resubmitted);
    }

    /**
     * After an approval on a Delivery Challan: the next approver, or the creator once fully approved.
     */
    public static function sendDeliveryChallanApprovalStepNotification(DeliveryChallan $deliveryChallan): void
    {
        try {
            // Edit overwrites created_by_id, so the audit log tells who really created it
            $creator = ApprovalNotificationService::creatorFromAuditLog($deliveryChallan)
                ?? ($deliveryChallan->created_by_id ? User::find($deliveryChallan->created_by_id) : null);

            ApprovalNotificationService::notifyApprovalStep($deliveryChallan, self::deliveryChallanDoc($deliveryChallan), $creator);
        } catch (\Throwable $e) {
            Log::error('Delivery Challan Approval Step Notification Error: ' . $e->getMessage());
        }
    }

    private static function deliveryChallanDoc(DeliveryChallan $deliveryChallan): array
    {
        $customerName = $deliveryChallan->customer?->name;
        $doNos = $deliveryChallan->delivery_order()->pluck('reference_no')->filter()->implode(', ');

        return [
            'label' => 'Delivery Challan',
            'no' => $deliveryChallan->dc_no ?? ('DC#' . $deliveryChallan->id),
            'details' => ($customerName ? ' for: <strong>' . e($customerName) . '</strong>' : '')
                . ($doNos ? ' (DO: <strong>' . e($doNos) . '</strong>)' : ''),
            'url' => route('sales.delivery-challan.index'),
            // Only approvers who can see it (DC's factory / family rules)
            'filter' => fn (User $user) => $deliveryChallan->isVisibleToUser($user),
        ];
    }

    private static function soUrl(SalesOrder $salesOrder): string
    {
        return route('sales.sale-order.index', ['view_id' => $salesOrder->id]);
    }

    private static function soMessage(SalesOrder $salesOrder, string $userName, string $action, string $after): string
    {
        $soNo = $salesOrder->reference_no ?? ('SO#' . $salesOrder->id);
        $customerName = $salesOrder->customer?->name;
        $customerText = $customerName ? " for: <strong>{$customerName}</strong>" : "";

        return '<a href="' . self::soUrl($salesOrder) . '" style="color: inherit; text-decoration: none;"><strong>' . $userName . '</strong> ' . $action . ' <strong>' . $soNo . '</strong>' . $customerText . $after . '</a>';
    }

    /**
     * Dispatch notification when Sale Order is Stage 1 approved and moves to Head Office Pending.
     */
    public static function sendSaleOrderHeadOfficeNotification(SalesOrder $salesOrder): void
    {
        self::notifyHeadOffice($salesOrder, 'approved Stage 1 for Sale Order:', ' (Your Head Office Approval Required)', 'Sale Order Head Office Approval', auth()->user());
    }

    /**
     * Dispatch notification for Payment Intimation.
     */
    public static function sendPaymentIntimationNotification(PaymentIntimation $paymentIntimation): void
    {
        try {
            // Only users with the notify permission (super-admin is not added separately); nobody is told about his own action
            $actorId = (int) auth()->user()?->id;
            $recipients = User::permission(PaymentIntimation::permissionFor('notify', $paymentIntimation->type))->get()
                ->reject(fn($u) => (int) $u->id === $actorId)
                ->values();

            if ($recipients->isEmpty()) {
                return;
            }

            $userName = auth()->user()?->name ?? 'System';
            $paymentIntimation->loadMissing(['sale_order', 'customer']);
            [$refLabel, $refNo, $targetUrl] = self::paymentIntimationReference($paymentIntimation);
            $customerName = $paymentIntimation->customer->name ?? 'N/A';

            $message = '<a href="' . $targetUrl . '" style="color: inherit; text-decoration: none;"><strong>' . $userName . '</strong> created a Payment Intimation for: <strong>' . $customerName . '</strong> • ' . $refLabel . ': <strong>' . e($refNo) . '</strong></a>';

            NotificationService::send($recipients, $message, 'Payment Intimation', $targetUrl, auth()->user()?->id);
        } catch (\Throwable $e) {
            Log::error('Payment Intimation Notification Error: ' . $e->getMessage());
        }
    }

    /**
     * Tell whoever created the Payment Intimation that its status was changed.
     */
    public static function sendPaymentIntimationStatusNotification(PaymentIntimation $paymentIntimation): void
    {
        try {
            $creator = $paymentIntimation->created_by ? User::find($paymentIntimation->created_by) : null;
            $actor = auth()->user();
            if (!$creator || $creator->status !== 'active' || (int) $creator->id === (int) $actor?->id) {
                return;
            }

            // The sale order / customer may have changed in the same update
            $paymentIntimation->load(['sale_order', 'customer']);
            $userName = e($actor?->name ?? 'User');
            $status = e($paymentIntimation->status_label);
            [$refLabel, $refNo, $targetUrl] = self::paymentIntimationReference($paymentIntimation);
            $refNo = e($refNo);
            $customerName = e($paymentIntimation->customer->name ?? 'N/A');

            $message = '<a href="' . $targetUrl . '" style="color: inherit; text-decoration: none;"><strong>' . $userName . '</strong> marked Payment Intimation as <strong>' . $status . '</strong> for: <strong>' . $customerName . '</strong> • ' . $refLabel . ': <strong>' . $refNo . '</strong></a>';

            NotificationService::send(collect([$creator]), $message, 'Payment Intimation ' . $paymentIntimation->status_label, $targetUrl, $actor?->id);
        } catch (\Throwable $e) {
            Log::error('Payment Intimation Status Notification Error: ' . $e->getMessage());
        }
    }

    /**
     * Notification ke liye: [label, number(s), list url]. Sales: SO No. Export: Form-E No(s).
     */
    private static function paymentIntimationReference(PaymentIntimation $paymentIntimation): array
    {
        if ($paymentIntimation->type === PaymentIntimation::TYPE_EXPORT) {
            $formENos = $paymentIntimation->formEs()->pluck('form_e_no')->filter()->implode(', ');

            return ['Form-E No', $formENos ?: 'N/A', route('export-payment-intimation.index')];
        }

        return ['SO No', $paymentIntimation->sale_order->reference_no ?? 'N/A', route('sales.payment-intimation.index')];
    }
}

// Optional alias for plural naming if referenced
if (!class_exists('App\Services\SaleNotificationServices', false)) {
    class_alias(SaleNotificationService::class, 'App\Services\SaleNotificationServices');
}

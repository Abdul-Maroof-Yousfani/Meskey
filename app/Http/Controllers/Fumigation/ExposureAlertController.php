<?php

namespace App\Http\Controllers\Fumigation;

use App\Http\Controllers\Controller;
use App\Models\Fumigation\FumigationRequest;
use App\Models\Fumigation\FumigationWorkOrder;
use App\Services\FumigationNotificationService;
use App\Traits\ChecksViewManagePermission;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Carbon\Carbon;

class ExposureAlertController extends Controller
{
    use ChecksViewManagePermission;

    // View: list + read only popup; manage: also save the exposure result.
    // Approval is a separate permission (FumigationWorkOrder::EXPOSURE_APPROVAL_PERMISSION); manage alone cannot approve.
    protected const VIEW_PERMISSION = 'view_fumigation_exposure_time_alert';
    protected const MANAGE_PERMISSION = 'manage_fumigation_exposure_time_alert';

    /** Page access: view, manage, or the approval permission (approvers open it from the notification). */
    protected function authorizeView(): void
    {
        abort_unless(
            $this->canManage()
                || $this->hasPagePermission(static::VIEW_PERMISSION)
                || FumigationWorkOrder::userHasApprovalPermission(),
            403,
            'You do not have permission to view this page.'
        );
    }

    public function index()
    {
        $this->authorizeView();

        return view('management.fumigation.exposure_alert.index');
    }

    /** Completed work orders with their exposure end, the nearest end first. */
    public function getList(Request $request)
    {
        $this->authorizeView();

        $query = FumigationWorkOrder::with(array_merge([
            'fumigationCompany:id,name',
            'parentWorkOrder:id,work_order_no',
            'childWorkOrders:id,parent_work_order_id,work_order_no',
            'fumigationRequest',
        ], FumigationRequest::detailRelations('fumigationRequest.')))
            // Only the user's company locations (e.g. a Port Qasim user sees Port Qasim); super-admin sees all
            ->visibleTo()
            ->where('status', 'completed')
            ->whereNotNull('exposure_end_at');

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('work_order_no', 'like', "%{$search}%")
                    ->orWhere('fumigation_type', 'like', "%{$search}%")
                    ->orWhereHas('fumigationRequest', fn ($r) => $r->search($search));
            });
        }

        // Completed = result saved, Pending = no result yet, or a specific result
        match ($request->input('exposure_filter')) {
            'completed' => $query->whereNotNull('exposure_result'),
            'pending' => $query->whereNull('exposure_result'),
            'success', 'un-success' => $query->where('exposure_result', $request->exposure_filter),
            default => null,
        };

        $workOrders = $query->orderBy('exposure_end_at')
            ->paginate(request('per_page', 25))
            ->withQueryString();

        $canManage = $this->canManage();

        return view('management.fumigation.exposure_alert.getList', compact('workOrders', 'canManage'));
    }

    /** Side popup: exposure result (success / un-success); approval via <x-approval-status> below it. */
    public function edit($id)
    {
        $this->authorizeView();

        $workOrder = $this->findForUser($id);
        // Without manage: same popup, read only (approval buttons still follow the approval permission)
        $readOnly = !$this->canManage();

        return view('management.fumigation.exposure_alert.edit', compact('workOrder', 'readOnly'));
    }

    /** Save the exposure result; an un-success save goes (back) to pending approval. */
    public function update(Request $request, $id)
    {
        $this->authorizeManage();

        $workOrder = $this->findForUser($id);

        if ($workOrder->isExposureResultLocked()) {
            return response()->json(['catchError' => "Exposure result of work order {$workOrder->work_order_no} is final and cannot be edited."]);
        }

        $unsuccess = $request->exposure_status === 'un-success';

        $request->validate([
            'exposure_status' => ['required', Rule::in(array_keys(FumigationWorkOrder::EXPOSURE_RESULTS))],
            'inspection_date' => ['required', 'date'],
            'inspection_time' => ['required', 'date_format:H:i'],
            'insect_found' => [Rule::requiredIf($unsuccess), 'nullable', Rule::in(['yes', 'no'])],
            'suggestion' => [Rule::requiredIf($unsuccess), 'nullable', Rule::in(array_keys(FumigationWorkOrder::EXPOSURE_SUGGESTIONS))],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ], [
            'insect_found.required' => 'Select whether insects were found.',
            'suggestion.required' => 'Select a suggestion.',
        ]);

        // Inspection can be done before the exposure ends, but can't be in the future
        $inspectionAt = Carbon::parse($request->inspection_date . ' ' . $request->inspection_time);
        if ($inspectionAt->gt(now())) {
            throw ValidationException::withMessages([
                'inspection_date' => 'Inspection date/time cannot be in the future.',
            ]);
        }

        try {
            DB::transaction(function () use ($request, $workOrder, $unsuccess) {
                $workOrder->update([
                    'exposure_result' => $request->exposure_status,
                    'inspection_date' => $request->inspection_date,
                    'inspection_time' => $request->inspection_time,
                    // Un-Success fields are cleared on Success
                    'insect_found' => $unsuccess ? $request->insect_found === 'yes' : null,
                    'exposure_suggestion' => $unsuccess ? $request->suggestion : null,
                    'exposure_remarks' => $request->remarks,
                    // Approval applies to un-success only; any change resets an earlier approval
                    'exposure_approval_status' => $unsuccess ? 'pending' : null,
                    'am_change_made' => 1,
                    'exposure_approved_by' => null,
                    'exposure_approved_at' => null,
                    'exposure_result_by' => auth()->user()->id,
                    'exposure_result_at' => now(),
                ]);

                if ($unsuccess) {
                    $workOrder->startExposureApproval();
                } else {
                    $workOrder->clearExposureApproval();
                }
            });
        } catch (\Throwable $e) {
            return response()->json(['catchError' => $e->getMessage()]);
        }

        // After the commit: tell the approvers of this location (a failed notification never blocks the save)
        if ($unsuccess) {
            FumigationNotificationService::sendExposureUnsuccessNotification($workOrder);
        }

        return response()->json([
            'success' => "Exposure result of work order {$workOrder->work_order_no} saved successfully.",
        ]);
    }

    /** A work order of one of the user's company locations (any for a super-admin); 404 otherwise. */
    private function findForUser($id): FumigationWorkOrder
    {
        return FumigationWorkOrder::visibleTo()->findOrFail($id);
    }
}

<?php

namespace App\Http\Controllers\ApprovalsModule;

use App\Models\Procurement\Store\PurchaseQuotationData;
use App\Models\Procurement\Store\PurchaseRequest;
use App\Models\Procurement\Store\PurchaseRequestData;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use App\Models\ApprovalsModule\ApprovalModule;
use Illuminate\Support\Str;
use Schema;

class ApprovalController extends Controller
{
    public function approve(Request $request, $modelType, $id)
    {

        // dd($request->all());
        $approvalModule = ApprovalModule::findOrFail($request->mc);
        
        $reqType = $request->type ?? '';
        $modelClass = $approvalModule->model_class ?? '';

        if (!class_exists($modelClass)) {
            abort(404, 'Model not found');
        }

        $record = $modelClass::findOrFail($id);

        $statusCol = $approvalModule->approval_column ?? 'am_approval_status';
        $currentStatus = strtolower($record->$statusCol ?? '');

        if ($currentStatus === 'reverted') {
            $actionVerb = match($reqType) {
                'approve' => 'approved',
                'reject' => 'rejected',
                'revert' => 'reverted',
                default => 'processed'
            };
            return response()->json([
                'error' => "This record has been reverted and cannot be {$actionVerb}. It must be updated and resubmitted to pending first.",
                'message' => "This record has been reverted and cannot be {$actionVerb}. It must be updated and resubmitted to pending first."
            ], 422);
        }

        if (in_array($currentStatus, ['approved', 'rejected'])) {
            return response()->json([
                'error' => "This record has already been {$currentStatus} and its status cannot be changed.",
                'message' => "This record has already been {$currentStatus} and its status cannot be changed."
            ], 422);
        }

        if (!in_array($currentStatus, ['pending', 'partial approved', 'partial_approved', '']) && !str_starts_with($currentStatus, 'pending')) {
            return response()->json([
                'error' => "This record cannot be approved or rejected because its status is '{$currentStatus}'. It must be in pending status.",
                'message' => "This record cannot be approved or rejected because its status is '{$currentStatus}'. It must be in pending status."
            ], 422);
        }

        if (isset($record->am_change_made) && $record->am_change_made == 0) {
            return response()->json([
                'error' => "This record requires modifications before it can be approved or rejected.",
                'message' => "This record requires modifications before it can be approved or rejected. Please edit and update the record first."
            ], 422);
        }
        
        if (!empty($request->model_data_ids)) {
            $dataIds = json_decode($request->model_data_ids, true);
            if (!empty($dataIds) && $request->type === 'approve') {
                $dataModelClass = $modelClass . 'Data';
                if (class_exists($dataModelClass)) {
                    $dataModelClass::whereIn('id', $dataIds)->update(['am_approval_status' => 'approved']);
                }
            }
        }


        if($reqType == 'approve') {
            if (Schema::hasColumn($record->getTable(), 'is_qc_approved')) {
                $record->is_qc_approved = 'approved';
                $record->save();
            }
        }
     

        if ($reqType == 'revert') {
            $record->am_change_made = 0;
            $record->save();

            $returned = $record->revert($request->comments);

            if ($returned) {
                if ($record instanceof \App\Models\Sales\SalesOrder && $record->am_approval_status === 'approved') {
                    return response()->json([
                        'success' => 'Delivery date amendment reverted. Sale Order remains approved with original delivery date.'
                    ]);
                }
                return response()->json([
                    'success' => 'Request reverted successfully.'
                ]);
            }

            return response()->json([
                'success' => 'Revert failed'
            ]);

        }


        if ($reqType == 'reject') {
            // Some records (e.g. Production Voucher) can only be approved or reverted
            if (method_exists($record, 'approvalAllowsReject') && !$record->approvalAllowsReject()) {
                return response()->json([
                    'error' => 'This record cannot be declined: approve it, or revert it for changes.',
                    'message' => 'This record cannot be declined: approve it, or revert it for changes.',
                ], 422);
            }

            $record->am_change_made = 0;
            $record->save();

            $rejected = $record->reject($request->comments);

            if ($rejected) {
                if ($record instanceof \App\Models\Sales\SalesOrder && $record->am_approval_status === 'approved') {
                    return response()->json([
                        'success' => 'Delivery date amendment declined. Sale Order remains approved with original delivery date.'
                    ]);
                }
                return response()->json([
                    'success' => 'Rejected successfully. All approvals have been reset.'
                ]);
            }

            return response()->json([
                'success' => 'Rejection failed'
            ]);
        }


        if (!$record->canApprove()) {
            return response()->json([
                'error' => 'You cannot approve this record at this time.',
                'message' => 'You cannot approve this record at this time. It may be locked, already acted upon, reverted, or requires modifications.'
            ], 422);
        }

        if (method_exists($record, 'validateBeforeApproval')) {
            $validationError = $record->validateBeforeApproval();
            if ($validationError) {
                return response()->json([
                    'error' => $validationError,
                    'message' => $validationError
                ], 422);
            }
        }

        // Approval and whatever it posts (stock, ledger) succeed or fail together.
        try {
            $approved = \Illuminate\Support\Facades\DB::transaction(fn () => $record->approve($request->comments));
        } catch (\Throwable $e) {
            report($e);
            return response()->json([
                'error' => $e->getMessage(),
                'message' => 'Approval failed: ' . $e->getMessage(),
            ], 422);
        }

        if ($approved) {
            $nextStage = method_exists($record, 'getCurrentPendingStage') ? $record->getCurrentPendingStage() : null;
            if ($nextStage && $nextStage > 1) {
                return response()->json([
                    'success' => "Approved successfully. Forwarded to Stage {$nextStage} for approval."
                ]);
            }
            if ($record instanceof \App\Models\Sales\SalesOrder && $record->so_approval_stage === 'headoffice_pending') {
                return response()->json([
                    'success' => 'Stage 1 approved successfully. Forwarded to Head Office for final approval.'
                ]);
            }
            if ($record instanceof \App\Models\Sales\SalesInquiry && $record->si_approval_stage === 'headoffice_pending') {
                return response()->json([
                    'success' => 'Stage 1 approved successfully. Forwarded to Head Office for final approval.'
                ]);
            }
            return response()->json([
                'success' => 'Approved successfully'
            ]);
        }

        return response()->json([
            'success' => 'Approval failed'
        ]);
    }

    // public function bulk_quotation_approval(Request $request, $modelType, $id)
    // {
    //     $approvalModule = ApprovalModule::findOrFail($request->mc);

    //     $reqType = $request->type ?? '';
    //     $modelClass = $approvalModule->model_class ?? '';

    //     if (!class_exists($modelClass)) {
    //         abort(404, 'Model not found');
    //     }

    //     // Decode JSON string into array
    //     $modelDataIds = json_decode($request->model_data_ids, true);

    //     if (!is_array($modelDataIds)) {
    //         abort(400, 'Invalid model_data_ids format');
    //     }

    //     $results = [];

    //     foreach ($modelDataIds as $dataId) {
    //         $record = $modelClass::find($dataId);

    //         if (!$record) {
    //             $results[] = [
    //                 'id' => $dataId,
    //                 'status' => 'failed',
    //                 'message' => 'Record not found'
    //             ];
    //             continue;
    //         }

    //         if ($reqType == 'revert') {
    //             $record->am_change_made = 0;
    //             $record->save();

    //             $returned = $record->revert($request->comments);
    //             $results[] = [
    //                 'id' => $dataId,
    //                 'status' => $returned ? 'success' : 'failed',
    //                 'message' => $returned ? 'Reverted successfully' : 'Revert failed'
    //             ];
    //             continue;
    //         }

    //         if ($reqType == 'reject') {
    //             $record->am_change_made = 0;
    //             $record->save();

    //             $rejected = $record->reject($request->comments);
    //             $results[] = [
    //                 'id' => $dataId,
    //                 'status' => $rejected ? 'success' : 'failed',
    //                 'message' => $rejected ? 'Rejected successfully' : 'Rejection failed'
    //             ];
    //             continue;
    //         }

    //         // Default: Approve
    //         if (!$record->canApprove()) {
    //             $results[] = [
    //                 'id' => $dataId,
    //                 'status' => 'failed',
    //                 'message' => 'You cannot approve this record'
    //             ];
    //             continue;
    //         }

    //         $approved = $record->approve($request->comments);

    //         $results[] = [
    //             'id' => $dataId,
    //             'status' => $approved ? 'success' : 'failed',
    //             'message' => $approved ? 'Approved successfully' : 'Approval failed'
    //         ];
    //     }

    //     return response()->json([
    //         'summary' => [
    //             'total' => count($modelDataIds),
    //             'success' => collect($results)->where('status', 'success')->count(),
    //             'failed' => collect($results)->where('status', 'failed')->count(),
    //         ],
    //         'details' => $results
    //     ]);
    // }

    public function bulk_quotation_approval(Request $request, $modelType, $id)
    {
        // dd($request->all());
        $approvalModule = ApprovalModule::findOrFail($request->mc);

        $reqType = $request->type ?? '';
        $modelClass = $approvalModule->model_class ?? '';

        if (!class_exists($modelClass)) {
            abort(404, 'Model not found');
        }

        $modelDataIds = json_decode($request->model_data_ids, true);

        if (!is_array($modelDataIds)) {
            abort(400, 'Invalid model_data_ids format');
        }

        $results = [];
        $uniqueParents = [];
        $processedApprovedIds = [];
        $plannedQuantities = [];

        // First, process all child records
        foreach ($modelDataIds as $dataId) {
            $record = $modelClass::find($dataId);
            $returnedChild = false;

            if (!$record) {
                // Fallback: If not found, try the suffix 'Data' (e.g., PurchaseQuotation -> PurchaseQuotationData)
                $dataModelClass = $modelClass . 'Data';
                if (class_exists($dataModelClass)) {
                    $record = $dataModelClass::find($dataId);
                }
            }

            if (!$record) {
                $results[] = [
                    'child_id' => $dataId,
                    'child_status' => 'failed',
                    'parent_id' => null,
                    'parent_status' => 'failed', 
                    'message' => 'Record not found'
                ];
                continue;
            }

            $parentRecord = $record->purchase_quotation ?? null;
            if ($parentRecord) {
                $uniqueParents[$parentRecord->id] = $parentRecord;
            }

            if ($reqType == 'revert') {
                $record->am_change_made = 0;
                $record->save();

                $returnedChild = $record->revert($request->comments);
            } elseif ($reqType == 'reject') {
                $record->am_change_made = 0;
                $record->save();

                $returnedChild = $record->reject($request->comments);
            } else { // approve
                $prDataId = $record->purchase_request_data_id;
                $prDataLimit = $record->purchase_request?->qty ?? 0;
                $alreadyApproved = $record->purchase_request?->purchase_quotation_data()
                        ->where('am_approval_status', 'approved')
                        ->whereNotIn('id', $modelDataIds) 
                        ->sum('qty') ?? 0;

                $currentBatchTotal = ($plannedQuantities[$prDataId] ?? 0) + $record->qty;

                if ($record->canApprove()) {
                    if (($alreadyApproved + $currentBatchTotal) > ($prDataLimit + 0.0001)) {
                        $returnedChild = false;
                        $results[] = [
                            'child_id' => $record->id,
                            'child_status' => 'failed',
                            'parent_id' => $parentRecord ? $parentRecord->id : null,
                            'parent_status' => 'pending', 
                            'message' => "Approved quantity exceeds requested quantity ({$prDataLimit}) for item: " . ($record->item->name ?? 'Unknown')
                        ];
                        continue;
                    }

                    $returnedChild = $record->approve($request->comments);
                    if ($returnedChild) {
                        $processedApprovedIds[] = $record->purchase_request_data_id;
                        $plannedQuantities[$prDataId] = $currentBatchTotal;
                    }
                }
            }

            $childStatus = $returnedChild ? 'success' : 'failed';

            $results[] = [
                'child_id' => $record->id,
                'child_status' => $childStatus,
                'parent_id' => $parentRecord ? $parentRecord->id : null,
                'parent_status' => 'pending', // Will update after processing parents
                'message' => 'Child processed, parent pending'
            ];
        }

        // Now, process unique parents
        foreach ($uniqueParents as $parentId => $parentRecord) {
            if ($reqType == 'revert' || $reqType == 'reject') {
                $parentRecord->am_change_made = 0;
                $parentRecord->save();

                $allChildren = $parentRecord->quotation_data()->get();
                $pendingCount = $allChildren->whereNotIn('am_approval_status', ['approved', 'rejected', 'neglected'])->count();
                $approvedCount = $allChildren->where('am_approval_status', 'approved')->count();

                if ($reqType == 'reject' && $pendingCount == 0 && $approvedCount == 0) {
                    $returnedParent = $parentRecord->reject($request->comments);
                } else {
                    if ($parentRecord->canApprove()) {
                        if ($pendingCount == 0 && $approvedCount > 0) {
                            $returnedParent = $parentRecord->approve($request->comments);
                        } elseif ($approvedCount > 0) {
                            $returnedParent = $parentRecord->partial_approve($request->comments);
                        } else {
                            $returnedParent = true;
                        }
                    } else {
                        $returnedParent = true;
                    }
                }
            } else { // approve
                if ($parentRecord->canApprove()) {
                    // Update unselected items in the same Purchase Request
                    // $pr_id = $parentRecord->purchase_request_id;
                    // $remainingQuotations = PurchaseQuotationData::whereHas('purchase_quotation', function($query) use ($pr_id) {
                    //         $query->where('purchase_request_id', $pr_id);
                    //     })
                    //     ->where('am_approval_status', 'pending')
                    //     ->whereNotIn('id', $modelDataIds) 
                    //     ->get();

                    // foreach ($remainingQuotations as $quotationData) {
                    //     // Mark all unselected pending items as rejected
                    //     $quotationData->update(['am_approval_status' => 'rejected']);
                    //     $quotationData->approvalRows()->update(['status' => 'rejected']);
                    // }
                    
                    // Re-calculate status after updates (items are now either approved, rejected, or neglected from previous actions)
                    $NoRemainingPendingChild = $parentRecord->quotation_data()
                        ->whereNotIn('am_approval_status', ['approved', 'rejected', 'neglected'])
                        ->count() === 0;
                    
                    if (!$NoRemainingPendingChild) {
                        $returnedParent = $parentRecord->partial_approve($request->comments);
                    } else {
                        $returnedParent = $parentRecord->approve($request->comments);
                    }
                } else {
                    $returnedParent = false;
                }
            }

            $parentStatus = $returnedParent ? 'success' : 'failed';

            // Update results for all children of this parent
            foreach ($results as &$result) {
                if ($result['parent_id'] == $parentId) {
                    $result['parent_status'] = $parentStatus;
                    $result['message'] = match (true) {
                        $result['child_status'] === 'success' && $parentStatus === 'success' => 'Both child and parent processed successfully',
                        $result['child_status'] === 'success' && $parentStatus !== 'success' => 'Child processed, parent failed',
                        $result['child_status'] !== 'success' && $parentStatus === 'success' => 'Parent processed, child failed',
                        default => 'Both child and parent failed'
                    };
                }
            }
        }

        // Handle cases where parent was skipped (no parent)
        foreach ($results as &$result) {
            if ($result['parent_status'] === 'pending') {
                $result['parent_status'] = 'skipped';
                $result['message'] = $result['child_status'] === 'success' ? 'Child processed, no parent' : 'Child failed, no parent';
            }
        }

        return response()->json([
            'summary' => [
                'total' => count($modelDataIds),
                'success' => collect($results)->filter(fn($r) => $r['child_status'] === 'success' || $r['parent_status'] === 'success')->count(),
                'failed' => collect($results)->filter(fn($r) => $r['child_status'] === 'failed' && $r['parent_status'] === 'failed')->count(),
            ],
            'details' => $results
        ]);
    }


    public function reject(Request $request, $modelType, $id)
    {
        $approvalModule = ApprovalModule::findOrFail($request->mc);

        $modelClass = $approvalModule->model_class ?? '';

        if (!class_exists($modelClass)) {
            abort(404, 'Model not found');
        }

        $record = $modelClass::findOrFail($id);

        // Some records (e.g. Production Voucher) can only be approved or reverted
        if (method_exists($record, 'approvalAllowsReject') && !$record->approvalAllowsReject()) {
            return response()->json([
                'error' => 'This record cannot be declined: approve it, or revert it for changes.',
                'message' => 'This record cannot be declined: approve it, or revert it for changes.',
            ], 422);
        }

        $statusCol = $approvalModule->approval_column ?? 'am_approval_status';
        $currentStatus = strtolower($record->$statusCol ?? '');

        if ($currentStatus === 'reverted') {
            return response()->json([
                'error' => "This record has been reverted and cannot be rejected. It must be updated and resubmitted to pending first.",
                'message' => "This record has been reverted and cannot be rejected. It must be updated and resubmitted to pending first."
            ], 422);
        }

        if (in_array($currentStatus, ['approved', 'rejected'])) {
            return response()->json([
                'error' => "This record has already been {$currentStatus} and its status cannot be changed.",
                'message' => "This record has already been {$currentStatus} and its status cannot be changed."
            ], 422);
        }

        if (!in_array($currentStatus, ['pending', 'partial approved', 'partial_approved', '']) && !str_starts_with($currentStatus, 'pending')) {
            return response()->json([
                'error' => "This record cannot be rejected because its status is '{$currentStatus}'. It must be in pending status.",
                'message' => "This record cannot be rejected because its status is '{$currentStatus}'. It must be in pending status."
            ], 422);
        }

        if (isset($record->am_change_made) && $record->am_change_made == 0) {
            return response()->json([
                'error' => "This record requires modifications before it can be approved or rejected.",
                'message' => "This record requires modifications before it can be approved or rejected. Please edit and update the record first."
            ], 422);
        }

        $record->am_change_made = 0;
        $record->save();

        $rejected = $record->reject($request->comments);

        if ($rejected) {
            return response()->json([
                'success' =>  'Rejected successfully. All approvals have been reset.'
            ]);
        }

        return response()->json([
            'success' => 'Rejection failed'
        ]);
    }
    public function bulk_purchase_request_approval(Request $request, $modelType, $id)
    {
        $approvalModule = ApprovalModule::findOrFail($request->mc);
        $reqType = $request->type ?? '';
        $modelClass = $approvalModule->model_class ?? '';

        if (!class_exists($modelClass)) {
            abort(404, 'Model not found');
        }

        $modelDataIds = json_decode($request->model_data_ids, true);
        if (!is_array($modelDataIds)) {
            abort(400, 'Invalid model_data_ids format');
        }

        $results = [];
        $uniqueParents = [];

        foreach ($modelDataIds as $dataId) {
            $record = $modelClass::find($dataId);
            $returnedChild = false;

            if (!$record) {
                $dataModelClass = $modelClass . 'Data';
                if (class_exists($dataModelClass)) {
                    $record = $dataModelClass::find($dataId);
                }
            }

            if (!$record) {
                $results[] = ['child_id' => $dataId, 'child_status' => 'failed', 'message' => 'Record not found'];
                continue;
            }

            $parentRecord = $record->purchase_request ?? null;
            if ($parentRecord) {
                $uniqueParents[$parentRecord->id] = $parentRecord;
            }

            if ($reqType == 'revert') {
                $record->am_change_made = 0;
                $record->save();
                $returnedChild = $record->revert($request->comments);
            } elseif ($reqType == 'reject') {
                $record->am_change_made = 0;
                $record->save();
                $returnedChild = $record->reject($request->comments);
            } else { // approve
                if ($record->canApprove()) {
                    $returnedChild = $record->approve($request->comments);
                }
            }

            $results[] = [
                'child_id' => $record->id,
                'child_status' => $returnedChild ? 'success' : 'failed',
                'parent_id' => $parentRecord ? $parentRecord->id : null,
                'parent_status' => 'pending'
            ];
        }

        foreach ($uniqueParents as $parentId => $parentRecord) {
            if ($reqType == 'revert' || $reqType == 'reject') {
                $parentRecord->am_change_made = 0;
                $parentRecord->save();

                $allChildren = $parentRecord->PurchaseData()->get();
                $pendingCount = $allChildren->whereNotIn('am_approval_status', ['approved', 'rejected', 'neglected', 'returned', 'reverted'])->count();
                $approvedCount = $allChildren->where('am_approval_status', 'approved')->count();

                if ($reqType == 'reject' && $pendingCount == 0 && $approvedCount == 0) {
                    $returnedParent = $parentRecord->reject($request->comments);
                } else {
                    if ($parentRecord->canApprove()) {
                        if ($pendingCount == 0 && $approvedCount > 0) {
                            $returnedParent = $parentRecord->approve($request->comments);
                        } elseif ($approvedCount > 0) {
                            $returnedParent = $parentRecord->partial_approve($request->comments);
                        } else {
                            $returnedParent = true;
                        }
                    } else {
                        $returnedParent = true;
                    }
                }
            } else { // approve
                if ($parentRecord->canApprove()) {
                    $NoRemainingPendingChild = $parentRecord->PurchaseData()
                        ->whereNotIn('am_approval_status', ['approved', 'rejected', 'neglected'])
                        ->count() === 0;
                    
                    if (!$NoRemainingPendingChild) {
                        $returnedParent = $parentRecord->partial_approve($request->comments);
                    } else {
                        $returnedParent = $parentRecord->approve($request->comments);
                    }
                } else {
                    $returnedParent = false;
                }
            }

            foreach ($results as &$result) {
                if ($result['parent_id'] == $parentId) {
                    $result['parent_status'] = $returnedParent ? 'success' : 'failed';
                }
            }
        }

        return response()->json([
            'summary' => [
                'total' => count($modelDataIds),
                'success' => collect($results)->filter(fn($r) => $r['child_status'] === 'success' || $r['parent_status'] === 'success')->count(),
                'failed' => collect($results)->filter(fn($r) => $r['child_status'] === 'failed' && $r['parent_status'] === 'failed')->count(),
            ],
            'details' => $results
        ]);
    }

    public function bulk_purchase_order_approval(Request $request, $modelType, $id)
    {
        try {
            $approvalModule = ApprovalModule::findOrFail($request->mc);
        $reqType = $request->type ?? '';
        $modelClass = $approvalModule->model_class ?? '';

        if (!class_exists($modelClass)) {
            abort(404, 'Model not found');
        }

        $modelDataIds = json_decode($request->model_data_ids, true);
        if (!is_array($modelDataIds)) {
            abort(400, 'Invalid model_data_ids format');
        }

        $results = [];
        $uniqueParents = [];

        foreach ($modelDataIds as $dataId) {
            $record = null;
            $returnedChild = false;

            // First try to find as a Data record if it belongs to a parent module
            $dataModelClass = $modelClass . 'Data';
            if (class_exists($dataModelClass)) {
                $record = $dataModelClass::find($dataId);
            }

            // If not found as a child record, try finding as the main model record
            if (!$record) {
                $record = $modelClass::find($dataId);
            }

            if (!$record) {
                $results[] = ['child_id' => $dataId, 'child_status' => 'failed', 'message' => 'Record not found'];
                continue;
            }
            
            $parentRecord = null;
            if (method_exists($record, 'purchase_order')) {
                $parentRecord = $record->purchase_order;
            } elseif ($record instanceof $modelClass) {
                $parentRecord = $record;
            }

            $parentId = $parentRecord ? $parentRecord->id : null;
            if ($parentId && $parentRecord instanceof $modelClass) {
                $uniqueParents[$parentId] = $parentRecord;
            }

            // Ensure approval rows exist for the record
            $module = $record->getApprovalModule();
            if ($module && isset($module->id)) {
                if ($record->approvalRows()->where('module_id', $module->id)->count() == 0) {
                    $record->createApprovalRows();
                }
            }

            if ($reqType == 'revert') {
                $record->am_change_made = 0;
                $record->save();
                $returnedChild = $record->revert($request->comments);
                if ($returnedChild && isset($record->am_approval_status)) {
                    $record->update(['am_approval_status' => 'reverted']);
                }
            } elseif ($reqType == 'reject') {
                $record->am_change_made = 0;
                $record->save();
                $returnedChild = $record->reject($request->comments);
                if ($returnedChild && isset($record->am_approval_status)) {
                    $record->update(['am_approval_status' => 'rejected']);
                }
            } else { // approve
                if ($record->canApprove()) {
                    $returnedChild = $record->approve($request->comments);
                    if ($returnedChild && isset($record->am_approval_status)) {
                        $record->update(['am_approval_status' => 'approved']);
                    }
                }
            }

            $results[] = [
                'child_id' => $record->id,
                'child_status' => $returnedChild ? 'success' : 'failed',
                'parent_id' => $parentId,
                'parent_status' => 'pending'
            ];
        }

        foreach ($uniqueParents as $parentId => $parentRecord) {
            if ($reqType == 'revert' || $reqType == 'reject') {
                $parentRecord->am_change_made = 0;
                $parentRecord->save();

                $allChildren = $parentRecord->purchaseOrderData()->get();
                $pendingCount = $allChildren->whereNotIn('am_approval_status', ['approved', 'rejected', 'neglected', 'returned', 'reverted'])->count();
                $approvedCount = $allChildren->where('am_approval_status', 'approved')->count();

                if ($reqType == 'reject' && $pendingCount == 0 && $approvedCount == 0) {
                    $returnedParent = $parentRecord->reject($request->comments);
                } else {
                    if ($parentRecord->canApprove()) {
                        if ($pendingCount == 0 && $approvedCount > 0) {
                            $returnedParent = $parentRecord->approve($request->comments);
                        } elseif ($approvedCount > 0) {
                            $returnedParent = $parentRecord->partial_approve($request->comments);
                        } else {
                            $returnedParent = true;
                        }
                    } else {
                        $returnedParent = true;
                    }
                }
            } else { // approve
                if ($parentRecord->canApprove()) {
                    $NoRemainingPendingChild = $parentRecord->purchaseOrderData()
                        ->whereNotIn('am_approval_status', ['approved', 'rejected', 'neglected'])
                        ->count() === 0;
                    
                    if (!$NoRemainingPendingChild) {
                        $returnedParent = $parentRecord->partial_approve($request->comments);
                    } else {
                        $returnedParent = $parentRecord->approve($request->comments);
                    }
                } else {
                    $returnedParent = false;
                }
            }

            foreach ($results as &$result) {
                if ($result['parent_id'] == $parentId) {
                    $result['parent_status'] = $returnedParent ? 'success' : 'failed';
                }
            }
        }

            return response()->json([
                'success' => 'Purchase Order processed successfully.',
                'summary' => [
                    'total' => count($modelDataIds),
                    'success' => collect($results)->filter(fn($r) => $r['child_status'] === 'success' || $r['parent_status'] === 'success')->count(),
                    'failed' => collect($results)->filter(fn($r) => $r['child_status'] === 'failed' && $r['parent_status'] === 'failed')->count(),
                ],
                'details' => $results
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'message' => $e->getMessage(),
                'file' => $e->getFile(),
                'line' => $e->getLine(),
                'trace' => $e->getTraceAsString()
            ], 500);
        }
    }
}

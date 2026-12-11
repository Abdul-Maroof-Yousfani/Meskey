@if ($module)
    @php
        $user = auth()->user();
        $userAlreadyApproved = false;
        $userAlreadyRejected = false;
        $currentCycle = $model->getCurrentApprovalCycle();
        $userActions = $user ? $model->approvalLogs()
            ->where('user_id', $user->id)
            ->where('module_id', $module->id)
            ->where('approval_cycle', $currentCycle)
            ->get() : collect();
        // dd(class_basename($module->id));
        $userAlreadyApproved = $userActions->where('action', 'approved')->where('status', 'active')->isNotEmpty();
        $userAlreadyRejected = $userActions->where('action', 'rejected')->where('status', 'active')->isNotEmpty();
        $userAlreadyActed = $userAlreadyApproved;
        $changesRequired = $model->am_change_made == 0;
        $currentApprovals = $model->getCurrentApprovals();
        $approvalCycles = $model->approvalRows()->where('module_id', $module->id)->orderBy('approval_cycle', 'desc')->get()->groupBy('approval_cycle');

    @endphp


    @php
        // Overall status pill
        $apsStatus = strtolower((string) ($model->{$module->approval_column} ?? ''));
        $apsStatus = $apsStatus === '' || str_starts_with($apsStatus, 'pending') ? 'pending' : $apsStatus;
        $apsStatusMap = [
            'pending' => ['Pending', 'pending', 'fa-clock-o'],
            'approved' => ['Approved', 'approved', 'fa-check-circle'],
            'rejected' => ['Rejected', 'rejected', 'fa-times-circle'],
            'reverted' => ['Reverted', 'reverted', 'fa-undo'],
            'partial_approved' => ['Partially Approved', 'partial', 'fa-adjust'],
        ];
        [$apsLabel, $apsTone, $apsIcon] = $apsStatusMap[$apsStatus] ?? [ucwords(str_replace('_', ' ', $apsStatus)), 'pending', 'fa-info-circle'];
        $apsStepIcons = [
            'done' => 'fa-pencil',
            'approved' => 'fa-check',
            'rejected' => 'fa-times',
            'reverted' => 'fa-undo',
            'pending' => 'fa-clock-o',
        ];
        $apsStepLabels = [
            'done' => 'Prepared By',
            'approved' => 'Approved By',
            'rejected' => 'Rejected By',
            'reverted' => 'Reverted By',
            'pending' => 'Awaiting Approval',
        ];
        $apsActionState = fn($log) => !$log ? 'pending' : ($log->action === 'rejected' ? 'rejected' : ($log->action === 'reverted' ? 'reverted' : 'approved'));
    @endphp

    <div class="aps-wrap">
        <div class="aps-head">
            <div class="aps-title"><i class="fa fa-sitemap"></i> Approval Workflow</div>
            <span class="aps-pill aps-pill-{{ $apsTone }}"><i class="fa {{ $apsIcon }}"></i> {{ $apsLabel }}</span>
        </div>

        @if ($model->{$module->approval_column} === 'reverted' || $model->am_change_made == 0)
            @php
                $latestLog = $model->approvalLogs()->latest()->first();
            @endphp
            <div class="aps-note aps-note-primary">
                <div class="aps-note-ic"><i class="fa fa-comments"></i></div>
                <div>
                    <div class="aps-note-title">Approval Authority Comments</div>
                    @if ($model->am_change_made == 0)
                        <div class="aps-note-by">
                            <strong>{{ $latestLog->user->name ?? 'N/A' }}</strong>
                            <span>({{ $latestLog->role->name ?? 'Role N/A' }})</span>
                        </div>
                        <div class="aps-note-text">{{ $latestLog->comments ?? 'No comments available' }}</div>
                    @endif
                </div>
            </div>
        @endif

        @if ($model->{$module->approval_column} === 'rejected' && $model->am_change_made == 0)
            <div class="aps-note aps-note-warning">
                <div class="aps-note-ic"><i class="fa fa-exclamation-triangle"></i></div>
                <div>
                    <div class="aps-note-title">Administrative Notice</div>
                    <div class="aps-note-text">
                        @if ($model->am_change_made == 0)
                            This document requires modifications before it can be resubmitted for approval
                            consideration.
                        @else
                            This document has been declined. All previous approvals have been reset and the
                            workflow must restart.
                        @endif
                    </div>
                </div>
            </div>
        @endif

        @foreach ($approvalCycles as $cycle => $rows)
            @php
                $apsSteps = [];

                if (isset($model->createdBy)) {
                    $apsSteps[] = [
                        'state' => 'done',
                        'name' => $model->createdBy->name,
                        'role' => 'Creator',
                        'date' => $model->created_at,
                        'hint' => '',
                    ];
                }

                if ($model instanceof \App\Models\Sales\SalesOrder) {
                    // Stage 1 (Branch / Parent) and Stage 2 (Head Office)
                    $s1Log = $model->getStage1ApprovalLog($cycle);
                    $s1Candidates = $model->getStage1EligibleApproverNames();
                    $s2Log = $model->getStage2ApprovalLog($cycle);
                    $s2Candidates = $model->getStage2EligibleApproverNames();

                    foreach ([[$s1Log, $s1Candidates, $model->getStage1RoleName($cycle)], [$s2Log, $s2Candidates, 'Head Office']] as [$sLog, $sCandidates, $sRole]) {
                        $hasUser = $sLog && isset($sLog->user);
                        $apsSteps[] = [
                            'state' => $apsActionState($sLog),
                            'name' => $hasUser ? $sLog->user->name : ($sCandidates ?: '-'),
                            'role' => $sRole,
                            'date' => $hasUser ? $sLog->created_at : null,
                            'hint' => $hasUser ? '' : 'Eligible Approvers: ' . $sCandidates,
                        ];
                    }
                } else {
                    // Group rows by role_id to avoid duplicate role displays
                    foreach ($rows->sortBy('id')->groupBy('role_id') as $role_id => $roleRows) {
                        $role = $roleRows->first()->role;
                        $logs = $model
                            ->approvalLogs()
                            ->where('role_id', $role_id)
                            ->where('module_id', $module->id)
                            ->where('approval_cycle', $cycle)
                            ->with('user')
                            ->get();

                        $approvedLogs = $logs->whereIn('action', ['approved', 'partial_approved']);
                        $rejectedLogs = $logs->where('action', 'rejected');
                        $revertedLogs = $logs->where('action', 'reverted');
                        $eligibleNames = method_exists($model, 'getEligibleApproverNamesForRole')
                            ? $model->getEligibleApproverNamesForRole($role)
                            : '';

                        if ($approvedLogs->isNotEmpty()) {
                            $names = $approvedLogs->pluck('user.name')->filter()->unique()->join(', ');
                            $step = ['approved', $names ?: ($approvedLogs->first()->user->name ?? 'N/A'), $approvedLogs->last()->created_at];
                        } elseif ($rejectedLogs->isNotEmpty()) {
                            $step = ['rejected', $rejectedLogs->first()->user->name ?? 'N/A', $rejectedLogs->first()->created_at];
                        } elseif ($revertedLogs->isNotEmpty()) {
                            $step = ['reverted', $revertedLogs->first()->user->name ?? ($eligibleNames ?: '-'), $revertedLogs->first()->created_at];
                        } else {
                            $step = ['pending', $eligibleNames ?: '-', null];
                        }

                        $apsSteps[] = [
                            'state' => $step[0],
                            'name' => $step[1],
                            'role' => $role->name ?? 'N/A',
                            'date' => $step[2],
                            'hint' => $step[0] === 'pending' ? 'Eligible Approvers: ' . $eligibleNames : '',
                        ];
                    }
                }
            @endphp

            <div class="approval-cycle-section {{ $cycle !== $model->getCurrentApprovalCycle() ? 'd-none' : '' }}">
                @if ($approvalCycles->count() > 1 && $cycle != $model->getCurrentApprovalCycle())
                    <div class="aps-cycle">Previous Approval Flow #{{ $cycle }}</div>
                @endif

                <div class="aps-steps">
                    @foreach ($apsSteps as $step)
                        <div class="aps-step aps-{{ $step['state'] }}">
                            <div class="aps-dot"><i class="fa {{ $apsStepIcons[$step['state']] }}"></i></div>
                            <div class="aps-label">{{ $apsStepLabels[$step['state']] }}</div>
                            <div class="aps-name" @if ($step['hint']) title="{{ $step['hint'] }}" @endif>{{ $step['name'] }}</div>
                            <span class="aps-role">{{ $step['role'] }}</span>
                            @if ($step['date'])
                                <div class="aps-date"><i class="fa fa-calendar"></i> {{ \Carbon\Carbon::parse($step['date'])->format('d M Y, h:i A') }}</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endforeach

    {{-- @php

    dd($rows->sortBy('id'));
    @endphp

    @foreach ($rows->sortBy('id') as $idx => $row)
    @php
    $role = $row->role;
    $requiredCount = $row->required_count;

    $logs = $model
    ->approvalLogs()
    ->where('role_id', $role->id)
    ->where('module_id', $module->id)
    ->where('approval_cycle', $cycle)
    ->with('user')
    ->get();

    $approvedLogs = $logs->whereIn('action', ['approved', 'partial_approved']);
    $rejectedLogs = $logs->where('action', 'rejected');
    $rejectedIDS = [];
    @endphp

    @for ($i = 1; $i <= $requiredCount; $i++) <div class="dash-item flex-fill">
        <div class="dash-value d-flex flex-column text-uppercase text-center">
            @if ($i <= $approvedLogs->count() && isset($approvedLogs->values()[$i - 1]))
                <strong>{{ $approvedLogs->values()[$i - 1]->user->name }}</strong>
                @elseif ($rejectedLogs->isNotEmpty() && !in_array($rejectedLogs->first()->user->id, $rejectedIDS))
                <strong>{{ $rejectedLogs->first()->user->name }}</strong>
                @else
                <span>&nbsp;</span>
                @endif
                <small style="font-size: 10px;">({{ $role->name }})</small>
        </div>
        <div class="dash-line">______________________</div>
        <div class="approver-name mt-1">
            @if ($i <= $approvedLogs->count() && isset($approvedLogs->values()[$i - 1]))
                Approved By
                @elseif ($rejectedLogs->isNotEmpty() && !in_array($rejectedLogs->first()->user->id, $rejectedIDS))
                <span class="text-danger">Rejected By</span>
                @php
                if ($rejectedLogs->isNotEmpty() && isset($rejectedLogs->first()->user->id)) {
                $rejectedIDS[] = $rejectedLogs->first()->user->id;
                }
                @endphp
                @else
                Approved By
                @endif
        </div>
        </div>
        @endfor
        @endforeach
        </div>
        </div>
        @endforeach --}}

        @if (!$readOnly && $model->canApprove() && !$userAlreadyActed && !$changesRequired)
            <div class="aps-action">
                @php
                    $routeName = in_array(class_basename($model), ['PurchaseQuotationData', 'PurchaseQuotation'])
                        ? 'approval.bulk_quotation_approval'
                        : 'approval.approve';
                @endphp

                <form id="ajaxSubmit" method="POST"
                    action="{{ route($routeName, ['modelType' => class_basename($model), 'id' => $model->id]) }}">

                    @csrf
                    <input type="hidden" name="class" value="{{ class_basename($model) }}">
                    <input type="hidden" name="mc" value="{{ $module->id }}">
                    <input type="hidden" name="id" value="{{ $model->id }}">
                    <input type="hidden" name="model_data_ids" id="model_data_ids">
                    <input type="hidden" name="type" id="approvalTypeInput" value="">
                    @if($listRefresh)
                        <input type="hidden" id="listRefresh" value="{{ $listRefresh }}" />
                    @endif

                    <div class="aps-action-head"><i class="fa fa-gavel"></i> Your Decision</div>

                    <label for="comment" class="aps-field-label">Comment <span class="text-danger">*</span></label>
                    <textarea name="comments" id="comment" class="form-control aps-textarea" rows="3"
                        placeholder="Enter your remarks or observations..."></textarea>

                    <div class="aps-btns">
                        <button type="submit" id="approveSubmitBtn" style="display: none;"
                            formaction="{{ route('approval.approve', ['modelType' => class_basename($model), 'id' => $model->id]) }}">
                        </button>

                        <button type="submit" id="rejectSubmitBtn" style="display: none;"
                            formaction="{{ route('approval.reject', ['modelType' => class_basename($model), 'id' => $model->id]) }}">
                        </button>

                        {{-- Buttons can be hidden per page via :hide-buttons="['reject']" --}}
                        @unless (in_array('approve', $hideButtons))
                            <button type="button" class="btn aps-btn aps-btn-approve" onclick="confirmApproval('approve')">
                                <i class="fa fa-check"></i> Grant Approval
                            </button>
                        @endunless
                        @unless (in_array('revert', $hideButtons))
                            <button type="button" class="btn aps-btn aps-btn-revert" onclick="confirmApproval('revert')">
                                <i class="fa fa-undo"></i> Revert Request
                            </button>
                        @endunless
                        {{-- No decline for records that only approve / revert (e.g. Production Voucher) --}}
                        @if (!in_array('reject', $hideButtons) && (!method_exists($model, 'approvalAllowsReject') || $model->approvalAllowsReject()))
                            <button type="button" class="btn aps-btn aps-btn-reject" onclick="confirmApproval('reject')">
                                <i class="fa fa-times"></i> Decline Request
                            </button>
                        @endif
                    </div>
                </form>
            </div>
        @elseif(!$readOnly && $model->getApprovalStatus() === 'pending')
            <div class="aps-note aps-note-info mb-0">
                <div class="aps-note-ic"><i class="fa fa-info-circle"></i></div>
                <div class="aps-note-text">
                    @if ($changesRequired)
                        <strong>Document Status:</strong> This document requires revisions. Please update
                        the record and save your changes before resubmitting for approval.
                    @elseif ($userAlreadyActed)
                        <strong>Action Completed:</strong> You have already
                        {{ $userAlreadyApproved ? 'granted approval for' : 'declined' }} this document.
                    @elseif ($module->requires_sequential_approval)
                        <strong>Workflow Status:</strong> This document is awaiting completion of
                        prerequisite approval steps before your review.
                    @else
                        <strong>Access Restricted:</strong> You do not have the necessary permissions to
                        approve this document.
                    @endif
                </div>
            </div>
        @endif
    </div>

        <style>
            .aps-wrap{background:#fff;border:1px solid #e6e9f0;border-radius:12px;padding:18px 20px;margin:10px 0 20px;box-shadow:0 2px 10px rgba(30,41,59,.05)}
            .aps-head{display:flex;justify-content:space-between;align-items:center;gap:10px;padding-bottom:12px;margin-bottom:16px;border-bottom:1px solid #eef0f5}
            .aps-title{font-size:15px;font-weight:700;color:#1e293b}
            .aps-title i{color:#4a6cf7;margin-right:6px}
            .aps-pill{display:inline-flex;align-items:center;gap:6px;padding:5px 12px;border-radius:20px;font-size:12px;font-weight:600}
            .aps-pill-pending{background:#fff6e5;color:#b7791f}
            .aps-pill-approved{background:#e7f8f1;color:#0f8a5f}
            .aps-pill-rejected{background:#fdecec;color:#c53030}
            .aps-pill-reverted{background:#eef1fe;color:#3b5bdb}
            .aps-pill-partial{background:#e6f6fb;color:#0e7490}

            .aps-note{display:flex;gap:12px;align-items:flex-start;border-radius:10px;padding:12px 14px;margin-bottom:16px;border-left:4px solid}
            .aps-note-ic{font-size:18px;line-height:1.2}
            .aps-note-title{font-weight:700;margin-bottom:2px}
            .aps-note-by{font-size:12px;margin-bottom:2px}
            .aps-note-text{font-size:13px;color:#334155}
            .aps-note-primary{background:#eef1fe;border-color:#4a6cf7}.aps-note-primary .aps-note-ic{color:#4a6cf7}
            .aps-note-warning{background:#fff8eb;border-color:#f59e0b}.aps-note-warning .aps-note-ic{color:#f59e0b}
            .aps-note-info{background:#eaf6fb;border-color:#0ea5e9}.aps-note-info .aps-note-ic{color:#0ea5e9}

            .aps-cycle{display:inline-block;background:#f1f3f7;color:#64748b;font-size:12px;font-weight:600;padding:4px 10px;border-radius:6px;margin-bottom:12px}
            .aps-steps{display:flex;margin-bottom:6px}
            .aps-step{flex:1 1 0;min-width:0;display:flex;flex-direction:column;align-items:center;text-align:center;position:relative;padding:0 8px 8px}
            .aps-step:not(:last-child)::after{content:'';position:absolute;top:19px;left:calc(50% + 24px);right:calc(-50% + 24px);height:3px;border-radius:2px;background:#e2e8f0}
            .aps-step.aps-done:not(:last-child)::after,.aps-step.aps-approved:not(:last-child)::after{background:#10b981}
            .aps-dot{width:40px;height:40px;border-radius:50%;display:flex;align-items:center;justify-content:center;font-size:16px;margin-bottom:8px;border:3px solid #fff;box-shadow:0 0 0 2px currentColor}
            .aps-done .aps-dot{background:#4a6cf7;color:#fff;box-shadow:0 0 0 2px #4a6cf7}
            .aps-approved .aps-dot{background:#10b981;color:#fff;box-shadow:0 0 0 2px #10b981}
            .aps-rejected .aps-dot{background:#ef4444;color:#fff;box-shadow:0 0 0 2px #ef4444}
            .aps-reverted .aps-dot{background:#f59e0b;color:#fff;box-shadow:0 0 0 2px #f59e0b}
            .aps-pending .aps-dot{background:#f8fafc;color:#94a3b8;box-shadow:0 0 0 2px #cbd5e1}
            .aps-label{font-size:11px;font-weight:700;text-transform:uppercase;letter-spacing:.4px;color:#64748b}
            .aps-approved .aps-label{color:#0f8a5f}.aps-rejected .aps-label{color:#c53030}.aps-reverted .aps-label{color:#b7791f}.aps-done .aps-label{color:#3b5bdb}
            .aps-name{font-size:13px;font-weight:700;color:#1e293b;text-transform:uppercase;margin-top:3px;word-break:break-word}
            .aps-pending .aps-name{font-size:12px;font-weight:600;color:#64748b;text-transform:capitalize}
            .aps-role{display:inline-block;margin-top:4px;background:#f1f3f7;color:#475569;font-size:11px;padding:2px 8px;border-radius:10px}
            .aps-date{font-size:11px;color:#94a3b8;margin-top:4px}

            .aps-action{border-top:1px dashed #e2e8f0;margin-top:14px;padding-top:16px}
            .aps-action-head{font-size:14px;font-weight:700;color:#1e293b;margin-bottom:10px}
            .aps-action-head i{color:#4a6cf7;margin-right:6px}
            .aps-field-label{font-size:12px;font-weight:600;color:#475569;margin-bottom:5px}
            .aps-textarea{border-radius:8px;border-color:#dbe1ea;resize:vertical}
            .aps-textarea:focus{border-color:#4a6cf7;box-shadow:0 0 0 3px rgba(74,108,247,.12)}
            .aps-btns{display:flex;gap:10px;margin-top:14px}
            .aps-btn{flex:1 1 0;border-radius:8px;padding:10px 12px;font-weight:600;color:#fff;border:0;transition:transform .12s,box-shadow .12s}
            .aps-btn i{margin-right:6px}
            .aps-btn:hover{color:#fff;transform:translateY(-1px);box-shadow:0 6px 14px rgba(30,41,59,.15)}
            .aps-btn-approve{background:#10b981}.aps-btn-approve:hover{background:#0ea371}
            .aps-btn-revert{background:#4a6cf7}.aps-btn-revert:hover{background:#3b5bdb}
            .aps-btn-reject{background:#ef4444}.aps-btn-reject:hover{background:#dc2626}

            @media (max-width: 768px) {
                .aps-wrap{padding:14px}
                .aps-steps{flex-direction:column;gap:6px}
                .aps-step{flex-direction:row;flex-wrap:wrap;align-items:center;text-align:left;gap:4px 10px;padding:0 0 10px}
                .aps-step:not(:last-child)::after{display:none}
                .aps-dot{margin-bottom:0}
                .aps-btns{flex-direction:column}
            }
        </style>
@endif

    <script>
        function confirmApproval(type) {
            let msg =
                type === 'approve'
                    ? 'Are you sure you want to grant approval?'
                    : type === 'revert'
                        ? 'Are you sure you want to revert this request?'
                        : 'Are you sure you want to decline this request?';

            let confirmButtonText =
                type === 'approve'
                    ? 'Yes, Approve'
                    : type === 'revert'
                        ? 'Yes, Revert'
                        : 'Yes, Decline';

            let confirmButtonColor =
                type === 'approve'
                    ? '#28a745'
                    : type === 'revert'
                        ? '#27489a'
                        : '#d33';

            let icon =
                type === 'approve'
                    ? 'question'
                    : type === 'revert'
                        ? 'primary'
                        : 'warning';

            return Swal.fire({
                title: 'Please Confirm',
                text: msg,
                icon: icon,
                showCancelButton: true,
                confirmButtonColor: confirmButtonColor,
                cancelButtonColor: '#6c757d',
                confirmButtonText: confirmButtonText,
                cancelButtonText: 'Cancel'
            }).then((result) => {
                if (result.isConfirmed) {
                    let approvedQtys = [];

                    // Validation for PurchaseQuotationData to prevent exceeding PR quantity
                    if ("{{ class_basename($model) }}" === "PurchaseQuotationData" && type === 'approve') {
                        let itemTotals = {};
                        let validationFailed = false;
                        let errorMsg = '';

                        $('.item-checkbox:checked').each(function() {
                            let $row = $(this).closest('tr');
                            let prDataId = $row.data('pr-data-id');
                            let prQty = parseFloat($row.data('pr-qty')) || 0;
                            let alreadyApproved = parseFloat($row.data('already-approved')) || 0;
                            let currentQty = parseFloat($row.data('row-qty')) || 0;
                            let itemName = $row.data('item-name') || 'Item';

                            if (!itemTotals[prDataId]) {
                                itemTotals[prDataId] = {
                                    total: alreadyApproved,
                                    limit: prQty,
                                    name: itemName
                                };
                            }
                            itemTotals[prDataId].total += currentQty;

                            // Allow some floating point tolerance (e.g. 0.0001)
                            if (itemTotals[prDataId].total > (itemTotals[prDataId].limit + 0.0001)) {
                                validationFailed = true;
                                errorMsg = `Total approved quantity for "${itemName}" (${itemTotals[prDataId].total.toFixed(2)}) exceeds the requested quantity (${prQty.toFixed(2)}). Already approved: ${alreadyApproved.toFixed(2)}.`;
                                return false; // break each
                            }
                        });

                        if (validationFailed) {
                            Swal.fire('Validation Error', errorMsg, 'error');
                            return;
                        }
                    }

                    // Check if there are any checkboxes for individual selection
                    if ($('.item-checkbox').length > 0) {
                        $('.item-checkbox:checked').each(function () {
                            // Find the corresponding data_id input in the same row
                            let dataId = $(this).closest('tr').find('input[name="data_id[]"]').val();
                            if (dataId) {
                                approvedQtys.push(dataId);
                            }
                        });
                        
                        if (approvedQtys.length === 0) {
                            Swal.fire('Warning', 'Please select at least one item.', 'warning');
                            return;
                        }
                    } else {
                        // Fallback to original behavior for modules without checkboxes
                        $('input[name="data_id[]"]').each(function () {
                            approvedQtys.push($(this).val());
                        });
                    }
                    $('#model_data_ids').val(JSON.stringify(approvedQtys));

                    $('#approvalTypeInput').val(type);
                    $('#ajaxSubmit').submit();
                    // location.reload();
                }
            });
        }
    </script>
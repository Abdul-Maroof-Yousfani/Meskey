<?php

namespace App\View\Components;

use Illuminate\View\Component;
use App\Traits\HasApproval;

class ApprovalStatus extends Component
{
    use HasApproval;

    public $model;
    public $module;
    public $requiredApprovals;
    public $currentApprovals;
    public $approvalLogs;
    public $listRefresh;
    public $readOnly;
    /** Action buttons to hide: any of 'approve', 'revert', 'reject' (array or comma separated string). */
    public $hideButtons;

    public function __construct($model, $listRefresh = null, $readOnly = false, $hideButtons = [])
    {
        $this->model = $model;
        $this->listRefresh = $listRefresh;
        $this->readOnly = (bool) $readOnly;
        $this->hideButtons = array_map(
            fn ($button) => strtolower(trim($button)),
            is_array($hideButtons) ? $hideButtons : explode(',', (string) $hideButtons)
        );
        $this->module = $model->getApprovalModule();
        // $this->requiredApprovals = $model->getRequiredApprovals();
        // $this->currentApprovals = $model->getCurrentApprovals();
        // $this->approvalLogs = $model->approvalLogs()->with('user', 'role')->latest()->get();
    }

    public function render()
    {
        return view('components.approval-status');
    }
}

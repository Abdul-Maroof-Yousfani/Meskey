<?php

namespace App\Http\Controllers\ApprovalsModule;

use App\Models\ApprovalsModule\ApprovalModule;
use App\Models\ApprovalsModule\ApprovalModuleRole;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\Validator;

class ApprovalModuleController extends Controller
{
    public function index()
    {
        $modules = ApprovalModule::with('roles.role')->latest()->paginate(10);
        
        return view('management.master.approval_modules.index', compact('modules'));
    }

    public function create()
    {
        $roles = Role::all();

        $usedModels = ApprovalModule::pluck('model_class')->toArray();
        $allModels = [
            [
                'value' => 'App\Models\PaymentVoucher',
                'label' => 'Payment Voucher',
            ],
            [
                'value' => 'App\Models\Procurement\Store\PurchaseRequestData',
                'label' => 'Purchase Request Item',
            ],
            
            [
                'value' => 'App\Models\Procurement\Store\PurchaseQuotationData',
                'label' => 'Purchase Quotation Item',
            ],
            [
                'value' => 'App\Models\Procurement\Store\PurchaseBagQC',
                'label' => 'QC data'
            ],
            [
                'value' => 'App\Models\ArrivalPurchaseOrder',
                'label' => 'Arrival Purchase Order'
            ],

            [
                'value' => 'App\Models\Procurement\Store\RejectionReturn',
                'label' => 'Rejection Return'
            ],
            [
                'value' => 'App\Models\Procurement\Store\DebitNote',
                'label' => 'Debit Note'
            ],
            [
                'value' => 'App\Models\Procurement\Store\PurchaseReturn',
                'label' => 'Purchase Return'
            ],
            [
                'value' => 'App\Models\Procurement\Store\PurchaseBill',
                'label' => 'Purchase Bill'
            ],
            [
                'value' => 'App\Models\Sales\SalesInquiry',
                'label' => 'Sales Inquiry'
            ],
            [
                'value' => 'App\Models\Sales\SalesOrder',
                'label' => 'Sales Order'
            ],
            [
                'value' => 'App\Models\Sales\DeliveryOrder',
                'label' => 'Delivery Order'
            ],
            [
                'value' => 'App\Models\Sales\DeliveryChallan',
                'label' => 'Delivery Challan'
            ],
            [
                'value' => 'App\Models\Sales\SalesInvoice',
                'label' => 'Sales Invoice'
            ],
            [
                'value' => 'App\Models\Sales\ReceivingRequest',
                'label' => 'Receiving Request'
            ],
            [
                'value' => 'App\Models\Sales\SalesReturn',
                'label' => 'Sales Return'
            ],
            [
                'value' => 'App\Models\Sales\SalesQc',
                'label' => 'Sales QC'
            ],
            [
                'value' => 'App\Models\Sales\Logistics',
                'label' => 'Logistics'
            ],
                [
                'value' => 'App\Models\Procurement\Store\PurchaseOrderReceiving',
                'label' => 'Purchase Order Receiving'
            ],
            [
                'value' => 'App\Models\Export\Quotation',
                'label' => 'Export Quotation'
            ],
            [
                'value' => 'App\Models\Export\ExportOrder',
                'label' => 'Export Order'
            ],
            [
                'value' => 'App\Models\Export\ExportDeliveryOrder',
                'label' => 'Export Delivery Order'
            ],
            [
                'value' => 'App\Models\Export\ExportQc',
                'label' => 'Export QC'
            ],
            [
                'value' => 'App\Models\Export\ExportDeliveryChallan',
                'label' => 'Export Delivery Challan'
            ],
            [
                'value' => 'App\Models\Export\BillOfLading',
                'label' => 'Bill Of Lading'
            ],
            [
                'value' => 'App\Models\Export\CommercialInvoice',
                'label' => 'Commerical Invoice'
            ],
            [
                'value' => 'App\Models\Export\PackingList',
                'label' => 'Packing List'
            ],
            [
                'value' => 'App\Models\Export\Quotation',
                'label' => 'Quotation'
            ],
            [
                'value' => 'App\Models\Export\ExportSodaField',
                'label' => 'Export Sauda'
            ],
            [
                'value' => 'App\Models\ReceiptVoucher',
                'label' => 'Receipt Voucher'
            ],
            [
                'value' => 'App\Models\JournalVoucher',
                'label' => 'Journal Voucher'
            ],
            [
                'value' => 'App\Models\Sales\PreSaleInspection',
                'label' => 'Pre Sale Inspection'
            ],
            [
                'value' => 'App\Models\Sales\DekhConfirmation',
                'label' => 'Dekh Confirmation'
            ],
            [
                'value' => 'App\Models\Production\JobOrder\JobOrder',
                'label' => 'Milling Job Order'
            ],
            [
                'value' => 'App\Models\Production\ProductionVoucher',
                'label' => 'Milling Production Voucher'
            ],
            [
                'value' => 'App\Models\Fumigation\FumigationWorkOrder',
                'label' => 'Fumigation Exposure Alert'
            ],
        ];

        $availableModels = collect($allModels)->reject(function ($model) use ($usedModels) {
            return in_array($model['value'], $usedModels);
        })->values()->all();

        return view('management.master.approval_modules.create', compact('roles', 'availableModels'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255|unique:approval_modules',
            'slug' => 'required|string|max:255|unique:approval_modules',
            'approval_column' => 'required|string|max:255',
            'model_class' => 'required|string',
            'requires_sequential_approval' => 'boolean',
            'roles' => 'required|array',
        ]);

        $columnName = 'am_' . $request->approval_column;
        $changeColumnName = 'am_change_made';

        $validator = Validator::make($request->all(), []);
        foreach ($request->roles as $roleId => $roleData) {
            if (isset($roleData['id'])) {
                $validator->sometimes("roles.$roleId.count", 'required|integer|min:1', function () use ($roleData) {
                    return isset($roleData['id']);
                });

                $validator->sometimes("roles.$roleId.order", 'required|integer|min:0', function () use ($roleData) {
                    return isset($roleData['id']);
                });

                $validator->sometimes("roles.$roleId.id", 'exists:roles,id', function () use ($roleData) {
                    return isset($roleData['id']);
                });
            }
        }

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        try {
            // DB::beginTransaction();

            $module = ApprovalModule::create([
                'name' => $request->name,
                'slug' => $request->slug,
                'model_class' => $request->model_class,
                'requires_sequential_approval' => $request->requires_sequential_approval ?? false,
                'approval_column' => $columnName,
            ]);

            $modelClass = $request->model_class;
            if (class_exists($modelClass)) {
                $table = (new $modelClass)->getTable();
                if (!Schema::hasColumn($table, $columnName)) {
                    Schema::table($table, function (Blueprint $table) use ($columnName) {
                        $table->string($columnName)->default('pending')->nullable();
                    });
                }

                if (!Schema::hasColumn($table, $changeColumnName)) {
                    Schema::table($table, function (Blueprint $table) use ($changeColumnName) {
                        $table->tinyInteger($changeColumnName)->default(1)->nullable();
                    });
                }
            }

            foreach ($request->roles as $role) {
                if (isset($role['id']) && isset($role['count'])) {
                    ApprovalModuleRole::create([
                        'module_id' => $module->id,
                        'role_id' => $role['id'],
                        'approval_count' => $role['count'],
                        'approval_order' => $role['order'],
                        'condition' => $role['condition'] ?? null,
                    ]);
                }
            }

            // DB::commit();

            return redirect()->route('approval-modules.index')
                ->with('success', 'Approval module created successfully.');
        } catch (\Exception $e) {
            // DB::rollBack();

            \Log::error('Approval module creation failed: ' . $e->getMessage());

            return redirect()
                ->back()
                ->with('error', 'Failed to create approval module: ' . $e->getMessage())
                ->withInput();
        }
    }

    public function update(Request $request, ApprovalModule $approvalModule)
    {
        $request->validate([
            // 'name' => [
            //     'required',
            //     'string',
            //     'max:255',
            //     Rule::unique('approval_modules')->ignore($approvalModule->id),
            // ],
            // 'slug' => [
            //     'required',
            //     'string',
            //     'max:255',
            //     Rule::unique('approval_modules')->ignore($approvalModule->id),
            // ],
            // 'model_class' => 'nullable|string',
            // 'requires_sequential_approval' => 'boolean',
            'roles' => 'required|array',
        ]);

        $validator = Validator::make($request->all(), []);

        foreach ($request->roles as $roleId => $roleData) {
            if (isset($roleData['id'])) {
                $validator->sometimes("roles.$roleId.count", 'required|integer|min:1', function () use ($roleData) {
                    return isset($roleData['id']);
                });

                $validator->sometimes("roles.$roleId.order", 'required|integer|min:0', function () use ($roleData) {
                    return isset($roleData['id']);
                });

                $validator->sometimes("roles.$roleId.id", 'exists:roles,id', function () use ($roleData) {
                    return isset($roleData['id']);
                });
            }
        }

        if ($validator->fails()) {
            return redirect()
                ->back()
                ->withErrors($validator)
                ->withInput();
        }

        DB::transaction(function () use ($request, $approvalModule) {
            // $approvalModule->update([
            // 'name' => $request->name,
            // 'slug' => $request->slug,
            // 'model_class' => $request->model_class,
            // 'requires_sequential_approval' => $request->requires_sequential_approval ?? false,
            // ]);

            $checkedRoles = array_filter($request->roles, function ($role) {
                return isset($role['id']) && isset($role['count']);
            });

            $newRoleIds = collect($checkedRoles)->pluck('id')->toArray();
            ApprovalModuleRole::where('module_id', $approvalModule->id)
                ->whereNotIn('role_id', $newRoleIds)
                ->delete();

            foreach ($checkedRoles as $role) {
                ApprovalModuleRole::updateOrCreate(
                    [
                        'module_id' => $approvalModule->id,
                        'role_id' => $role['id'],
                    ],
                    [
                        'approval_count' => $role['count'],
                        'approval_order' => $role['order'],
                        'condition' => $role['condition'] ?? null,
                    ]
                );
            }
        });

        return redirect()->route('approval-modules.index')
            ->with('success', 'Approval module updated successfully.');
    }

    public function show(ApprovalModule $approvalModule)
    {
        return view('management.master.approval_modules.show', compact('approvalModule'));
    }

    public function edit(ApprovalModule $approvalModule)
    {
        $roles = Role::all();
        $selectedRoles = $approvalModule->roles->pluck('role_id')->toArray();
        return view('management.master.approval_modules.edit', compact('approvalModule', 'roles', 'selectedRoles'));
    }

    public function destroy(ApprovalModule $approvalModule)
    {
        DB::transaction(function () use ($approvalModule) {
            $approvalModule->roles()->delete();
            $approvalModule->delete();
        });

        return redirect()->route('approval-modules.index')
            ->with('success', 'Approval module deleted successfully.');
    }
}

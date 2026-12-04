<?php

use App\Http\Controllers\Fumigation\ComplianceDecisionController;
use App\Http\Controllers\Fumigation\ExposureAlertController;
use App\Http\Controllers\Fumigation\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::get('compliance-decision', [ComplianceDecisionController::class, 'index'])->name('fumigation.compliance-decision.index');
Route::get('compliance-decision/work-order-number', [ComplianceDecisionController::class, 'getWorkOrderNumber'])->name('fumigation.compliance-decision.work-order-number');
Route::post('compliance-decision', [ComplianceDecisionController::class, 'store'])->name('fumigation.compliance-decision.store');
Route::get('compliance-decision/{id}',[ComplianceDecisionController::class, 'show'])->name('fumigation.compliance-decision.show');
Route::get('compliance-decision/{id}/generate', [ComplianceDecisionController::class, 'generate'])->name('fumigation.compliance-decision.generate');
Route::post('compliance-decision/{id}/no', [ComplianceDecisionController::class, 'markNo'])->name('fumigation.compliance-decision.no');
Route::post('get-compliance-decision', [ComplianceDecisionController::class, 'getList'])->name('get.fumigation.compliance-decision');

Route::get('work-order', [WorkOrderController::class, 'index'])->name('fumigation.work-order.index');
Route::get('work-order/{id}/edit', [WorkOrderController::class, 'edit'])->name('fumigation.work-order.edit');
Route::put('work-order/{id}', [WorkOrderController::class, 'update'])->name('fumigation.work-order.update');
Route::post('get-work-order',[WorkOrderController::class, 'getList'])->name('get.fumigation.work-order');

Route::get('exposure-alert', [ExposureAlertController::class, 'index'])->name('fumigation.exposure-alert.index');
Route::post('get-exposure-alert', [ExposureAlertController::class, 'getList'])->name('get.fumigation.exposure-alert');

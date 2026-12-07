<?php

use App\Http\Controllers\Fumigation\FumigationRequestController;
use App\Http\Controllers\Fumigation\ExposureAlertController;
use App\Http\Controllers\Fumigation\WorkOrderController;
use Illuminate\Support\Facades\Route;

Route::get('fumigation-request', [FumigationRequestController::class, 'index'])->name('fumigation.request.index');
Route::get('fumigation-request/create', [FumigationRequestController::class, 'create'])->name('fumigation.request.create');
Route::get('fumigation-request/location-options', [FumigationRequestController::class, 'locationOptions'])->name('fumigation.request.location-options');
Route::post('fumigation-request', [FumigationRequestController::class, 'store'])->name('fumigation.request.store');
Route::get('fumigation-request/work-order-number', [FumigationRequestController::class, 'getWorkOrderNumber'])->name('fumigation.request.work-order-number');
Route::post('fumigation-request/work-order', [FumigationRequestController::class, 'storeWorkOrder'])->name('fumigation.request.work-order.store');
Route::get('fumigation-request/{id}', [FumigationRequestController::class, 'show'])->name('fumigation.request.show');
Route::get('fumigation-request/{id}/generate', [FumigationRequestController::class, 'generate'])->name('fumigation.request.generate');
Route::post('fumigation-request/{id}/no', [FumigationRequestController::class, 'markNo'])->name('fumigation.request.no');
Route::post('get-fumigation-request', [FumigationRequestController::class, 'getList'])->name('get.fumigation.request');

Route::get('work-order', [WorkOrderController::class, 'index'])->name('fumigation.work-order.index');
Route::get('work-order/{id}', [WorkOrderController::class, 'show'])->name('fumigation.work-order.show');
Route::get('work-order/{id}/edit', [WorkOrderController::class, 'edit'])->name('fumigation.work-order.edit');
Route::put('work-order/{id}', [WorkOrderController::class, 'update'])->name('fumigation.work-order.update');
Route::post('get-work-order',[WorkOrderController::class, 'getList'])->name('get.fumigation.work-order');

Route::get('exposure-alert', [ExposureAlertController::class, 'index'])->name('fumigation.exposure-alert.index');
Route::get('exposure-alert/{id}/edit', [ExposureAlertController::class, 'edit'])->name('fumigation.exposure-alert.edit');
Route::put('exposure-alert/{id}', [ExposureAlertController::class, 'update'])->name('fumigation.exposure-alert.update');
Route::post('get-exposure-alert',[ExposureAlertController::class, 'getList'])->name('get.fumigation.exposure-alert');

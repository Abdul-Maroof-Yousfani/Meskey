<?php
use App\Http\Controllers\Reports\Arrival\{
    ArrivalReportController,
    TruckDetailReportController,
    TruckDetailGateReportController,
    TruckTimestampReportController,
    WeighbridgeSampleMoneyReportController,
    QcAnalysisReportController,
    ProductWiseArrivalReportController,
    BagWiseArrivalReportController,
    StationWiseQCAnalysisReportController,
    CustomQcSampleReportController,
    TruckSummaryReportController,
    WeightDifferenceController,
    SamplingWorkflowTurnaroundReportController,
    GalaQcReportController
};
use Illuminate\Support\Facades\Route;


Route::prefix('arrival')->group(function () {
  Route::resource('arrival-history', ArrivalReportController::class);
  Route::post('/get-arrival-history', [ArrivalReportController::class, 'getArrivalReport'])->name('reports.arrival.get.arrival-history');
  Route::resource('truck-detail', TruckDetailReportController::class);
  Route::post('/get-truck-detail', [TruckDetailReportController::class, 'getList'])->name('reports.arrival.get.truck-detail');
  Route::resource('truck-detail-gate', TruckDetailGateReportController::class);
  Route::post('/get-truck-detail-gate', [TruckDetailGateReportController::class, 'getList'])->name('reports.arrival.get.truck-detail-gate');
  Route::resource('truck-summary', TruckSummaryReportController::class);
  Route::post('/get-truck-summary', [TruckSummaryReportController::class, 'getList'])->name('reports.arrival.get.truck-summary');

  Route::resource('truck-timestamp', TruckTimestampReportController::class);
  Route::post('/get-truck-timestamp', [TruckTimestampReportController::class, 'getList'])->name('reports.arrival.get.truck-timestamp');
  Route::resource('weighbridge-sample-money', WeighbridgeSampleMoneyReportController::class);
  Route::post('/get-weighbridge-sample-money', [WeighbridgeSampleMoneyReportController::class, 'getList'])->name('reports.arrival.get.weighbridge-sample-money');
  Route::resource('qc-analysis', QcAnalysisReportController::class);
  Route::post('/get-qc-analysis', [QcAnalysisReportController::class, 'getList'])->name('reports.arrival.get.qc-analysis');
  Route::resource('product-wise', ProductWiseArrivalReportController::class);
  Route::post('/get-product-wise', [ProductWiseArrivalReportController::class, 'getList'])->name('reports.arrival.get.product-wise');
  Route::resource('bag-wise', BagWiseArrivalReportController::class);
  Route::post('/get-bag-wise', [BagWiseArrivalReportController::class, 'getList'])->name('reports.arrival.get.bag-wise');
  Route::resource('station-wise-qc-analysis', StationWiseQCAnalysisReportController::class);
  Route::post('/get-station-wise-qc-analysis', [StationWiseQCAnalysisReportController::class, 'getList'])->name('reports.arrival.get.station-wise-qc-analysis');
  Route::resource('custom-qc-sample', CustomQcSampleReportController::class);
  Route::post('/get-custom-qc-sample', [CustomQcSampleReportController::class, 'getList'])->name('reports.arrival.get.custom-qc-sample');

  Route::resource('arrival-weight-report', WeightDifferenceController::class);
  Route::post('/get-arrival-weight', [WeightDifferenceController::class, 'getList'])->name('reports.arrival.get.arrival-weight');

  Route::resource('sampling-workflow', SamplingWorkflowTurnaroundReportController::class);
  Route::post('/get-sampling-workflow', [SamplingWorkflowTurnaroundReportController::class, 'getList'])->name('reports.arrival.get.sampling-workflow');

  Route::resource('gala-qc', GalaQcReportController::class);
  Route::post('/get-gala-qc', [GalaQcReportController::class, 'getList'])->name('reports.arrival.get.gala-qc');
});

Route::prefix('sales')->group(function () {
  Route::get('withhold-amount', [\App\Http\Controllers\Reports\Sales\WithholdAmountReportController::class, 'index'])->name('reports.sales.withhold-amount');
  Route::post('get-withhold-amount', [\App\Http\Controllers\Reports\Sales\WithholdAmountReportController::class, 'getList'])->name('reports.sales.get.withhold-amount');
});

// Stock / Inventory Report (Direct route for client)
Route::get('stock-report', [\App\Http\Controllers\Reports\StockReportController::class, 'index'])->name('reports.stock-report');
Route::post('get-stock-report', [\App\Http\Controllers\Reports\StockReportController::class, 'getList'])->name('reports.get.stock-report');





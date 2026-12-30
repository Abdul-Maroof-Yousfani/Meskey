<?php

use App\Http\Controllers\ApprovalsModule\ApprovalModuleController;
use App\Http\Controllers\Master\CountryCityController;
use App\Http\Controllers\Master\LabourRateController;
use App\Http\Controllers\Master\StitchingController;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\Master\{
    ColorController,
    AccountController,
    RegionController,
    CategoryController,
    UnitOfMeasureController,
    ProductController,
    ProductSlabController,
    ExportProductSlabController,
    SupplierController,
    BrokerController,
    ProductSlabTypeController,
    ArrivalLocationController,
    LocationTypeController,
    ArrivalSubLocationController,
    PlantController,
    ProductionRecipeController,
    ProductionMachineController,
    TruckTypeController,
    StationController,
    CompanyLocationController,
    DivisionController,
    QcReliefController,
    ArrivalQcReliefController,
    TruckSizeRangeController,
    VendorsController,
    FumigationCompanyController,
    InspectionCompanyController,
    BrandsController,
    CountryController,
    ClearingAgentController,
    CustomerController,
    HsCodeController,
    SizeController,
    PaymentTermController,
    PayTypeController,
    PortController,
    WeighbridgeAmountController,
    DepartmentController,
    RequestByController,
    TransporterController,
    VariableController,
    MillingRateController,
    ByProductRateController,
    PermissionController
};


//Route::resource('regions', RegionController::class);
//Route::post('/get-regions', [RegionController::class, 'getList'])->name('get.regions');


Route::resource("color", ColorController::class);
Route::post("/get-colors", [ColorController::class, "getList"])->name("get.colors");

Route::resource("payment-term", PaymentTermController::class);
Route::post("/get-payment-terms", [PaymentTermController::class, "getList"])->name("get.payment-terms");

Route::resource("size", SizeController::class);
Route::post("/get-sizes", [SizeController::class, "getList"])->name("get.sizes");

Route::resource("pay-type", PayTypeController::class);
Route::post("/get-pay-type", [PayTypeController::class, "getList"])->name("get.pay-type");

// Banks register (bank accounts are under export 'bank' routes)
Route::middleware('check.company:master-banks')->group(function () {
    Route::resource('master-bank', \App\Http\Controllers\Master\MasterBankController::class);
    Route::post('/get-master-bank', [\App\Http\Controllers\Master\MasterBankController::class, 'getList'])->name('get.master-bank');
    Route::resource('master-bank-employee', \App\Http\Controllers\Master\MasterBankEmployeeController::class)->only(['create', 'store', 'edit', 'update', 'destroy'])
        ->middleware('check.company:manage-Bank-Employees');
});

Route::resource('category', CategoryController::class);
Route::post('/get-category', [CategoryController::class, 'getList'])->name('get.category');
Route::get('/get-categories', [CategoryController::class, 'getCategories'])->name('get.categories');
Route::get('/category/{category}/heads', [CategoryController::class, 'heads'])->name('category.heads.create');
Route::post('/category/{category}/heads', [CategoryController::class, 'storeHeads'])->name('category.heads.store');
Route::get('/category/{category}/get-heads', [CategoryController::class, 'getCategoryHeads'])->name('category.heads.get');

Route::resource('unit_of_measure', UnitOfMeasureController::class);
Route::post('/get-unit_of_measure', [UnitOfMeasureController::class, 'getList'])->name('get.unit_of_measure');

Route::resource('plant-breakdown-type', \App\Http\Controllers\Master\PlantBreakdownTypeController::class);
Route::post('/get-plant-breakdown-type', [\App\Http\Controllers\Master\PlantBreakdownTypeController::class, 'getList'])->name('get.plant-breakdown-type');

// Production Settings
Route::prefix('production-settings')->group(function () {
    Route::get('/', [\App\Http\Controllers\Master\ProductionSettingController::class, 'index'])->name('production-settings.index');
    Route::get('/fumigation-types/list', [\App\Http\Controllers\Master\ProductionSettingController::class, 'getFumigationTypesList'])->name('production-settings.fumigation-types.list');
    Route::get('/fumigation-types/create', [\App\Http\Controllers\Master\ProductionSettingController::class, 'createFumigationType'])->name('production-settings.fumigation-types.create');
    Route::post('/fumigation-types', [\App\Http\Controllers\Master\ProductionSettingController::class, 'storeFumigationType'])->name('production-settings.fumigation-types.store');
    Route::get('/fumigation-types/{index}/edit', [\App\Http\Controllers\Master\ProductionSettingController::class, 'editFumigationType'])->name('production-settings.fumigation-types.edit');
    Route::put('/fumigation-types/{index}', [\App\Http\Controllers\Master\ProductionSettingController::class, 'updateFumigationType'])->name('production-settings.fumigation-types.update');
    Route::delete('/fumigation-types/{index}', [\App\Http\Controllers\Master\ProductionSettingController::class, 'destroyFumigationType'])->name('production-settings.fumigation-types.destroy');

    // Plant Auto Analysis Settings
    Route::get('/plant-analysis/table', [\App\Http\Controllers\Master\ProductionSettingController::class, 'getPlantAnalysisSettingsTable'])->name('production-settings.plant-analysis.table');
    Route::post('/plant-analysis/{plant}', [\App\Http\Controllers\Master\ProductionSettingController::class, 'updatePlantAnalysisSetting'])->name('production-settings.plant-analysis.update');
    Route::post('/plant-analysis-settings/bulk-update', [\App\Http\Controllers\Master\ProductionSettingController::class, 'bulkUpdatePlantAnalysisSettings'])->name('production-settings.plant-analysis.bulk-update');
    Route::post('/plant-analysis-settings/trigger-check', [\App\Http\Controllers\Master\ProductionSettingController::class, 'triggerAutoCheck'])->name('production-settings.plant-analysis.trigger-check');
    Route::get('/auto-history', [\App\Http\Controllers\Master\ProductionSettingController::class, 'getAutoAnalysisHistory'])->name('production-settings.auto-history');
});

Route::resource('truck-size-ranges', TruckSizeRangeController::class);
Route::post('get-truck-size-ranges', [TruckSizeRangeController::class, 'getList'])->name('get.truck_size_ranges');

Route::resource('approval-modules', ApprovalModuleController::class);
Route::post('/get-approval-modules', [ApprovalModuleController::class, 'getList'])->name('get.approval-modules');

Route::resource('product', ProductController::class);
Route::get('product/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'product')->name('product.audit-logs');
Route::post('/get-product', [ProductController::class, 'getList'])->name('get.product');
Route::get('/get-items', [ProductController::class, 'getItems'])->name('get.items');

Route::get('/supplier/import-modal', [SupplierController::class, 'importModal'])->name('supplier.import-modal');
Route::post('/supplier/import-row', [SupplierController::class, 'importRow'])->name('supplier.import-row');
Route::resource('supplier', SupplierController::class);
Route::get('/supplier/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'supplier')->name('supplier.audit-logs');
Route::post('/get-supplier', [SupplierController::class, 'getList'])->name('get.supplier');

Route::get('/customer/import-modal', [CustomerController::class, 'importModal'])->name('customer.import-modal');
Route::post('/customer/import-row', [CustomerController::class, 'importRow'])->name('customer.import-row');
Route::resource('customer', CustomerController::class);
Route::get('/customer/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'customer')->name('customer.audit-logs');
Route::post('/get-customer', [CustomerController::class, 'getList'])->name('get.customer');

Route::resource('clearing-agent', ClearingAgentController::class)->except(['show']);
Route::post('/get-clearing-agent', [ClearingAgentController::class, 'getList'])->name('get.clearing-agent');

Route::resource('vendor', VendorsController::class);
Route::get('/vendor/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'vendor')->name('vendor.audit-logs');
Route::post('/get-vendor', [VendorsController::class, 'getList'])->name('get.vendor');
Route::get('/get-arrival-location/{companyLocationId}', [VendorsController::class, 'getArrivalLocations'])->name('vendor.get-arrival-locations');
Route::get('/get-vendors-by-locations', [VendorsController::class, 'getVendorsByLocations'])->name('vendor.get-vendors-by-locations');

Route::resource('division', DivisionController::class);
Route::post('/get-division', [DivisionController::class, 'getList'])->name('get.division');

Route::resource('broker', BrokerController::class);
Route::get('/broker/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'broker')->name('broker.audit-logs');
Route::post('/get-broker', [BrokerController::class, 'getList'])->name('get.broker');

Route::resource('transporter', TransporterController::class);
Route::get('/transporter/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'transporter')->name('transporter.audit-logs');
Route::post('/get-transporter', [TransporterController::class, 'getList'])->name('get.transporter');

Route::get('/product-slab-type-order', [ProductSlabTypeController::class, 'orderIndex'])->name('product-slab-type.order.index');
Route::post('/product-slab-type-order/update', [ProductSlabTypeController::class, 'updateOrder'])->name('product-slab-type.order.update');
Route::resource('product-slab-type', ProductSlabTypeController::class);
Route::post('/get-product-slab-type', [ProductSlabTypeController::class, 'getList'])->name('get.product-slab-type');

Route::get('/product-slab/get-reference-slabs/{productId?}', [ProductSlabController::class, 'getReferenceSlabs'])->name('product-slab.get-reference-slabs');
Route::get('/product-slab/{productId}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'product-slab')->name('product-slab.audit-logs');
Route::resource('product-slab', ProductSlabController::class);
Route::post('/get-product-slab', [ProductSlabController::class, 'getList'])->name('get.product-slab');
Route::post('/product-slab/store-multiple', [ProductSlabController::class, 'storeMultiple'])->name('product-slab.store-multiple');
Route::delete('/product-slab/destroy-multiple/{productId}', [ProductSlabController::class, 'destroyMultiple'])->name('product-slab.destroy-multiple');
Route::put('/product-slab/update-multiple/{productId}', [ProductSlabController::class, 'updateMultiple'])->name('product-slab.update-multiple');

Route::resource('export-product-slab', ExportProductSlabController::class)->except(['show', 'store', 'update', 'destroy']);
Route::post('/get-export-product-slab', [ExportProductSlabController::class, 'getList'])->name('get.export-product-slab');
Route::get('/export-product-slab/by-product/{productId}', [ExportProductSlabController::class, 'getByProduct'])->name('export-product-slab.by-product');
Route::post('/export-product-slab/store-multiple', [ExportProductSlabController::class, 'storeMultiple'])->name('export-product-slab.store-multiple');
Route::put('/export-product-slab/update-multiple/{productId}', [ExportProductSlabController::class, 'updateMultiple'])->name('export-product-slab.update-multiple');

Route::resource('company-location', CompanyLocationController::class);
Route::post('/get-company-location', [CompanyLocationController::class, 'getList'])->name('get.company-location');

Route::resource('arrival-location', ArrivalLocationController::class);
Route::post('/get-arrival-location', [ArrivalLocationController::class, 'getList'])->name('get.arrival-location');

Route::resource('location-type', LocationTypeController::class);
Route::post('/get-location-type', [LocationTypeController::class, 'getList'])->name('get.location-type');


Route::resource('arrival-sub-location', ArrivalSubLocationController::class);
Route::post('/get-arrival-sub-location', [ArrivalSubLocationController::class, 'getList'])->name('get.arrival-sub-location');

Route::resource('plant', PlantController::class);
Route::post('/get-plant', [PlantController::class, 'getList'])->name('get.plant');

Route::resource('production-recipe', ProductionRecipeController::class);
Route::post('/get-production-recipe', [ProductionRecipeController::class, 'getList'])->name('get.production-recipe');

Route::resource('production-machine', ProductionMachineController::class);
Route::post('/get-production-machine', [ProductionMachineController::class, 'getList'])->name('get.production-machine');

Route::resource('truck-type', TruckTypeController::class);
Route::post('/get-truck-type', [TruckTypeController::class, 'getList'])->name('get.truck-type');

Route::resource('station', StationController::class);
Route::post('/get-station', [StationController::class, 'getList'])->name('get.station');

Route::resource('fumigation-company', FumigationCompanyController::class);
Route::post('/get-fumigation-company', [FumigationCompanyController::class, 'getList'])->name('get.fumigation-company');

Route::resource('inspection-company', InspectionCompanyController::class);
Route::post('/get-inspection-company', [InspectionCompanyController::class, 'getList'])->name('get.inspection-company');

Route::resource('brands', BrandsController::class);
Route::post('/get-brands', [BrandsController::class, 'getList'])->name('get.brands');

Route::resource('stitching', StitchingController::class);
Route::post('/get-stitching', [StitchingController::class, 'getList'])->name('get.stitching');

// Utility report variables (no delete)
Route::resource('utility-report-variable', \App\Http\Controllers\Master\UtilityReportVariableController::class)->except(['show', 'destroy']);
Route::post('/get-utility-report-variable', [\App\Http\Controllers\Master\UtilityReportVariableController::class, 'getList'])->name('get.utility-report-variable');

Route::resource('account', AccountController::class);
Route::post('/get-account', [AccountController::class, 'getList'])->name('get.account');

Route::prefix('qc-relief')->group(function () {
    Route::get('/', [QcReliefController::class, 'index'])->name('qc-relief.index');
    Route::get('/get-parameters', [QcReliefController::class, 'getParameters'])->name('qc-relief.get-parameters');
    Route::post('/save-parameters', [QcReliefController::class, 'saveParameters'])->name('qc-relief.save-parameters');
});

// Arrival QC Relief
Route::resource('arrival-qc-relief', ArrivalQcReliefController::class);
Route::post('/get-arrival-qc-relief', [ArrivalQcReliefController::class, 'getList'])->name('get.arrival-qc-relief');
Route::get('/arrival-qc-relief/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])
    ->defaults('modelType', 'arrival-qc-relief')
    ->name('arrival-qc-relief.audit-logs');



// hscodes
Route::resource('hs-code', HsCodeController::class);
Route::post('/get-hscode', [HsCodeController::class, 'getHsCodeTable'])->name('get.hscode');

// countries
Route::resource('country', CountryController::class);
Route::post('/get-country', [CountryController::class, 'getCountryTable'])->name('get.country');
// cities
Route::resource('cities', CountryCityController::class);
Route::post('/get-city', [CountryCityController::class, 'getCountryCityTable'])->name('get.city');

// ports
Route::resource('ports', PortController::class);
Route::post('/get-port', [PortController::class, 'getPortTable'])->name('get.port');
Route::get('/get-cities/{country_id}', [PortController::class, 'getCities']);

// weighbridge amounts
Route::resource('weighbridge-amount', WeighbridgeAmountController::class);
Route::post('/get-weighbridge-amount', [WeighbridgeAmountController::class, 'getList'])->name('get.weighbridge-amount');

Route::resource('department', DepartmentController::class);
Route::post('/get-department', [DepartmentController::class, 'getList'])->name('get.department');

Route::resource('request-by', RequestByController::class);
Route::post('/get-request-by', [RequestByController::class, 'getList'])->name('get.request-by');
Route::get('/get-request-by-department/{department_id}', [RequestByController::class, 'getByDepartment'])->name('get.request-by-department');

Route::get("labour-rate/import-modal", [LabourRateController::class, "importModal"])->name("labour-rate.import-modal");
Route::post("labour-rate/import", [LabourRateController::class, "import"])->name("labour-rate.import");
Route::get("labour-rate/download-sample", [LabourRateController::class, "downloadSample"])->name("labour-rate.download-sample");
Route::resource("labour-rates", LabourRateController::class);
Route::post("labour-rate/getList", [LabourRateController::class, "getList"])->name("get.labour-rate");

Route::resource('variable', VariableController::class)->except(['destroy']);
Route::post('/get-variables', [VariableController::class, 'getList'])->name('get.variables');

Route::resource('milling-rate', MillingRateController::class)->except(['destroy']);
Route::post('/get-milling-rates', [MillingRateController::class, 'getList'])->name('get.milling-rates');
Route::get('/milling-rate/get-sub-locations/{locationId}', [MillingRateController::class, 'getSubLocations'])->name('milling-rate.get-sub-locations');
Route::get('/milling-rate/get-plants/{subLocationId}', [MillingRateController::class, 'getPlants'])->name('milling-rate.get-plants');

Route::resource('by-product-rate', ByProductRateController::class)->except(['destroy']);
Route::post('/get-by-product-rates', [ByProductRateController::class, 'getList'])->name('get.by-product-rates');
Route::get('/by-product-rate/get-by-products/{productId}', [ByProductRateController::class, 'getByProducts'])->name('by-product-rate.get-by-products');
Route::get('/by-product-rate/get-sub-locations/{locationId}', [ByProductRateController::class, 'getSubLocations'])->name('by-product-rate.get-sub-locations');
Route::get('/by-product-rate/get-plants/{subLocationId}', [ByProductRateController::class, 'getPlants'])->name('by-product-rate.get-plants');
Route::get('/by-product-rate/check-duplicate', [ByProductRateController::class, 'checkDuplicate'])->name('by-product-rate.check-duplicate');

// permissions
Route::resource('permission', PermissionController::class);
Route::resource('permissions', PermissionController::class);
Route::post('/get-permissions', [PermissionController::class, 'getList'])->name('get.permissions');

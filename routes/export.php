<?php

use App\Http\Controllers\Export\BankController;
use App\Http\Controllers\Export\BillOfLadingController;
use App\Http\Controllers\Export\CommercialInvoiceController;
use App\Http\Controllers\Export\PackingListController;
use App\Http\Controllers\Export\ShipmentAdviseController;
use App\Http\Controllers\Export\CurrencyController;
use App\Http\Controllers\Export\ExportOrderController;
use App\Http\Controllers\Export\ExportSodaFieldController;
use App\Http\Controllers\Export\IncoTermController;
use App\Http\Controllers\Export\ModeOfTermController;
use App\Http\Controllers\Export\ShipmentCompanyController;
use App\Http\Controllers\Export\GaftaController;
use App\Http\Controllers\Export\ShipmentCountryController;
use App\Http\Controllers\Export\WorkingDayController;
use App\Http\Controllers\Export\ModeOfTransportController;
use App\Http\Controllers\Export\ExportLoadingProgramController;
use App\Http\Controllers\Export\ProformaController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Export\QuotationController;
use App\Http\Controllers\Export\ExportDeliveryOrderController;
use App\Http\Controllers\Export\ExportFirstWeighBridgeController;
use App\Http\Controllers\Export\ExportLoadingSlipController;
use App\Http\Controllers\Export\ExportQcController;
use App\Http\Controllers\Export\ExportDispatchQcController;
use App\Http\Controllers\Export\ExportDeliveryChallanController;
use App\Http\Controllers\Export\ExportSecondWeighBridgeController;
use App\Http\Controllers\Export\ExportOuterItemController;
use App\Http\Controllers\Export\DocumentListController;
use App\Http\Controllers\Export\ExportOrderAddendumController;
use App\Http\Controllers\Export\ExportFilingController;

/*
 * Route permissions match the Export menu (navigation.blade.php).
 * $perm(): Export menu permission + the tab permission.
 * Routes shared by several export screens only need export-sales.
 * Route order is kept as before, so URL matching does not change.
 */
$perm = fn (string $permission) => ['check.company:export-sales', 'check.company:export-module', "check.company:{$permission}"];
$tab = fn (string $permission) => ['check.company:export-sales', "check.company:{$permission}"];
$shared = 'check.company:export-sales';

// mode of terms
Route::middleware($perm('modeofterms'))->group(function () {
    Route::resource('modeofterms', ModeOfTermController::class);
    Route::post('/get-modes', [ModeOfTermController::class, 'getTable'])->name('get.modes');
});

// mode of transport
Route::middleware($perm('modeoftransport'))->group(function () {
    Route::resource('modeoftransport', ModeOfTransportController::class);
    Route::post('/get-transport-modes', [ModeOfTransportController::class, 'getTable'])->name('get.transport.modes');
});

// currency
Route::middleware($perm('currency'))->group(function () {
    Route::resource('currency', CurrencyController::class);
    Route::post('/get-currency', [CurrencyController::class, 'getCurrencyTable'])->name('get.currency');
});

// incoterm
Route::middleware($perm('incoterm'))->group(function () {
    Route::resource('incoterm', IncoTermController::class);
    Route::post('/get-incoterm', [IncoTermController::class, 'getIncotermTable'])->name('get.incoterm');
});

// bank (menu is under Master with its own bank permissions, left as before)
Route::resource('bank', BankController::class);
Route::get('/bank/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'bank')->name('bank.audit-logs');
Route::post('/get-bank', [BankController::class, 'getBankTable'])->name('get.bank');

// shipment company
Route::middleware($perm('shipmentcompany-list'))->group(function () {
    Route::resource('shipment-company', ShipmentCompanyController::class);
    Route::post('/get-shipment-company', [ShipmentCompanyController::class, 'getTable'])->name('get.shipment-company');
});

// gafta
Route::middleware($perm('gafta-list'))->group(function () {
    Route::resource('gafta', GaftaController::class);
    Route::post('/get-gafta', [GaftaController::class, 'getTable'])->name('get.gafta');
});

// shipment country
Route::middleware($perm('shipmentcountry-list'))->group(function () {
    Route::resource('shipment-country', ShipmentCountryController::class);
    Route::post('/get-shipment-country', [ShipmentCountryController::class, 'getTable'])->name('get.shipment-country');
});

// working days
Route::middleware($perm('workingday-list'))->group(function () {
    Route::resource('working-days', WorkingDayController::class);
    Route::post('/get-working-days', [WorkingDayController::class, 'getTable'])->name('get.working-days');
});

// export order
Route::middleware($tab('export-order'))->group(function () {
    Route::get('/export-order/documents-by-country', [ExportOrderController::class, 'getDocumentsByCountry'])->name('export-order.documents-by-country');
    Route::resource('export-order', ExportOrderController::class)->except(['show']);
});
// show is also opened from Proforma
Route::middleware($shared)->group(function () {
    Route::resource('export-order', ExportOrderController::class)->only(['show']);
});
Route::middleware($tab('export-order'))->group(function () {
    Route::post('/get-export-order', [ExportOrderController::class, 'getExportOrderTable'])->name('get.export-order');
    Route::get('/export-order/{id}/print', [ExportOrderController::class, 'print'])->name('export-order.print');
});

// export filing documents
Route::middleware($tab('export-filing'))->group(function () {
    Route::resource('export-filing', ExportFilingController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update', 'destroy']);
    Route::post('/get-export-filing', [ExportFilingController::class, 'getList'])->name('get.export-filing');
});

// c freight (route access needs sea-freight permission, same as the menu)
Route::middleware('check.company:sea-freight')->group(function () {
    Route::resource('sea-freight', \App\Http\Controllers\Export\CFreightController::class);
    Route::post('/get-sea-freight', [\App\Http\Controllers\Export\CFreightController::class, 'getList'])->name('get.sea-freight');
    Route::get('/sea-freight/get-export-order-details/{id}', [\App\Http\Controllers\Export\CFreightController::class, 'getExportOrderDetails'])->name('sea-freight.get-export-order-details');
    Route::post('/sea-freight/{id}/add-rate', [\App\Http\Controllers\Export\CFreightController::class, 'addRate'])->name('sea-freight.add-rate');
    Route::post('/sea-freight/{id}/approve-rate', [\App\Http\Controllers\Export\CFreightController::class, 'approveRate'])->name('sea-freight.approve-rate');
    Route::post('/sea-freight/delete-rate/{id}', [\App\Http\Controllers\Export\CFreightController::class, 'deleteRate'])->name('sea-freight.delete-rate');
    Route::get('/sea-freight/edit-request/{id}', [\App\Http\Controllers\Export\CFreightController::class, 'editRequest'])->name('sea-freight.edit-request');
    Route::get('/sea-freight/show-booking/{id}', [\App\Http\Controllers\Export\CFreightController::class, 'showBooking'])->name('sea-freight.show-booking');
    Route::get('/sea-freight/shortfall/{id}', [\App\Http\Controllers\Export\CFreightController::class, 'shortfall'])->name('sea-freight.shortfall');
    Route::post('/sea-freight/shortfall/{id}', [\App\Http\Controllers\Export\CFreightController::class, 'storeShortfall'])->name('sea-freight.shortfall.store');
    Route::post('/sea-freight/shortfall/{id}/close', [\App\Http\Controllers\Export\CFreightController::class, 'closeShortfall'])->name('sea-freight.shortfall.close');
});

// export delivery order
Route::middleware($tab('export-delivery-order'))->group(function () {
    Route::resource('export-delivery-order', ExportDeliveryOrderController::class)->except(['show']);
});
// show is also opened from Export Order and Form-E
Route::middleware($shared)->group(function () {
    Route::resource('export-delivery-order', ExportDeliveryOrderController::class)->only(['show']);
});
Route::middleware($tab('export-delivery-order'))->group(function () {
    Route::post('/get-export-delivery-order', [ExportDeliveryOrderController::class, 'getExportDeliveryOrderTable'])->name('get.export-delivery-order');
    Route::get('/get-export-order-details/{id}', [ExportDeliveryOrderController::class, 'getExportOrderDetails'])->name('export.get-export-order-details');
    Route::get('/get-orders-by-buyer/{buyerId}', [ExportDeliveryOrderController::class, 'getOrdersByBuyer'])->name('export.get-orders-by-buyer');
    Route::get('/get-arrival-locations', [ExportDeliveryOrderController::class, 'getArrivalLocations'])->name('export.get-arrival-locations');
    Route::get('/get-sub-arrival-locations', [ExportDeliveryOrderController::class, 'getSubArrivalLocations'])->name('export.get-sub-arrival-locations');
});
Route::middleware($tab('export-order'))->group(function () {
    Route::get('/export-order/get-quotation-details/{id}', [ExportOrderController::class, 'getQuotationDetails'])->name('export-order.get-quotation-details');
    Route::get('/export-order/get-exportsouda-details/{id}', [ExportOrderController::class, 'getExportSodaDetails'])->name('export-order.get-exportsoda-details');
});

// export loading program (Request Stage 1 and Completion Stage 2)
// Parent permission + page permission (manage / pending). Shared routes need only the parent.
$loading = fn (?string $page = null) => array_merge($tab('export-loading-program'), $page ? ["check.company:export-loading-program-{$page}"] : []);

// Manage Loading Program page
Route::middleware($loading('manage'))->group(function () {
    Route::resource('export-loading-program', ExportLoadingProgramController::class);
    Route::post('/get-export-loading-program', [ExportLoadingProgramController::class, 'getList'])->name('get.export-loading-program');
});
// Used by both pages (create / trucks forms)
Route::middleware($loading())->group(function () {
    Route::get('/fetch-export-orders-by-location', [ExportLoadingProgramController::class, 'fetchExportOrdersByLocation'])->name('fetch.export.orders.by.location');
    Route::get('/get-export-order-related-data', [ExportLoadingProgramController::class, 'getExportOrderRelatedData'])->name('get.export-order.related.data');
});
Route::middleware($loading('manage'))->group(function () {
    Route::get('/get-delivery-orders-by-export-order-loading', [ExportLoadingProgramController::class, 'getDeliveryOrdersByExportOrder'])->name('get.delivery-orders.by.export-order.loading');
});
Route::middleware($loading())->group(function () {
    Route::get('/get-delivery-orders-by-export-order-loading-edit', [ExportLoadingProgramController::class, 'getDeliveryOrdersByExportOrderEdit'])->name('get.delivery-orders.by.export-order.loading.edit');
});

// Pending Loading Program page
Route::middleware($loading('pending'))->group(function () {
    Route::get('/export-loading-program-complete-show/{id}', [ExportLoadingProgramController::class, 'completeShow'])->name('export-loading-program-complete.show');
    Route::get('/export-loading-program-complete', [ExportLoadingProgramController::class, 'completeIndex'])->name('export-loading-program-complete.index');
    Route::post('/get-export-loading-program-complete', [ExportLoadingProgramController::class, 'getCompleteList'])->name('get.export-loading-program-complete');
});
// Trucks edit/update also opened from the Manage list
Route::middleware($loading())->group(function () {
    Route::get('/export-loading-program-complete/{id}/edit', [ExportLoadingProgramController::class, 'completeEdit'])->name('export-loading-program-complete.edit');
    Route::put('/export-loading-program-complete/{id}', [ExportLoadingProgramController::class, 'completeUpdate'])->name('export-loading-program-complete.update');
});

// export first weighbridge
Route::middleware($tab('export-loading-program-first-weighbridge'))->group(function () {
    Route::resource('export-first-weighbridge', ExportFirstWeighBridgeController::class);
    Route::post('/get-export-first-weighbridge', [ExportFirstWeighBridgeController::class, 'getList'])->name('get.export-first-weighbridge');
    Route::get('/get-export-first-weighbridge-related-data', [ExportFirstWeighBridgeController::class, 'getFirstWeighbridgeRelatedData'])->name('export.getFirstWeighbridgeRelatedData');
    Route::get('/get-export-weighbridge-amount', [ExportFirstWeighBridgeController::class, 'getWeighbridgeAmount'])->name('export.getWeighbridgeAmount');
});

// export qc
Route::middleware($tab('export-loading-program-qc'))->group(function () {
    Route::resource('export-qc', ExportQcController::class);
    Route::post('/get-export-qc', [ExportQcController::class, 'getList'])->name('get.export-qc');
    Route::get('/get-ticket-related-data-for-qc', [ExportQcController::class, 'getTicketRelatedData'])->name('export.getTicketRelatedDataForQc');
});

// export loading slip
Route::middleware($tab('export-loading-program-loading-slip'))->group(function () {
    Route::resource('export-loading-slip', ExportLoadingSlipController::class);
    Route::post('/get-export-loading-slip', [ExportLoadingSlipController::class, 'getList'])->name('get.export-loading-slip');
    Route::get('/get-export-loading-slip-ticket-data', [ExportLoadingSlipController::class, 'getTicketRelatedData'])->name('export.getLoadingSlipTicketData');
});

// export outer items
Route::middleware($tab('export-loading-program-outer-items'))->group(function () {
    Route::resource('export-outer-item', ExportOuterItemController::class);
    Route::post('/get-export-outer-item', [ExportOuterItemController::class, 'getList'])->name('get.export-outer-item');
    Route::get('/get-export-outer-item-ticket-data/{id}', [ExportOuterItemController::class, 'getTicketData'])->name('export.getOuterItemTicketData');
});

// export dispatch qc
Route::middleware($tab('export-loading-program-dispatch-qc'))->group(function () {
    Route::resource('export-dispatch-qc', ExportDispatchQcController::class);
    Route::post('/get-export-dispatch-qc', [ExportDispatchQcController::class, 'getList'])->name('get.export-dispatch-qc');
    Route::get('/get-export-dispatch-qc-ticket-data', [ExportDispatchQcController::class, 'getTicketRelatedData'])->name('export.getDispatchQcTicketData');
});
// gate out is also opened from Delivery Challan
Route::middleware($shared)->group(function () {
    Route::get('/export-dispatch-qc/{id}/gate-out', [ExportDispatchQcController::class, 'get_gate_out'])->name('export.get.dispatch-qc.gate-out');
});

// export second weighbridge
Route::middleware($tab('export-loading-program-second-weighbridge'))->group(function () {
    Route::resource('export-second-weighbridge', ExportSecondWeighBridgeController::class);
    Route::post('/get-export-second-weighbridge', [ExportSecondWeighBridgeController::class, 'getList'])->name('get.export-second-weighbridge');
    Route::get('/get-export-second-weighbridge-related-data', [ExportSecondWeighBridgeController::class, 'getSecondWeighbridgeRelatedData'])->name('export.getSecondWeighbridgeRelatedData');
    Route::get('/get-delivery-orders-by-export-order-second', [ExportSecondWeighBridgeController::class, 'getDeliveryOrdersByExportOrder'])->name('getDeliveryOrdersByExportOrderSecond');
    Route::get('/get-export-delivery-order-balance-against-second-weighbridge', [ExportSecondWeighBridgeController::class, 'getBalanceAgainstSecondWeighbridge'])->name('export.balance-against-second-weighbridge');
});

// export delivery challan
Route::middleware($tab('export-delivery-challan'))->group(function () {
    Route::get('/export-delivery-challan/daily-dispatch', [ExportDeliveryChallanController::class, 'dailyDispatch'])->name('export-delivery-challan.daily-dispatch');
    Route::post('/export-delivery-challan/daily-dispatch/filters', [ExportDeliveryChallanController::class, 'getDailyDispatchFilters'])->name('export-delivery-challan.daily-dispatch.filters');
    Route::post('/export-delivery-challan/daily-dispatch/report', [ExportDeliveryChallanController::class, 'generateDailyDispatchReport'])->name('export-delivery-challan.daily-dispatch.report');
    Route::resource('export-delivery-challan', ExportDeliveryChallanController::class);
    Route::post('/get-export-delivery-challan', [ExportDeliveryChallanController::class, 'getList'])->name('get.export-delivery-challan.list');
    Route::get('/export-delivery-challan/{delivery_challan}/view', [ExportDeliveryChallanController::class, 'view'])->name('export-delivery-challan.view');
    Route::get('/get/export/dc-no', [ExportDeliveryChallanController::class, 'getNumber'])->name('get.export-delivery-challan.getNumber');
    Route::get('/export-delivery-challan/get-do-against-customer', [ExportDeliveryChallanController::class, 'get_delivery_orders'])->name('get.export-delivery-challan.get-do');
    Route::get('/get-export-delivery-challan-ticket-items', [ExportDeliveryChallanController::class, 'getItemsByTickets'])->name('export-delivery-challan.get-ticket-items');
    Route::get('/get-export-delivery-challan-tickets', [ExportDeliveryChallanController::class, 'getTickets'])->name('export-delivery-challan.get-tickets');
    Route::get('/get-export-tickets-with-dispatch-qc', [ExportDeliveryChallanController::class, 'getTicketsWithDispatchQc'])->name('export-delivery-challan.get-tickets-with-dispatch-qc');
    Route::get('/get-export-ticket-data-for-dc', [ExportDeliveryChallanController::class, 'getTicketDataForDC'])->name('export-delivery-challan.get-ticket-data');
    Route::get('/get-export-delivery-challan-labours', [ExportDeliveryChallanController::class, 'getLaboursByLocations'])->name('export-delivery-challan.get-labours');
});


// bill of lading
Route::middleware($tab('export-bill-of-lading'))->group(function () {
    Route::resource('bill-of-lading', BillOfLadingController::class);
    Route::post('/get-bill-of-lading', [BillOfLadingController::class, 'getList'])->name('get.bill-of-lading');
    Route::get('/get-bill-of-lading-related-data', [BillOfLadingController::class, 'getRelatedData'])->name('get.bill-of-lading.related.data');
    Route::get('/get/export/bill-of-lading-no', [BillOfLadingController::class, 'getNumber'])->name('get.bill-of-lading.getNumber');
    Route::get('/get-bill-of-lading-form-es', [BillOfLadingController::class, 'getFormEsByExportOrder'])->name('get.bill-of-lading.form-es');
    Route::get('/get-bill-of-lading-delivery-challans', [BillOfLadingController::class, 'getDeliveryChallansByFormEs'])->name('get.bill-of-lading.delivery-challans');
});
Route::middleware($tab('export-delivery-order'))->group(function () {
    Route::get('/get-form-e-usage-details/{id}', [ExportDeliveryOrderController::class, 'getFormEUsage'])->name('export-delivery-order.form-e-usage');
});

// export form-e
Route::middleware($tab('export-form-e'))->group(function () {
    Route::resource('export-form-e', App\Http\Controllers\Export\ExportFormEController::class);
    Route::post('/get-export-form-e', [App\Http\Controllers\Export\ExportFormEController::class, 'getExportFormETable'])->name('get.export-form-e');
    Route::get('/get-export-order-details-form-e/{id}', [App\Http\Controllers\Export\ExportFormEController::class, 'getExportOrderDetails'])->name('export.get-export-order-details-form-e');
    Route::get('/get-orders-by-buyer-form-e/{buyerId}', [App\Http\Controllers\Export\ExportFormEController::class, 'getOrdersByBuyer'])->name('export.get-orders-by-buyer-form-e');
});
// Form-E list by order is also used by Delivery Order
Route::middleware($shared)->group(function () {
    Route::get('/get-form-es-by-order/{orderId}', [App\Http\Controllers\Export\ExportFormEController::class, 'getFormEsByOrder'])->name('export.get-form-es-by-order');
});
Route::middleware($tab('export-form-e'))->group(function () {
    Route::get('/get-job-orders-by-order-form-e/{orderId}', [App\Http\Controllers\Export\ExportFormEController::class, 'getJobOrdersByOrder'])->name('export.get-job-orders-by-order-form-e');
});

// export payment intimation (Form-E ke against; same table as Sales, type = export)
// Permissions are checked in the controller (view / manage / status)
Route::resource('export-payment-intimation', App\Http\Controllers\Export\PaymentIntimationController::class);
Route::post('/export-payment-intimation/{id}/status', [App\Http\Controllers\Export\PaymentIntimationController::class, 'changeStatus'])->name('export-payment-intimation.status');
Route::post('/get-export-payment-intimations', [App\Http\Controllers\Export\PaymentIntimationController::class, 'getList'])->name('get.export-payment-intimation.list');
Route::get('/get-export-payment-intimation-form-es', [App\Http\Controllers\Export\PaymentIntimationController::class, 'getFormEs'])->name('get.export-payment-intimation.form-es');
Route::middleware($tab('export-form-e'))->group(function () {
    Route::post('/get-tollqty-range-by-order-id',[App\Http\Controllers\Export\ExportFormEController::class,'getTollrangeById'])->name('get.toll-range-by-order-id');
    Route::post('/export-order/close', [App\Http\Controllers\Export\ExportFormEController::class, 'closeExportOrder'])->name('export-order.close');
});


// quotation
Route::middleware($tab('export-quotation'))->group(function () {
    Route::resource('quotation', QuotationController::class);
    Route::post('/get-quotation', [QuotationController::class, 'getQuotationTable'])->name('get.quotation');
    Route::get('get-product-specs-quotation/{productId}', [QuotationController::class, 'getProductSpecs'])->name('get.product_specs.quotation');
    Route::get('get-buyer-details-quotation/{id}', [QuotationController::class, 'getBuyerDetails'])->name('get.buyer_details.quotation');
    Route::get('get-sauda-details/{id}', [QuotationController::class, 'getSaudaDetails'])->name('quotation.get-sauda-details');
});

// Shared by Export Order and Proforma
Route::middleware($shared)->group(function () {
    Route::get('/get-bank-details/{id}', function ($id) {
        return \App\Models\Export\Bank::findOrFail($id);
    });

    Route::get('get-product-specs/{productId}', [ExportOrderController::class, 'getProductSpecs'])->name('get.product_specs.export');
});
Route::middleware($tab('export-order'))->group(function () {
    Route::post('/get-arrival-locations', [ExportOrderController::class, 'getArrivalLocationsByCompanyLocations']);
    Route::post('/get-arrival-sub-locations', [ExportOrderController::class, 'getArrivalSubLocationsByArrivalLocations']);
    Route::get('/export-order/customer-banks/{customerId}', [ExportOrderController::class, 'getCustomerBanks'])->name('export-order.customer-banks');
    Route::get('/export-order/customer-consignees/{customerId}', [ExportOrderController::class, 'getCustomerConsignees'])->name('export-order.customer-consignees');
    Route::get('/export-order/company-banks/{companyId}', [ExportOrderController::class, 'getCompanyBanks'])->name('export-order.company-banks');
});

// proforma
Route::middleware($tab('export-proforma'))->group(function () {
    Route::resource('proforma', ProformaController::class)->except(['create', 'store']);
    Route::post('/get-proforma', [ProformaController::class, 'getProformaTable'])->name('get.proforma');
    Route::get('/select-export-order', [ProformaController::class, 'selectExportOrder'])->name('proforma.select.export-order');
    Route::get('/proforma/create/{exportOrderId}', [ProformaController::class, 'create'])->name('proforma.create');
    Route::post('/proforma/create/{exportOrderId}', [ProformaController::class, 'store'])->name('proforma.store');
    Route::get('/proforma/print/{id}', [ProformaController::class, 'print'])->name('proforma.print');
});

// commerical invoice
Route::middleware($tab('export-commercial-invoice'))->group(function () {
    Route::resource('commercial-invoice', CommercialInvoiceController::class);
    Route::post('/get-commercial-invoice', [CommercialInvoiceController::class, 'getCommercialInvoiceTable'])->name('get.commercial-invoice');
    Route::get('/get/export/commercial-invoice-no', [CommercialInvoiceController::class, 'getNumber'])->name('get.commercial-invoice.getNumber');
    Route::get('/get-commercial-invoice-bills', [CommercialInvoiceController::class, 'getBillOfLadingsByExportOrder'])->name('get.commercial-invoice.bills');
    Route::get('/get-commercial-invoice-related-data', [CommercialInvoiceController::class, 'getRelatedData'])->name('get.commercial-invoice.related.data');
});

// packing list
Route::middleware($tab('export-packing-list'))->group(function () {
    Route::resource('packing-list', PackingListController::class);
    Route::post('/get-packing-list', [PackingListController::class, 'getPackingListTable'])->name('get.packing-list');
    Route::get('/get-packing-list-related-data', [PackingListController::class, 'getRelatedData'])->name('get.packing-list.related.data');
    Route::get('/get-packing-list-commercial-invoices', [PackingListController::class, 'getCommercialInvoicesByExportOrder'])->name('get.packing-list.commercial-invoices');
    Route::get('/packing-list/{id}/container-list', [PackingListController::class, 'containerList'])->name('packing-list.container-list');
});

// shipment advise
Route::middleware($tab('export-shipment-advise'))->group(function () {
    Route::resource('shipment-advise', ShipmentAdviseController::class);
    Route::post('/get-shipment-advise', [ShipmentAdviseController::class, 'getList'])->name('get.shipment-advise');
    Route::get('/get-shipment-advise-related-data', [ShipmentAdviseController::class, 'getRelatedData'])->name('get.shipment-advise.related.data');
    Route::get('/get-shipment-advise-packing-lists', [ShipmentAdviseController::class, 'getPackingListsByExportOrder'])->name('get.shipment-advise.packing-lists');
});

// export soda field
Route::middleware($tab('export-sauda'))->group(function () {
    Route::resource('export-soda-field', ExportSodaFieldController::class)->except(['show']);
});
// show is also opened from Quotation
Route::middleware($shared)->group(function () {
    Route::resource('export-soda-field', ExportSodaFieldController::class)->only(['show']);
});
Route::middleware($tab('export-sauda'))->group(function () {
    Route::get('/export-soda-field/get-quotation-details/{id}', [ExportSodaFieldController::class, 'getQuotationDetails'])->name('exportsodafield.getquotation-details');
    Route::post('/get-export-soda-field', [ExportSodaFieldController::class, 'getExportSodaFieldTable'])->name('get.export-soda-field');
    Route::post('/export-soda-field/update-status/{id}', [ExportSodaFieldController::class, 'updateStatus'])->name('export-soda-field.update-status');
});

// document list
Route::middleware($perm('documentlist-list'))->group(function () {
    Route::resource('document-list', DocumentListController::class);
    Route::post('/get-document-list', [DocumentListController::class, 'getList'])->name('get.document-list');
});

// export order addendum
Route::middleware($tab('export-order-addendum'))->group(function () {
    Route::resource('export-order-addendum', ExportOrderAddendumController::class);
    Route::post('/get-export-order-addendum', [ExportOrderAddendumController::class, 'getList'])->name('export-order-addendum.getList');
});

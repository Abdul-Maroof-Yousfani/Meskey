<?php 

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Sales\DeliveryChallanController;
use App\Http\Controllers\Sales\DeliveryOrderController;
use App\Http\Controllers\Sales\FirstWeighBridgeController;
use App\Http\Controllers\Sales\LoadingProgramController;
use App\Http\Controllers\Sales\LogisticsBillController;
use App\Http\Controllers\Sales\SecondWeighBridgeController;
use App\Http\Controllers\Sales\ReceivingRequestController;
use App\Http\Controllers\Sales\SaleOrderController;
use App\Http\Controllers\Sales\PreSaleInspectionController;
use App\Http\Controllers\Sales\DekhConfirmationController;
use App\Http\Controllers\Sales\SalesInquiryController;
use App\Http\Controllers\Sales\SalesInvoiceController;
use App\Http\Controllers\Sales\SalesReturnController;
use App\Http\Controllers\Sales\PaymentIntimationController;


Route::name("sales.")->group(function () {
    Route::resource("pre-sale-inspection", PreSaleInspectionController::class);
    Route::post("get-pre-sale-inspection", [PreSaleInspectionController::class, "getList"])->name("get.pre-sale-inspection.list");
    Route::get("pre-sale-inspection/{pre_sale_inspection}/view", [PreSaleInspectionController::class, "view"])->name("pre-sale-inspection.view");
    Route::get("/get/pre-sale-inspection-number", [PreSaleInspectionController::class, "getNumber"])->name("get.pre-sale-inspection-number");
    Route::get("/get/pre-sale-inspection-data/{id}", [PreSaleInspectionController::class, "getInspectionData"])->name("get.pre-sale-inspection-data");

    // Dekh Confirmation Routes
    Route::get("dekh-confirmation", [DekhConfirmationController::class, "index"])->name("dekh-confirmation.index");
    Route::post("get-dekh-confirmation", [DekhConfirmationController::class, "getList"])->name("get.dekh-confirmation.list");
    Route::get("dekh-confirmation/{id}/view", [DekhConfirmationController::class, "view"])->name("dekh-confirmation.view");
    Route::post("dekh-confirmation/{id}/mark-complete", [DekhConfirmationController::class, "markComplete"])->name("dekh-confirmation.mark-complete");
    Route::post("dekh-confirmation/{id}/save-vehicle", [DekhConfirmationController::class, "saveVehicle"])->name("dekh-confirmation.save-vehicle");

    Route::resource("sales-inquiry", SalesInquiryController::class);
    Route::post("get-sales-inquiry", [SalesInquiryController::class, "getList"])->name("get.sales-inquiry.list");
    Route::get("sales-inquiry/{sales_inquiry}/view", [SalesInquiryController::class, "view"])->name("sales-inquiry.view");
    Route::get("/get/sales-number",  [SalesInquiryController::class, "getNumber"])->name("get.sales-number");
    Route::get("/get-customer-locations", [SalesInquiryController::class, "getCustomerLocations"])->name("get-customer-locations");
    
    Route::get("/get-sale-inquiry-data-items", [SaleOrderController::class, "get_inquiry_data"])->name("get-sale-inquiry-data");
    Route::get("/get-sale-inquiries-against-customer", [SaleOrderController::class, "get_inquiries"])->name("get-sale-inquiries-against-customer");
    Route::resource("sale-order", SaleOrderController::class);
    Route::get("/sales-order/{id}/view", [SaleOrderController::class, "view"])->name("sale-order.view");
    Route::get("/sales-order/{id}/do-stats", [SaleOrderController::class, "getDoStats"])->name("sale-order.do-stats");
    Route::get("/sales-order/{id}/audit-logs", [\App\Http\Controllers\AuditLogController::class, "showModal"])->defaults('modelType', 'sale-order')->name("sale-order.audit-logs");
    Route::post("get-sale-orders", [SaleOrderController::class, "getList"])->name("get.sales-order.list");
    Route::get("/get/so-no", [SaleOrderController::class, "getNumber"])->name("get.sales-order.getnumber");
    Route::get("/get-unallocated-receipt-vouchers", [SaleOrderController::class, "getUnallocatedReceiptVouchers"])->name("get-unallocated-receipt-vouchers");

    Route::resource("payment-intimation", PaymentIntimationController::class);
    Route::post("get-payment-intimations", [PaymentIntimationController::class, "getList"])->name("get.payment-intimation.list");
    Route::get("get-customer-sale-orders", [PaymentIntimationController::class, "getSaleOrders"])->name("get-customer-sale-orders");


    Route::resource("delivery-order", DeliveryOrderController::class);
    Route::post("get-delivery-order", [DeliveryOrderController::class, "getList"])->name("get.delivery-order.list");
    Route::get("/get/Do-no", [DeliveryOrderController::class, "getNumber"])->name("get.delivery-order.getnumber");
    Route::get("/get-so-against-customer", [DeliveryOrderController::class, "getSo"])->name("get.delivery-order.getSoAgainstCustomer");
    Route::get("/get-so-items-against-so", [DeliveryOrderController::class, "get_so_items"])->name("get.delivery-order.getSoItems");
    Route::get("/get-rv-against-so-no", [DeliveryOrderController::class, "get_receipt_vouchers"])->name("get.delivery-order.getRvAgainstSo");
    Route::get("/get-jv-against-customer", [DeliveryOrderController::class, "get_journal_vouchers"])->name("get.delivery-order.getJvAgainstCustomer");
    Route::get("/get-so-loading-programs", [DeliveryOrderController::class, "getSoLoadingPrograms"])->name("get.delivery-order.soLoadingPrograms");
    Route::get("/get-so-details", [DeliveryOrderController::class, "getDetails"])->name("get.delivery-order.details");
    Route::get("/delivery-order/{id}/view", [DeliveryOrderController::class, "view"])->name("get.delivery-order.view");
    Route::get("/delivery-order/{id}/stats", [DeliveryOrderController::class, "getStats"])->name("delivery-order.stats");
    Route::get("/delivery-order/{id}/audit-logs", [\App\Http\Controllers\AuditLogController::class, "showModal"])->defaults('modelType', 'delivery-order')->name("delivery-order.audit-logs");
    Route::get("/get-arrival-locations-against-company-location", [DeliveryOrderController::class, "get_arrivals"])->name("get.arrival-locations");
    Route::get("/get-storage-locations-against-arrival-location", [DeliveryOrderController::class, "get_storages"])->name("get.storage-locations");
    Route::get("/get-delivery-order-balance-balance-against-second-weighbridge", [DeliveryOrderController::class, "get_balance_against_second_weighbridge"])->name("balance-against-second-weighbridge");

    Route::resource("delivery-challan", DeliveryChallanController::class);
    Route::post("get-delivery-challan", [DeliveryChallanController::class, "getList"])->name("get.delivery-challan.list");
    Route::get("/get/dc-no", [DeliveryChallanController::class, "getNumber"])->name("get.delivery-challan.getNumber");
    Route::get("get-do-against-customer", [DeliveryChallanController::class, "get_delivery_orders"])->name("get.delivery-challan.get-do");
    Route::get("/get-delivery-order-items",  [DeliveryChallanController::class, "getItems"])->name("get.delivery-challan.get-items");
    Route::get("/get-delivery-challan-tickets", [DeliveryChallanController::class, "getTickets"])->name("delivery-challan.get-tickets");
    Route::get("/get-items-against-tickets", [DeliveryChallanController::class, "getItemsByTickets"])->name("delivery-challan.get-ticket-items");
    Route::get("/delivery-challan/{delivery_challan}/view", [DeliveryChallanController::class, "view"])->name("get.delivery-challan.view");
    Route::get("/delivery-challan/{delivery_challan}/gate-pass", [DeliveryChallanController::class, "gatePass"])->name("delivery-challan.gate-pass");
    Route::get("/get-tickets-with-dispatch-qc", [DeliveryChallanController::class, "getTicketsWithDispatchQc"])->name("delivery-challan.get-tickets-with-dispatch-qc");
    Route::get("/get-ticket-data-for-dc", [DeliveryChallanController::class, "getTicketDataForDC"])->name("delivery-challan.get-ticket-data");
    Route::get("/delivery-challan/{id}/audit-logs", [\App\Http\Controllers\AuditLogController::class, "showModal"])->defaults('modelType', 'delivery-challan')->name("delivery-challan.audit-logs");


    Route::resource("first-weighbridge", FirstWeighBridgeController::class);
    Route::post("get-first-weighbridge", [FirstWeighBridgeController::class, "getList"])->name("get.first-weighbridge");
    Route::get('/get-first-weighbridge-related-data', [FirstWeighBridgeController::class, 'getFirstWeighbridgeRelatedData'])->name('getFirstWeighbridgeRelatedData');
    Route::get('/get-delivery-orders-by-sale-order', [FirstWeighBridgeController::class, 'getDeliveryOrdersBySaleOrder'])->name('getDeliveryOrdersBySaleOrder');
    Route::get('/get-weighbridge-amount', [FirstWeighBridgeController::class, 'getWeighbridgeAmount'])->name('getWeighbridgeAmount');

    Route::resource("second-weighbridge", SecondWeighBridgeController::class);
    Route::post("get-second-weighbridge", [SecondWeighBridgeController::class, "getList"])->name("get.second-weighbridge");
    Route::get('/get-second-weighbridge-related-data', [SecondWeighBridgeController::class, 'getSecondWeighbridgeRelatedData'])->name('getSecondWeighbridgeRelatedData');
    Route::get('/get-delivery-orders-by-sale-order-second', [SecondWeighBridgeController::class, 'getDeliveryOrdersBySaleOrder'])->name('getDeliveryOrdersBySaleOrderSecond');

    Route::resource("loading-program", LoadingProgramController::class);
    Route::post("loading-program/ticket/{item}/confirm-qc-reject", [LoadingProgramController::class, "confirmQcReject"])->name("loading-program.confirm-qc-reject");
    Route::post("get-loading-program", [LoadingProgramController::class, "getList"])->name("get.loading-program");
    Route::get('/get-sale-order-related-data', [LoadingProgramController::class, 'getSaleOrderRelatedData'])->name('getSaleOrderRelatedData');
    Route::get('/get-delivery-orders-by-sale-order-loading', [LoadingProgramController::class, 'getDeliveryOrdersBySaleOrder'])->name('getDeliveryOrdersBySaleOrderLoading');
    Route::get('/get-delivery-orders-by-sale-order-loading-edit', [LoadingProgramController::class, 'getDeliveryOrdersBySaleOrderEdit'])->name('getDeliveryOrdersBySaleOrderLoadingEdit');
    Route::get('/fetch-sale-orders-by-location', [LoadingProgramController::class, 'fetchSaleOrdersByLocation'])->name('fetchSaleOrdersByLocation');
    Route::get("/get-do-qty", [LoadingProgramController::class, "getDo"])->name("getDoQty");
    Route::get("/get-sale-order-locations", [LoadingProgramController::class, 'getLocations'])->name("so.locations");
    
    // Receiving Request Routes
    Route::resource("receiving-request", ReceivingRequestController::class)->only(['index', 'edit', 'update']);
    Route::post("get-receiving-request", [ReceivingRequestController::class, "getList"])->name("get.receiving-request.list");
    Route::get("/receiving-request/{id}/view", [ReceivingRequestController::class, "view"])->name("receiving-request.view");
    Route::get("/receiving-request/{id}/audit-logs", [\App\Http\Controllers\AuditLogController::class, "showModal"])->defaults('modelType', 'receiving-request')->name("receiving-request.audit-logs");

    // Logistics Bill Routes
    Route::resource("logistics-bill", LogisticsBillController::class)->only(['index', 'edit', 'update']);
    Route::post("get-logistics-bill", [LogisticsBillController::class, "getList"])->name("get.logistics-bill.list");
    Route::get("/logistics-bill/{id}/view", [LogisticsBillController::class, "view"])->name("logistics-bill.view");

    // Sales Invoice Routes
    Route::resource("sales-invoice", SalesInvoiceController::class);
    Route::post("get-sales-invoice", [SalesInvoiceController::class, "getList"])->name("get.sales-invoice.list");
    Route::get("/get/si-no", [SalesInvoiceController::class, "getNumber"])->name("get.sales-invoice.getNumber");
    Route::get("get-dc-for-invoice", [SalesInvoiceController::class, "get_delivery_challans"])->name("get.sales-invoice.get-dc");
    Route::get("/get-sales-invoice-items", [SalesInvoiceController::class, "getItems"])->name("get.sales-invoice.get-items");
    Route::get("/sales-invoice/{sales_invoice}/view", [SalesInvoiceController::class, "view"])->name("get.sales-invoice.view");

    Route::resource("sales-return", SalesReturnController::class);
    Route::get("/get/sale-invoices", [SalesReturnController::class, "get_sale_invoices"])->name("get.invoice-numbers");
    Route::get("/get/sale-invoice-items", [SalesReturnController::class, "getitems"])->name("get.invoice-items");
    Route::get("/get/sr-no", [SalesReturnController::class, "getNumber"])->name("get.sales-return.getNumber");
    Route::post("get-sale-returns", [SalesReturnController::class, "getList"])->name("get.sales-return.list");
    Route::get("sales-return/{id}/view", [SalesReturnController::class, "view"])->name("sales-return.view");
    Route::get("sales-return/{id}/audit-logs", [\App\Http\Controllers\AuditLogController::class, "showModal"])->defaults('modelType', 'sales-return')->name("sales-return.audit-logs");
  
    Route::resource("sales-qc", \App\Http\Controllers\Sales\SalesQcController::class);
    Route::post("get-sales-qc", [\App\Http\Controllers\Sales\SalesQcController::class, "getList"])->name("get.sales-qc");
    Route::get('/get-ticket-related-data', [\App\Http\Controllers\Sales\SalesQcController::class, 'getTicketRelatedData'])->name('getTicketRelatedData');

    Route::resource("dispatch-qc", \App\Http\Controllers\Sales\DispatchQCController::class);
    Route::get('/get-dispatch-qc-ticket-data', [\App\Http\Controllers\Sales\DispatchQCController::class, 'getTicketRelatedData'])->name('getDispatchQcTicketData');
    Route::post("get-dispatch-qc", [\App\Http\Controllers\Sales\DispatchQCController::class, "getList"])->name("get.dispatch-qc");
    Route::get("/dispatch-qc/{id}/gate-out", [\App\Http\Controllers\Sales\DispatchQCController::class, "get_gate_out"])->name("get.dispatch-qc.gate-out");

    Route::resource("logistics", \App\Http\Controllers\Sales\LogisticsController::class);
    Route::post("get-logistics", [\App\Http\Controllers\Sales\LogisticsController::class, "getList"])->name("get.logistics.list");
    Route::get("logistics/get-order-details/{id}", [\App\Http\Controllers\Sales\LogisticsController::class, "getOrderDetails"])->name("logistics.getOrderDetails");
    Route::get("logistics/{id}/audit-logs", [\App\Http\Controllers\AuditLogController::class, "showModal"])->defaults('modelType', 'logistics')->name("logistics.audit-logs");
    Route::get("/get-logistics-so-against-customer", [\App\Http\Controllers\Sales\LogisticsController::class, "getSo"])->name("get.logistics.getSoAgainstCustomer");

    Route::resource("loading-slip", \App\Http\Controllers\Sales\LoadingSlipController::class);
    Route::post("get-loading-slip", [\App\Http\Controllers\Sales\LoadingSlipController::class, "getList"])->name("get.loading-slip");
    Route::get('/get-loading-slip-ticket-data', [\App\Http\Controllers\Sales\LoadingSlipController::class, 'getTicketRelatedData'])->name('getLoadingSlipTicketData');
    Route::get("/loading-slip/{id}/print", [\App\Http\Controllers\Sales\LoadingSlipController::class, "print"])->name("loading-slip.print");

    Route::get("/get-so-locations", [LoadingProgramController::class, "getLocationsOfSaleOrder"])->name("get.locations");

});

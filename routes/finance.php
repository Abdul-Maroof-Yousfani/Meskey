<?php

use App\Http\Controllers\Finance\ForwardBookingController;
use App\Http\Controllers\Finance\ForwardBookingRealizationController;
use App\Http\Controllers\Finance\PaymentVoucherController;
use App\Http\Controllers\Finance\JournalVoucherController;
use App\Http\Controllers\Finance\ReceiptVoucherController;
use Illuminate\Support\Facades\Route;

// Edited text of printed letters (print-letter layout, any module listed in config letterhead.editable_types)
Route::post('letter-text', [\App\Http\Controllers\LetterTextController::class, 'save'])->name('letter-text.save');
Route::delete('letter-text', [\App\Http\Controllers\LetterTextController::class, 'reset'])->name('letter-text.reset');

// Forward Booking
Route::prefix('forward-booking')->name('forward-booking.')->group(function () {
    // Booking Form
    Route::get('/', [ForwardBookingController::class, 'index'])->name('index');
    Route::post('list', [ForwardBookingController::class, 'getList'])->name('list');
    Route::post('generate-booking-no', [ForwardBookingController::class, 'generateBookingNo'])->name('generate-booking-no');
    Route::get('booking-modal/{mode}/{id?}', [ForwardBookingController::class, 'modal'])->whereIn('mode', ['create', 'edit'])->name('booking-modal');
    Route::post('booking', [ForwardBookingController::class, 'store'])->name('store');
    Route::put('booking/{id}', [ForwardBookingController::class, 'update'])->name('update');
    Route::get('booking/{id}/delete-info', [ForwardBookingController::class, 'deleteInfo'])->name('delete-info');
    Route::delete('booking/{id}', [ForwardBookingController::class, 'destroy'])->name('destroy');
    Route::get('booking-letter/{id}', [ForwardBookingController::class, 'letter'])->name('booking-letter');
    Route::get('booking-view/{id}', [ForwardBookingController::class, 'show'])->name('show');
    Route::get('close-out-modal/{id}', [ForwardBookingController::class, 'closeOutModal'])->name('close-out-modal');
    Route::post('close-out/{id}', [ForwardBookingController::class, 'closeOut'])->name('close-out');
    Route::get('close-out-letter/{id}', [ForwardBookingController::class, 'closeOutLetter'])->name('close-out-letter');
    Route::get('close-out-voucher/{id}', [ForwardBookingController::class, 'closeOutVoucherModal'])->name('close-out-voucher');
    Route::post('close-out-voucher/{id}', [ForwardBookingController::class, 'postCloseOutVoucher'])->name('close-out-voucher.post');
    Route::delete('close-out-voucher/{id}', [ForwardBookingController::class, 'reverseCloseOutVoucher'])->name('close-out-voucher.reverse');

    // Booking Realization
    Route::get('realization', [ForwardBookingRealizationController::class, 'index'])->name('realization.index');
    Route::post('realization/list', [ForwardBookingRealizationController::class, 'getList'])->name('realization.list');
    Route::get('realization-modal/{mode}/{id?}', [ForwardBookingRealizationController::class, 'modal'])->whereIn('mode', ['create', 'edit'])->name('realization-modal');
    Route::post('realization', [ForwardBookingRealizationController::class, 'store'])->name('realization.store');
    Route::put('realization/{id}', [ForwardBookingRealizationController::class, 'update'])->name('realization.update');
    Route::delete('realization/{id}', [ForwardBookingRealizationController::class, 'destroy'])->name('realization.destroy');
    Route::get('realization-letter/{id}', [ForwardBookingRealizationController::class, 'letter'])->name('realization-letter');
    Route::get('realization-view/{id}', [ForwardBookingRealizationController::class, 'show'])->name('realization.show');
});

// Loan setup: loan types
Route::resource('loan-type', \App\Http\Controllers\Finance\LoanTypeController::class);
Route::post('get-loan-type', [\App\Http\Controllers\Finance\LoanTypeController::class, 'getList'])->name('get.loan-type');

// Loan setup: bank loan limits
Route::resource('bank-loan-limit', \App\Http\Controllers\Finance\BankLoanLimitController::class);
Route::post('get-bank-loan-limit', [\App\Http\Controllers\Finance\BankLoanLimitController::class, 'getList'])->name('get.bank-loan-limit');

// Loan request letters
Route::resource('loan-request', \App\Http\Controllers\Finance\LoanRequestController::class);
Route::post('get-loan-request', [\App\Http\Controllers\Finance\LoanRequestController::class, 'getList'])->name('get.loan-request');

// Loan disbursements
Route::resource('loan-disbursement', \App\Http\Controllers\Finance\LoanSettlementController::class);
Route::post('loan-disbursement/{id}/receipt-voucher', [\App\Http\Controllers\Finance\LoanSettlementController::class, 'createReceiptVoucher'])->name('loan-disbursement.receipt-voucher');
Route::get('loan-disbursement/{id}/payoff', [\App\Http\Controllers\Finance\LoanSettlementController::class, 'payoff'])->whereNumber('id')->name('loan-disbursement.payoff');
Route::post('get-loan-disbursement', [\App\Http\Controllers\Finance\LoanSettlementController::class, 'getList'])->name('get.loan-disbursement');

// Loan settlement payments (menu: Loan > Settlement)
Route::post('loan-repayment/preview', [\App\Http\Controllers\Finance\LoanRepaymentController::class, 'preview'])->name('loan-repayment.preview');
Route::post('loan-repayment/{id}/payment-voucher', [\App\Http\Controllers\Finance\LoanRepaymentController::class, 'createPaymentVoucher'])->name('loan-repayment.payment-voucher');
Route::resource('loan-repayment', \App\Http\Controllers\Finance\LoanRepaymentController::class);
Route::post('get-loan-repayment', [\App\Http\Controllers\Finance\LoanRepaymentController::class, 'getList'])->name('get.loan-repayment');

// Loan > SBP Documentation: documents against fully settled disbursements
Route::get('loan-document', [\App\Http\Controllers\Finance\LoanDocumentController::class, 'index'])->name('loan-document.index');
Route::post('get-loan-document', [\App\Http\Controllers\Finance\LoanDocumentController::class, 'getList'])->name('get.loan-document');
Route::get('loan-document/{disbursement}', [\App\Http\Controllers\Finance\LoanDocumentController::class, 'show'])->whereNumber('disbursement')->name('loan-document.show');
Route::post('loan-document/{disbursement}', [\App\Http\Controllers\Finance\LoanDocumentController::class, 'store'])->whereNumber('disbursement')->name('loan-document.store');
Route::post('loan-document/{disbursement}/close', [\App\Http\Controllers\Finance\LoanDocumentController::class, 'close'])->whereNumber('disbursement')->name('loan-document.close');
Route::delete('loan-document/file/{document}', [\App\Http\Controllers\Finance\LoanDocumentController::class, 'destroy'])->whereNumber('document')->name('loan-document.destroy');

// Insurance setup: insurance types, insurance companies, asset setup (market values)
Route::resource('insurance-type', \App\Http\Controllers\Finance\InsuranceTypeController::class);
Route::post('get-insurance-type', [\App\Http\Controllers\Finance\InsuranceTypeController::class, 'getList'])->name('get.insurance-type');
Route::resource('insurance-company', \App\Http\Controllers\Finance\InsuranceCompanyController::class);
Route::post('get-insurance-company', [\App\Http\Controllers\Finance\InsuranceCompanyController::class, 'getList'])->name('get.insurance-company');
Route::resource('insurance-asset', \App\Http\Controllers\Finance\InsuranceAssetController::class);
Route::post('get-insurance-asset', [\App\Http\Controllers\Finance\InsuranceAssetController::class, 'getList'])->name('get.insurance-asset');

// Insurance requests (a policy is created from a request); renewal makes a new request
Route::get('insurance-request/renew/{policy}', [\App\Http\Controllers\Finance\InsuranceRequestController::class, 'renew'])->whereNumber('policy')->name('insurance-request.renew');
Route::resource('insurance-request', \App\Http\Controllers\Finance\InsuranceRequestController::class);
Route::post('get-insurance-request', [\App\Http\Controllers\Finance\InsuranceRequestController::class, 'getList'])->name('get.insurance-request');

// Insurance policies and claims
Route::resource('insurance-policy', \App\Http\Controllers\Finance\InsurancePolicyController::class);
Route::post('get-insurance-policy', [\App\Http\Controllers\Finance\InsurancePolicyController::class, 'getList'])->name('get.insurance-policy');
Route::resource('insurance-claim', \App\Http\Controllers\Finance\InsuranceClaimController::class);
Route::post('get-insurance-claim', [\App\Http\Controllers\Finance\InsuranceClaimController::class, 'getList'])->name('get.insurance-claim');

Route::prefix('payment-voucher')->group(function () {
    Route::get('approvals/{id}', [PaymentVoucherController::class, 'manageApprovals'])->name('payment-voucher.approvals');
    Route::post('generate-pv-number', [PaymentVoucherController::class, 'generatePvNumber'])->name('payment-voucher.generate-pv-number');
    Route::get('payment-requests/{purchaseOrderId}', [PaymentVoucherController::class, 'getPaymentRequests'])->name('payment-voucher.payment-requests');
    Route::get('account-payment-requests/{accountId}', [PaymentVoucherController::class, 'getAccountPaymentRequests'])->name('payment-voucher.account-payment-requests');
    Route::get('purchase-bills/{supplierId}', [PaymentVoucherController::class, 'getPurchaseBills'])->name('payment-voucher.purchase-bills');
});

Route::resource('payment-voucher', PaymentVoucherController::class);
Route::get('payment-voucher/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'payment-voucher')->name('payment-voucher.audit-logs');

Route::post("payment-voucher/bill/create", [PaymentVoucherController::class, "storeBill"])->name("payment-voucher.bill-store");
Route::get("bill-payment-voucher/{id}/edit", [PaymentVoucherController::class, "editPaymentVoucher"])->name("payment-voucher.bill-edit");
Route::put("bill-payment-voucher/{id}/edit", [PaymentVoucherController::class, "updateBillPaymentVoucher"])->name("payment-voucher.bill-update");
Route::post('get-payment-voucher', [PaymentVoucherController::class, 'getList'])->name('get.payment-vouchers');

// Direct Payment Voucher
Route::get("/direct-payment-voucher", [PaymentVoucherController::class, "directPaymentVoucher"])->name("direct.payment-voucher");
Route::post("/direct-payment-voucher/store", [PaymentVoucherController::class, "direct_payment_voucher_store"])->name("direct.payment-voucher.store");
Route::get("/bill-payment-voucher", [PaymentVoucherController::class, "billPaymentVoucher"])->name("bill.payment-voucher");
// In routes/web.php or your finance routes file
Route::post('/payment-voucher/generate-pv-number', [PaymentVoucherController::class, 'generatePvNumber'])
    ->name('payment-voucher.generate-pv-number');

Route::get("/direct-payment-voucher/{payment_voucher}/edit", [PaymentVoucherController::class, "edit_direct"])->name("direct.payment-voucher.edit");
Route::put("/direct-payment-voucher/{payment_voucher}", [PaymentVoucherController::class, "update_direct"])->name("direct.payment-voucher.update");

// Direct Payment Voucher For Sale (Tab 2)
Route::prefix('direct-payment-voucher')->group(function () {
    Route::get('customer-advances/{accountId}', [PaymentVoucherController::class, 'getCustomerExcessAdvances'])->name('direct.payment-voucher.customer-advances');
    Route::get('customer-jvs/{accountId}', [PaymentVoucherController::class, 'getCustomerJournalVouchers'])->name('direct.payment-voucher.customer-jvs');
    Route::get('customer-banks/{accountId}', [PaymentVoucherController::class, 'getCustomerBankAccounts'])->name('direct.payment-voucher.customer-banks');
    Route::get('customer-sos/{accountId}', [PaymentVoucherController::class, 'getCustomerSalesOrders'])->name('direct.payment-voucher.customer-sos');
    Route::get('so-dos/{soId}', [PaymentVoucherController::class, 'getSoDeliveryOrders'])->name('direct.payment-voucher.so-dos');
    Route::get('do-stats/{doId}', [PaymentVoucherController::class, 'getDoStatsForPayment'])->name('direct.payment-voucher.do-stats');
    Route::post('sale/store', [PaymentVoucherController::class, 'direct_payment_voucher_sale_store'])->name('direct.payment-voucher-sale.store');
    Route::put('sale/{payment_voucher}', [PaymentVoucherController::class, 'update_direct_sale'])->name('direct.payment-voucher-sale.update');
});

Route::prefix('receipt-voucher')->group(function () {
    Route::post('generate-rv-number', [ReceiptVoucherController::class, 'generateRvNumber'])->name('receipt-voucher.generate-rv-number');
    Route::post('reference-details', [ReceiptVoucherController::class, 'getReferenceDetails'])->name('receipt-voucher.reference-details');
    Route::get("/get/documents-for-rv", [ReceiptVoucherController::class, "getDocumentsForRv"])->name("receipt.voucher.get-documents");
    Route::get('generate-advance-number', [ReceiptVoucherController::class, 'generateAdvanceNumber'])->name('receipt-voucher.generate-advance-number');
    Route::post('get-customer-advances', [ReceiptVoucherController::class, 'getCustomerAdvances'])->name('receipt-voucher.get-customer-advances');
});
Route::resource('receipt-voucher', ReceiptVoucherController::class);
Route::get('receipt-voucher/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'receipt-voucher')->name('receipt-voucher.audit-logs');
Route::get("/direct-receipt-voucher", [ReceiptVoucherController::class, "directReceiptVoucher"])->name("direct.receipt-voucher");
Route::post("/direct-receipt-voucher/store", [ReceiptVoucherController::class, "direct_receipt_voucher"])->name("direct.receipt-voucher.store");
Route::post('get-receipt-voucher', [ReceiptVoucherController::class, 'getList'])->name('get.receipt-vouchers');
Route::post("/receipt-voucher/get-row", [ReceiptVoucherController::class, "getitems"])->name("receipt-voucher.get.rows");
// Add these routes to your web.php or relevant route file
Route::get("/direct-receipt-voucher/{receipt_voucher}/edit", [ReceiptVoucherController::class, "edit_direct"])->name("direct.receipt-voucher.edit");
Route::put("/direct-receipt-voucher/{receipt_voucher}", [ReceiptVoucherController::class, "update_direct"])->name("direct.receipt-voucher.update");

Route::prefix('journal-voucher')->group(function () {
    Route::post('generate-jv-number', [JournalVoucherController::class, 'generateJvNumber'])->name('journal-voucher.generate-jv-number');
    Route::get('get-account-related-data', [JournalVoucherController::class, 'getAccountRelatedData'])->name('journal-voucher.get-account-related-data');
    Route::get('so-dos/{soId}', [JournalVoucherController::class, 'getSoDeliveryOrders'])->name('journal-voucher.so-dos');
    Route::match(['get', 'post'], 'check-grn-limit', [JournalVoucherController::class, 'checkGrnLimit'])->name('journal-voucher.check-grn-limit');
    Route::post('{id}/approve', [JournalVoucherController::class, 'approve'])->name('journal-voucher.approve');
    Route::post('{id}/reject', [JournalVoucherController::class, 'reject'])->name('journal-voucher.reject');
});

Route::resource('journal-voucher', JournalVoucherController::class);
Route::get('journal-voucher/{id}/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'showModal'])->defaults('modelType', 'journal-voucher')->name('journal-voucher.audit-logs');
Route::post('get-journal-voucher', [JournalVoucherController::class, 'getList'])->name('get.journal-vouchers');


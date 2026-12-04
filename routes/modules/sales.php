<?php

use App\Http\Controllers\Sales\DeliveryChallanController;
use App\Http\Controllers\Sales\InvoiceController;
use App\Http\Controllers\Sales\ProformaInvoiceController;
use App\Http\Controllers\Sales\QuotationController;
use App\Http\Controllers\Sales\RegionBrandPolicyController;
use App\Http\Controllers\Sales\WarrantyStatusController;
use Illuminate\Support\Facades\Route;

Route::prefix('invoices')->name('invoices.')->middleware('role_or_permission:super-admin|invoices.view|invoices.create|invoices.edit|sales.view|sales.create|sales.edit|sales.manage')->group(function () {
    Route::get('/', [InvoiceController::class, 'index'])->name('index');
    Route::get('/create', [InvoiceController::class, 'create'])->name('create');
    Route::post('/', [InvoiceController::class, 'store'])->name('store');
    Route::post('/draft', [InvoiceController::class, 'saveDraft'])->name('draft.save');
    Route::post('/salespersons/quick-add', [InvoiceController::class, 'quickAddSalesperson'])->name('salespersons.quick-add');
    Route::get('/customers/{customer}/sales-orders', [InvoiceController::class, 'customerSalesOrders'])->name('customer-sales-orders');
    Route::get('/sales-orders/{order}/data', [InvoiceController::class, 'salesOrderData'])->name('sales-order-data');
    Route::get('/{invoice}/pdf', [InvoiceController::class, 'pdf'])->name('pdf');
    Route::get('/{invoice}/preview', [InvoiceController::class, 'preview'])->name('preview');
    Route::get('/{invoice}/export/{format}', [InvoiceController::class, 'export'])->name('export');
    Route::get('/{invoice}/e-invoice-preview', [InvoiceController::class, 'eInvoicePreview'])->name('e-invoice.preview');
    Route::get('/{invoice}/e-invoice', [InvoiceController::class, 'eInvoiceDocument'])->name('e-invoice.document');
    Route::get('/{invoice}/eway', [InvoiceController::class, 'eWayBillDocument'])->name('eway.document');
    Route::get('/{invoice}/e-way-bill', [InvoiceController::class, 'eWayBillDocument'])->name('e-way-bill');
    Route::get('/{invoice}/packing-slip', [InvoiceController::class, 'packingSlip'])->name('packing-slip');
    Route::post('/{invoice}/e-invoice', [InvoiceController::class, 'generateEInvoice'])->name('e-invoice');
    Route::post('/{invoice}/e-invoice/generate', [InvoiceController::class, 'generateEInvoice'])->name('e-invoice.generate');
    Route::post('/{invoice}/e-invoice/cancel', [InvoiceController::class, 'cancelEInvoice'])->name('e-invoice.cancel');
    Route::post('/{invoice}/eway', [InvoiceController::class, 'generateEway'])->name('eway');
    Route::post('/{invoice}/eway/generate', [InvoiceController::class, 'generateEway'])->name('eway.generate');
    Route::post('/{invoice}/eway/cancel', [InvoiceController::class, 'cancelEway'])->name('eway.cancel');
    Route::post('/{invoice}/eway/update-vehicle', [InvoiceController::class, 'updateEwayVehicle'])->name('eway.update-vehicle');
    Route::get('/{invoice}/edit', [InvoiceController::class, 'edit'])->name('edit');
    Route::put('/{invoice}', [InvoiceController::class, 'update'])->name('update');
    Route::post('/{invoice}/cancel', [InvoiceController::class, 'cancel'])->name('cancel');
    Route::get('/{invoice}', [InvoiceController::class, 'show'])->name('show');
});

Route::prefix('proforma-invoices')->name('proforma-invoices.')->middleware('role_or_permission:super-admin|invoices.view|invoices.create|invoices.edit|sales.view|sales.create|sales.edit|sales.manage')->group(function () {
    Route::get('/', [ProformaInvoiceController::class, 'index'])->name('index');
    Route::get('/create', [ProformaInvoiceController::class, 'create'])->name('create');
    Route::post('/', [ProformaInvoiceController::class, 'store'])->name('store');
    Route::get('/{proformaInvoice}/preview', [ProformaInvoiceController::class, 'preview'])->name('preview');
    Route::get('/{proformaInvoice}/pdf', [ProformaInvoiceController::class, 'pdf'])->name('pdf');
    Route::get('/{proformaInvoice}/edit', [ProformaInvoiceController::class, 'edit'])->name('edit');
    Route::put('/{proformaInvoice}', [ProformaInvoiceController::class, 'update'])->name('update');
    Route::delete('/{proformaInvoice}', [ProformaInvoiceController::class, 'destroy'])->name('destroy');
    Route::post('/{proformaInvoice}/issue', [ProformaInvoiceController::class, 'issue'])->name('issue');
    Route::post('/{proformaInvoice}/cancel', [ProformaInvoiceController::class, 'cancel'])->name('cancel');
    Route::post('/{proformaInvoice}/convert', [ProformaInvoiceController::class, 'convert'])->name('convert');
    Route::get('/{proformaInvoice}', [ProformaInvoiceController::class, 'show'])->name('show');
});

Route::prefix('quotations')->name('quotations.')->middleware('role_or_permission:super-admin|quotations.view|quotations.create|quotations.edit|quotations.delete|quotations.manage|sales.view|sales.create|sales.edit|sales.delete|sales.manage')->group(function () {
    Route::get('/', [QuotationController::class, 'index'])->name('index');
    Route::get('/create', [QuotationController::class, 'create'])->name('create');
    Route::post('/', [QuotationController::class, 'store'])->name('store');
    Route::get('/{quotation}/preview', [QuotationController::class, 'preview'])->name('preview');
    Route::get('/{quotation}/export/{format}', [QuotationController::class, 'export'])->name('export');
    Route::get('/{quotation}/edit', [QuotationController::class, 'edit'])->name('edit');
    Route::put('/{quotation}', [QuotationController::class, 'update'])->name('update');
    Route::delete('/{quotation}', [QuotationController::class, 'destroy'])->name('destroy');
    Route::post('/{quotation}/send', [QuotationController::class, 'send'])->name('send');
    Route::post('/{quotation}/accept', [QuotationController::class, 'accept'])->name('accept');
    Route::get('/{quotation}', [QuotationController::class, 'show'])->name('show');
});

Route::prefix('region-policies')->name('region-policies.')->middleware('role_or_permission:super-admin|sales.manage|quotations.manage|masters.manage')->group(function () {
    Route::get('/', [RegionBrandPolicyController::class, 'index'])->name('index');
    Route::get('/create', [RegionBrandPolicyController::class, 'create'])->name('create');
    Route::post('/', [RegionBrandPolicyController::class, 'store'])->name('store');
    Route::post('/areas/quick-store', [RegionBrandPolicyController::class, 'quickStoreArea'])->name('areas.quick-store');
    Route::get('/{region_policy}/edit', [RegionBrandPolicyController::class, 'edit'])->name('edit');
    Route::put('/{region_policy}', [RegionBrandPolicyController::class, 'update'])->name('update');
    Route::delete('/{region_policy}', [RegionBrandPolicyController::class, 'destroy'])->name('destroy');
});

Route::prefix('delivery-challans')->name('delivery-challans.')->middleware('role_or_permission:super-admin|delivery-challans.view|delivery-challans.create|delivery-challans.edit|delivery-challans.manage|invoices.view|invoices.create|sales.view|sales.create|sales.edit|sales.manage|delivery.view|delivery.create|delivery.manage')->group(function () {
    Route::get('/', [DeliveryChallanController::class, 'index'])->name('index');
    Route::get('/create', [DeliveryChallanController::class, 'create'])->name('create');
    Route::post('/', [DeliveryChallanController::class, 'store'])->name('store');
    Route::post('/types/quick-store', [DeliveryChallanController::class, 'quickStoreType'])->name('types.quick-store');
    Route::post('/party-types/quick-store', [DeliveryChallanController::class, 'quickStorePartyType'])->name('party-types.quick-store');
    Route::get('/{deliveryChallan}', [DeliveryChallanController::class, 'show'])->name('show');
    Route::post('/{deliveryChallan}/dispatch', [DeliveryChallanController::class, 'dispatchChallan'])->name('dispatch');
    Route::post('/{deliveryChallan}/deliver', [DeliveryChallanController::class, 'deliver'])->name('deliver');
    Route::post('/{deliveryChallan}/cancel', [DeliveryChallanController::class, 'cancel'])->name('cancel');
});

Route::prefix('sales')->name('sales.')->middleware('role_or_permission:super-admin|warranty_status.view|warranty_status.search|warranty_status.manage|sales.view|invoices.view')->group(function () {
    Route::get('warranty-status', [WarrantyStatusController::class, 'index'])->name('warranty-status.index');
});

<?php

use App\Http\Controllers\Payment\ChequeController;
use App\Http\Controllers\Payment\CreditNoteController;
use App\Http\Controllers\Payment\OutstandingController;
use App\Http\Controllers\Payment\OverdueFollowupController;
use App\Http\Controllers\Payment\PaymentController;
use App\Http\Controllers\Payment\PaymentLinkController;
use App\Http\Controllers\Payment\ReceivableVoucherController;
use App\Http\Controllers\Payment\ReconciliationController;
use Illuminate\Support\Facades\Route;

Route::middleware(['role_or_permission:super-admin|payments.view|payments.create|payments.edit|payments.manage|payments.reconcile|tally.view|tally.manage|accounting.view', 'tally.workspace'])->group(function () {
    Route::prefix('receivables/vouchers')->name('receivables.vouchers.')->group(function () {
        Route::get('/{type}', [ReceivableVoucherController::class, 'index'])
            ->whereIn('type', ['receipt', 'payment', 'contra', 'journal'])
            ->name('index');
        Route::get('/{type}/create', [ReceivableVoucherController::class, 'create'])
            ->whereIn('type', ['receipt', 'payment', 'contra', 'journal'])
            ->name('create');
        Route::post('/{type}', [ReceivableVoucherController::class, 'store'])
            ->whereIn('type', ['receipt', 'payment', 'contra', 'journal'])
            ->name('store');
        Route::get('/{type}/{voucher}', [ReceivableVoucherController::class, 'show'])
            ->whereIn('type', ['receipt', 'payment', 'contra', 'journal'])
            ->name('show');
        Route::get('/{type}/{voucher}/edit', [ReceivableVoucherController::class, 'edit'])
            ->whereIn('type', ['receipt', 'payment', 'contra', 'journal'])
            ->name('edit');
        Route::put('/{type}/{voucher}', [ReceivableVoucherController::class, 'update'])
            ->whereIn('type', ['receipt', 'payment', 'contra', 'journal'])
            ->name('update');
        Route::delete('/{type}/{voucher}', [ReceivableVoucherController::class, 'destroy'])
            ->whereIn('type', ['receipt', 'payment', 'contra', 'journal'])
            ->name('destroy');
        Route::post('/{type}/{voucher}/cancel', [ReceivableVoucherController::class, 'cancel'])
            ->whereIn('type', ['receipt', 'payment', 'contra', 'journal'])
            ->name('cancel');
    });
});

Route::middleware('role_or_permission:super-admin|payments.view|payments.create|payments.edit|payments.manage|payments.reconcile')->group(function () {
    Route::prefix('payments')->name('payments.')->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');
        Route::get('/create', [PaymentController::class, 'create'])->name('create');
        Route::post('/', [PaymentController::class, 'store'])->name('store');
        Route::get('/outstanding', [OutstandingController::class, 'index'])->name('outstanding');
        Route::get('/{payment}/edit', [PaymentController::class, 'edit'])->name('edit');
        Route::put('/{payment}', [PaymentController::class, 'update'])->name('update');
        Route::delete('/{payment}', [PaymentController::class, 'destroy'])->name('destroy');
        Route::get('/{payment}', [PaymentController::class, 'show'])->name('show');
    });

    Route::get('/reconciliation', [ReconciliationController::class, 'index'])->name('reconciliation.index');
    Route::get('/outstanding', [OutstandingController::class, 'index'])->name('outstanding.index');

    Route::get('/overdue-followups', [OverdueFollowupController::class, 'index'])->name('overdue-followups.index');
    Route::get('/overdue-followups/{followup}', [OverdueFollowupController::class, 'show'])->name('overdue-followups.show');
    Route::post('/overdue-followups/{followup}/entries', [OverdueFollowupController::class, 'storeEntry'])->name('overdue-followups.entries.store');
});

Route::prefix('cheques')->name('cheques.')->middleware('role_or_permission:super-admin|cheques.view|cheques.create|cheques.edit|cheques.manage|payments.view|payments.manage')->group(function () {
    Route::get('/', [ChequeController::class, 'index'])->name('index');
    Route::get('/export', [ChequeController::class, 'index'])->name('export');
    Route::get('/create', [ChequeController::class, 'create'])->name('create');
    Route::post('/', [ChequeController::class, 'store'])->name('store');
    Route::get('/{cheque}', [ChequeController::class, 'show'])->name('show');
    Route::post('/{cheque}/deposit', [ChequeController::class, 'deposit'])->name('deposit');
    Route::post('/{cheque}/clear', [ChequeController::class, 'clear'])->name('clear');
    Route::post('/{cheque}/bounce', [ChequeController::class, 'bounce'])->name('bounce');
    Route::post('/{cheque}/cancel', [ChequeController::class, 'cancel'])->name('cancel');
    Route::post('/{cheque}/mark-stale', [ChequeController::class, 'markStale'])->name('mark-stale');
});

Route::middleware('role_or_permission:super-admin|cheques.view|cheques.create|organization.view|payments.view')->group(function () {
    Route::get('/banking/cheque-books', [\App\Http\Controllers\Organization\ChequeBookController::class, 'manage'])->name('cheque-books.index');
    Route::get('/banking/cheque-books/available-numbers', [\App\Http\Controllers\Organization\ChequeBookController::class, 'availableNumbers'])->name('cheque-books.available-numbers');
});

Route::prefix('credit-notes')->name('credit-notes.')->middleware('role_or_permission:super-admin|credit-notes.view|credit-notes.create|credit-notes.edit|credit-notes.manage|payments.view|payments.manage')->group(function () {
    Route::get('/', [CreditNoteController::class, 'index'])->name('index');
    Route::get('/create', [CreditNoteController::class, 'create'])->name('create');
    Route::post('/', [CreditNoteController::class, 'store'])->name('store');
    Route::get('/customers/{customer}/invoices', [CreditNoteController::class, 'customerInvoices'])->name('customer-invoices');
    Route::get('/invoices/{invoice}/details', [CreditNoteController::class, 'invoiceDetails'])->name('invoice-details');
    Route::get('/products/{product}/uoms', [CreditNoteController::class, 'productUoms'])->name('product-uoms');
    Route::get('/{credit_note}', [CreditNoteController::class, 'show'])->name('show');
    Route::get('/{credit_note}/edit', [CreditNoteController::class, 'edit'])->name('edit');
    Route::put('/{credit_note}', [CreditNoteController::class, 'update'])->name('update');
    Route::delete('/{credit_note}', [CreditNoteController::class, 'destroy'])->name('destroy');
    Route::get('/{credit_note}/preview', [CreditNoteController::class, 'preview'])->name('preview');
    Route::get('/{credit_note}/pdf', [CreditNoteController::class, 'pdf'])->name('pdf');
    Route::post('/{credit_note}/approve', [CreditNoteController::class, 'approve'])->name('approve');
    Route::post('/{credit_note}/post', [CreditNoteController::class, 'post'])->name('post');
});

Route::post('/invoices/{invoice}/payment-link', [PaymentLinkController::class, 'create'])
    ->middleware('role_or_permission:super-admin|payments.create|payments.edit|payments.manage')
    ->name('payment-links.create');

<?php

use App\Http\Controllers\Reporting\DashboardController;
use App\Http\Controllers\Reporting\FinancialReportController;
use App\Http\Controllers\Reporting\ReportController;
use Illuminate\Support\Facades\Route;
use Tally\Http\Controllers\TallyConnectorAdminController;

Route::get('/dashboard', [DashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'role_or_permission:super-admin|dashboard.view|dashboard.manage'])
    ->name('dashboard');

Route::get('/group-dashboard', [\App\Http\Controllers\Reporting\GroupDashboardController::class, 'index'])
    ->middleware(['auth', 'verified', 'role_or_permission:super-admin|dashboard.view|group_dashboard.view|group_dashboard.combined.view|dashboard.manage'])
    ->name('group-dashboard');

Route::get('/group-dashboard/drilldown', [\App\Http\Controllers\Reporting\GroupDashboardController::class, 'drilldown'])
    ->middleware(['auth', 'verified', 'role_or_permission:super-admin|dashboard.view|group_dashboard.view|group_dashboard.combined.view|dashboard.manage'])
    ->name('group-dashboard.drilldown');

Route::get('/group-dashboard/export', [\App\Http\Controllers\Reporting\GroupDashboardController::class, 'export'])
    ->middleware(['auth', 'verified', 'role_or_permission:super-admin|group_dashboard.export|reports.export|dashboard.manage'])
    ->name('group-dashboard.export');

Route::prefix('reports')->name('reports.')->middleware('role_or_permission:super-admin|reports.view|reports.create|reports.edit|reports.manage|reports.export|reports.print')->group(function () {
    Route::get('/quotations', [ReportController::class, 'quotations'])->name('quotations');
    Route::get('/sales', [ReportController::class, 'sales'])->name('sales');
    Route::get('/purchase-orders', [ReportController::class, 'purchaseOrders'])->name('purchase-orders');
    Route::get('/stock', [ReportController::class, 'stock'])->name('stock');
    Route::get('/payments', [ReportController::class, 'payments'])->name('payments');
    Route::get('/outstanding', [ReportController::class, 'outstanding'])->name('outstanding');
    Route::get('/delivery', [ReportController::class, 'delivery'])->name('delivery');
    Route::get('/pending-orders', [ReportController::class, 'pendingOrders'])->name('pending-orders');
    Route::get('/party-statement', [ReportController::class, 'partyStatement'])->name('party-statement');
    Route::get('/salesman-outstanding', [ReportController::class, 'salesmanOutstanding'])->name('salesman-outstanding');
    Route::get('/stock-ledger', [ReportController::class, 'stockLedger'])->name('stock-ledger');
    Route::get('/purchase-register', [ReportController::class, 'purchaseRegister'])->name('purchase-register');
    Route::get('/margin', [ReportController::class, 'margin'])->name('margin');
    Route::get('/aging', [ReportController::class, 'aging'])->name('aging');

    // Finance reports (Day Book, P&L, BS, Trial Balance) — CSV/PDF export supported.
    Route::get('/day-book', [FinancialReportController::class, 'dayBook'])->name('day-book');
    Route::get('/profit-loss', [FinancialReportController::class, 'profitLoss'])->name('profit-loss');
    Route::get('/balance-sheet', [FinancialReportController::class, 'balanceSheet'])->name('balance-sheet');
    Route::get('/trial-balance', [FinancialReportController::class, 'trialBalance'])->name('trial-balance');
});

Route::middleware('role_or_permission:super-admin|reports.view|reports.create|reports.edit|reports.manage')->group(function () {
    Route::get('/tally-connector/download', [TallyConnectorAdminController::class, 'download'])->name('tally-connector.download');
    Route::post('/tally-connector/pull', [TallyConnectorAdminController::class, 'pullFromTally'])->name('tally-connector.pull');
    Route::get('/tally-connector', [TallyConnectorAdminController::class, 'show'])->name('tally-connector.show');
});

Route::redirect('/reports/tally-connector', '/tally-connector');
Route::redirect('/reports/tally-connector/download', '/tally-connector/download');

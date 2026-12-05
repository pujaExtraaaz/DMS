<?php

use App\Http\Controllers\Catalog\BrandController;
use App\Http\Controllers\Catalog\CategoryController;
use App\Http\Controllers\Catalog\SubCategoryController;
use App\Http\Controllers\Organization\ApprovalInboxController;
use App\Http\Controllers\Organization\ApprovalRouteController;
use App\Http\Controllers\Organization\BranchController;
use App\Http\Controllers\Organization\BusinessGroupController;
use App\Http\Controllers\Organization\CompanyController;
use App\Http\Controllers\Organization\CompanyProfileController;
use App\Http\Controllers\Organization\DocumentNumberSeriesController;
use App\Http\Controllers\Organization\DocumentVaultController;
use App\Http\Controllers\Organization\FinancialYearController;
use App\Http\Controllers\Organization\WarehouseController;
use Illuminate\Support\Facades\Route;

// Period switcher in the top bar — available to any authenticated user.
Route::middleware(['auth'])->prefix('organization')->name('organization.')->group(function () {
    Route::post('financial-years/{financial_year}/set-current', [FinancialYearController::class, 'setCurrent'])->name('financial-years.set-current');
});

Route::prefix('organization')->name('organization.')->middleware('role_or_permission:super-admin|organization.view|organization.create|organization.edit|organization.manage|document_vault.view|document_vault.manage|document_vault.upload|document_vault.edit|document_vault.delete|document_vault.download')->group(function () {
    Route::get('document-vault', [DocumentVaultController::class, 'index'])->name('document-vault.index');
    Route::post('document-vault', [DocumentVaultController::class, 'store'])->name('document-vault.store');
    Route::get('document-vault/{documentVault}', [DocumentVaultController::class, 'show'])->name('document-vault.show');
    Route::get('document-vault/{documentVault}/edit', [DocumentVaultController::class, 'edit'])->name('document-vault.edit');
    Route::put('document-vault/{documentVault}', [DocumentVaultController::class, 'update'])->name('document-vault.update');
    Route::delete('document-vault/{documentVault}', [DocumentVaultController::class, 'destroy'])->name('document-vault.destroy');
    Route::get('document-vault/{documentVault}/download', [DocumentVaultController::class, 'download'])->name('document-vault.download');
});

Route::prefix('organization')->name('organization.')->middleware('role_or_permission:super-admin|organization.view|organization.create|organization.edit|organization.manage')->group(function () {
    Route::get('company-profile', [CompanyProfileController::class, 'show'])->name('company-profile');
    Route::get('company-profile/logo', [CompanyProfileController::class, 'logo'])->name('company-profile.logo');
    Route::put('company-profile', [CompanyProfileController::class, 'update'])->name('company-profile.update');
    Route::resource('companies', CompanyController::class);
    Route::post('companies/{company}/set-default', [CompanyController::class, 'setDefault'])->name('companies.set-default');
    Route::get('companies/{company}/cheque-books', [\App\Http\Controllers\Organization\ChequeBookController::class, 'index'])->name('companies.cheque-books.index');
    Route::post('companies/{company}/cheque-books', [\App\Http\Controllers\Organization\ChequeBookController::class, 'store'])->name('companies.cheque-books.store');
    Route::put('companies/{company}/cheque-books/{cheque_book}', [\App\Http\Controllers\Organization\ChequeBookController::class, 'update'])->name('companies.cheque-books.update');
    Route::delete('companies/{company}/cheque-books/{cheque_book}', [\App\Http\Controllers\Organization\ChequeBookController::class, 'destroy'])->name('companies.cheque-books.destroy');
    Route::post('companies/{company}/cheque-books/{cheque_book}/toggle-status', [\App\Http\Controllers\Organization\ChequeBookController::class, 'toggleStatus'])->name('companies.cheque-books.toggle-status');
    Route::get('cheque-books', [\App\Http\Controllers\Organization\ChequeBookController::class, 'manage'])->name('cheque-books.index');
    Route::post('cheque-books', [\App\Http\Controllers\Organization\ChequeBookController::class, 'store'])->name('cheque-books.store');
    Route::put('cheque-books/{cheque_book}', [\App\Http\Controllers\Organization\ChequeBookController::class, 'update'])->name('cheque-books.update');
    Route::delete('cheque-books/{cheque_book}', [\App\Http\Controllers\Organization\ChequeBookController::class, 'destroy'])->name('cheque-books.destroy');
    Route::post('cheque-books/{cheque_book}/toggle-status', [\App\Http\Controllers\Organization\ChequeBookController::class, 'toggleStatus'])->name('cheque-books.toggle-status');
    Route::get('cheque-books/available-numbers', [\App\Http\Controllers\Organization\ChequeBookController::class, 'availableNumbers'])->name('cheque-books.available-numbers');
    Route::post('cheque-books/{cheque_book}/cancel-leaf', [\App\Http\Controllers\Organization\ChequeBookController::class, 'cancelLeaf'])->name('cheque-books.cancel-leaf');
    Route::get('branches/cities', [BranchController::class, 'cities'])->name('branches.cities');
    Route::post('branches/cities/quick-store', [BranchController::class, 'storeCity'])->name('branches.cities.quick-store');
    Route::post('branches/branch-types/quick-store', [BranchController::class, 'storeBranchType'])->name('branches.branch-types.quick-store');
    Route::post('branches/{branch}/set-default', [BranchController::class, 'setDefault'])->name('branches.set-default');
    Route::resource('branches', BranchController::class);
    Route::post('warehouses/warehouse-types/quick-store', [WarehouseController::class, 'storeWarehouseType'])->name('warehouses.warehouse-types.quick-store');
    Route::post('warehouses/quick-store', [WarehouseController::class, 'quickStore'])->name('warehouses.quick-store');
    Route::get('warehouses/{warehouse}/quick-dependencies', [WarehouseController::class, 'quickDependencies'])->name('warehouses.quick-dependencies');
    Route::resource('warehouses', WarehouseController::class);
    Route::resource('financial-years', FinancialYearController::class);
    Route::post('financial-years/{financial_year}/close', [FinancialYearController::class, 'close'])->name('financial-years.close');
    Route::post('financial-years/{financial_year}/reopen', [FinancialYearController::class, 'reopen'])->name('financial-years.reopen');
    Route::resource('document-number-series', DocumentNumberSeriesController::class)->except(['show']);

    Route::get('approval-routes', [ApprovalRouteController::class, 'index'])->name('approval-routes.index');
    Route::get('approval-routes/create', [ApprovalRouteController::class, 'create'])->name('approval-routes.create');
    Route::post('approval-routes', [ApprovalRouteController::class, 'store'])->name('approval-routes.store');
    Route::get('approval-routes/{template}/edit', [ApprovalRouteController::class, 'edit'])->name('approval-routes.edit');
    Route::put('approval-routes/{template}', [ApprovalRouteController::class, 'update'])->name('approval-routes.update');

    Route::get('approvals', [ApprovalInboxController::class, 'index'])->name('approvals.index');
    Route::get('approvals/{approval}', [ApprovalInboxController::class, 'show'])->name('approvals.show');
    Route::post('approvals/{approval}/decide', [ApprovalInboxController::class, 'decide'])->name('approvals.decide');

    Route::get('sister-concerns', [\App\Http\Controllers\Organization\SisterConcernController::class, 'dashboard'])->name('sister-concerns.dashboard');
    Route::get('sister-concerns/dashboard', [\App\Http\Controllers\Organization\SisterConcernController::class, 'dashboard'])->name('sister-concerns.dashboard.redirect');
    Route::get('sister-concerns/companies', [\App\Http\Controllers\Organization\SisterConcernController::class, 'companies'])->name('sister-concerns.companies');
    Route::get('sister-concerns/transactions', [\App\Http\Controllers\Organization\SisterConcernController::class, 'transactions'])->name('sister-concerns.transactions');
    Route::get('sister-concerns/reports', [\App\Http\Controllers\Organization\SisterConcernReportController::class, 'index'])->name('sister-concerns.reports');
    Route::get('sister-concerns/reports/export', [\App\Http\Controllers\Organization\SisterConcernReportController::class, 'export'])->name('sister-concerns.reports.export');
    Route::post('sister-concerns/proprietor', [\App\Http\Controllers\Organization\SisterConcernController::class, 'updateProprietor'])->name('sister-concerns.proprietor.update');
    Route::post('sister-concerns/associate-business', [\App\Http\Controllers\Organization\SisterConcernController::class, 'associateBusiness'])->name('sister-concerns.associate-business');
    Route::post('sister-concerns/transactions', [\App\Http\Controllers\Organization\InterCompanyTransactionController::class, 'store'])->name('sister-concerns.transactions.store');
    Route::get('sister-concerns/transactions/{transaction}', [\App\Http\Controllers\Organization\InterCompanyTransactionController::class, 'show'])->name('sister-concerns.transactions.show');
    Route::put('sister-concerns/transactions/{transaction}', [\App\Http\Controllers\Organization\InterCompanyTransactionController::class, 'update'])->name('sister-concerns.transactions.update');
    Route::delete('sister-concerns/transactions/{transaction}', [\App\Http\Controllers\Organization\InterCompanyTransactionController::class, 'destroy'])->name('sister-concerns.transactions.destroy');
    Route::resource('business-groups', BusinessGroupController::class);
});

Route::prefix('masters')->name('masters.')->middleware('role_or_permission:super-admin|masters.view|masters.create|masters.edit|masters.delete|masters.manage|products.view|products.create|products.edit|products.delete')->group(function () {
    Route::get('brands/search', [BrandController::class, 'search'])->name('brands.search');
    Route::post('brands/quick-store', [BrandController::class, 'quickStore'])->name('brands.quick-store');
    Route::post('categories/quick-store', [CategoryController::class, 'quickStore'])->name('categories.quick-store');
    Route::post('sub-categories/quick-store', [SubCategoryController::class, 'quickStore'])->name('sub-categories.quick-store');
    Route::resource('brands', BrandController::class)->except(['show']);
    Route::resource('categories', CategoryController::class)->except(['show']);
    Route::resource('sub-categories', SubCategoryController::class)->except(['show']);
});
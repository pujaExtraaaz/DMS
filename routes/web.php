<?php

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UserController;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
});

require __DIR__.'/modules/payment-public.php';
require __DIR__.'/modules/crm-public.php';

// TallyPrime office connector API — only when sync is intentionally enabled.
if (config('tally_sync.enabled') && config('tally_sync.expose_connector_api', true)) {
    require __DIR__.'/modules/tally-connector-public.php';
}

// eSSL punch ingest API (token-gated). Always registered so office agents can push when enabled.
require __DIR__.'/modules/essl-public.php';

Route::get('/invoice/qr/{type}/{token}', [
    \App\Http\Controllers\InvoiceQrController::class,
    'show',
])->name('invoice.qr');

Route::get('/eway-bill/qr/{token}', [
    \App\Http\Controllers\InvoiceQrController::class,
    'ewayBill',
])->name('eway-bill.qr');

Route::get('storage/{path}', [\App\Http\Controllers\StorageFileController::class, 'show'])
    ->where('path', '.*')
    ->name('storage.local');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');

    Route::post('/sidebar/preferences', [\App\Http\Controllers\SidebarPreferenceController::class, 'update'])->name('sidebar.preferences.update');
    Route::post('/sidebar/preferences/reset', [\App\Http\Controllers\SidebarPreferenceController::class, 'reset'])->name('sidebar.preferences.reset');

    foreach (glob(__DIR__.'/modules/*.php') as $moduleRoutes) {
        if (str_ends_with($moduleRoutes, 'payment-public.php')
            || str_ends_with($moduleRoutes, 'crm-public.php')
            || str_ends_with($moduleRoutes, 'tally-connector-public.php')
            || str_ends_with($moduleRoutes, 'essl-public.php')) {
            continue;
        }
        require $moduleRoutes;
    }
});

Route::middleware(['auth', 'verified', 'role_or_permission:super-admin|client-admin|admin.access'])->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::post('/users/{user}/permissions', [\App\Http\Controllers\UserPermissionController::class, 'update'])
        ->name('users.permissions.update');
});

Route::middleware(['auth', 'verified', 'role:super-admin'])->group(function () {
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::post('/users/roles', [UserController::class, 'storeRole'])->name('users.roles.store');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
});
require __DIR__.'/auth.php';



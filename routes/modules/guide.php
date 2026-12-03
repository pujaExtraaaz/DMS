<?php

use App\Http\Controllers\GuideController;
use Illuminate\Support\Facades\Route;

Route::get('/guide', GuideController::class)
    ->middleware('role_or_permission:super-admin|guide.view|guide.manage|dashboard.view')
    ->name('guide');

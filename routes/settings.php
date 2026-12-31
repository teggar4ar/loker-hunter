<?php

use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\OperationalController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/operational')->name('settings.index');

    Route::get('settings/operational', [OperationalController::class, 'edit'])
        ->name('settings.operational.edit');
    Route::put('settings/operational', [OperationalController::class, 'update'])
        ->name('settings.operational.update');
    Route::delete('settings/operational/{key}', [OperationalController::class, 'reset'])
        ->name('settings.operational.reset');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');

    Route::get('settings/akun', [AccountController::class, 'edit'])
        ->name('settings.akun.edit');
    Route::put('settings/akun', [AccountController::class, 'update'])
        ->name('settings.akun.update');
});

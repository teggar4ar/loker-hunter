<?php

use App\Http\Controllers\Settings\AccountController;
use App\Http\Controllers\Settings\OperationalController;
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

    Route::get('settings/account', [AccountController::class, 'edit'])
        ->name('settings.account.edit');
    Route::put('settings/account', [AccountController::class, 'update'])
        ->name('settings.account.update');
    Route::redirect('settings/account/confirm', '/settings/account')
        ->middleware(RequirePassword::class)
        ->name('settings.account.confirm');
});

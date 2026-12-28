<?php

use App\Http\Controllers\Settings\OperationalController;
use App\Http\Controllers\Settings\SecurityController;
use Illuminate\Auth\Middleware\RequirePassword;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::redirect('settings', '/settings/operasional')->name('settings.index');

    Route::get('settings/operasional', [OperationalController::class, 'edit'])
        ->name('settings.operasional.edit');
    Route::put('settings/operasional', [OperationalController::class, 'update'])
        ->name('settings.operasional.update');
    Route::delete('settings/operasional/{key}', [OperationalController::class, 'reset'])
        ->name('settings.operasional.reset');

    Route::get('settings/security', [SecurityController::class, 'edit'])
        ->middleware(RequirePassword::class)
        ->name('security.edit');
});

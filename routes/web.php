<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth'])->group(function () {
    Route::inertia('/', 'welcome')->name('home');
    Route::inertia('dashboard', 'dashboard')->name('dashboard');
});

// Disabling two-factor authentication is closed; re-enrollment is only via user:reset.
Route::delete('/user/two-factor-authentication', fn () => abort(404));

require __DIR__.'/settings.php';

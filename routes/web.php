<?php

use App\Http\Controllers\Inventory\DashboardController;
use App\Http\Middleware\EnsureInventoryPermission;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', [DashboardController::class, 'index'])
        ->middleware(EnsureInventoryPermission::class.':catalog.view')
        ->name('dashboard');
});

require __DIR__.'/settings.php';

require __DIR__.'/inventory.php';

require __DIR__.'/inventory-ui.php';

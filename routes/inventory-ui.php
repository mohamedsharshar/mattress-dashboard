<?php

use App\Http\Controllers\Inventory\InventoryUiController;
use App\Http\Middleware\EnsureInventoryPermission;
use App\Livewire\Inventory\Catalog\CatalogIndex;
use App\Livewire\Inventory\Catalog\ProductShow;
use App\Livewire\Inventory\Users\UsersIndex;
use Illuminate\Support\Facades\Route;

Route::middleware([
    'auth',
])
    ->prefix('manage')
    ->name('manage.')
    ->group(function () {

        Route::livewire('catalog', CatalogIndex::class)
            ->middleware(
                EnsureInventoryPermission::class
                . ':catalog.view'
            )
            ->name('catalog');

        Route::livewire('catalog/{product}', ProductShow::class)
            ->middleware(
                EnsureInventoryPermission::class
                . ':catalog.view'
            )
            ->name('catalog.show');

        Route::get(
            'stock',
            [
                InventoryUiController::class,
                'stock',
            ]
        )
            ->middleware(
                EnsureInventoryPermission::class
                . ':warehouses.view'
            )
            ->name('stock');

        Route::get(
            'warehouses',
            [
                InventoryUiController::class,
                'warehouses',
            ]
        )
            ->middleware(
                EnsureInventoryPermission::class
                . ':warehouses.view'
            )
            ->name('warehouses');

        Route::get(
            'purchases',
            [
                InventoryUiController::class,
                'purchases',
            ]
        )
            ->middleware(
                EnsureInventoryPermission::class
                . ':purchases.view'
            )
            ->name('purchases');

        Route::get(
            'sales',
            [
                InventoryUiController::class,
                'sales',
            ]
        )
            ->middleware(
                EnsureInventoryPermission::class
                . ':sales.view'
            )
            ->name('sales');

        Route::get(
            'transfers',
            [
                InventoryUiController::class,
                'transfers',
            ]
        )
            ->middleware(
                EnsureInventoryPermission::class
                . ':transfers.view'
            )
            ->name('transfers');

        Route::get(
            'counts',
            [
                InventoryUiController::class,
                'counts',
            ]
        )
            ->middleware(
                EnsureInventoryPermission::class
                . ':counts.view'
            )
            ->name('counts');

        Route::get(
            'suppliers',
            [
                InventoryUiController::class,
                'suppliers',
            ]
        )
            ->middleware(
                EnsureInventoryPermission::class
                . ':suppliers.view'
            )
            ->name('suppliers');

        Route::get(
            'customers',
            [
                InventoryUiController::class,
                'customers',
            ]
        )
            ->middleware(
                EnsureInventoryPermission::class
                . ':customers.view'
            )
            ->name('customers');

        Route::get(
            'movements',
            [
                InventoryUiController::class,
                'movements',
            ]
        )
            ->middleware(
                EnsureInventoryPermission::class
                . ':warehouses.view'
            )
            ->name('movements');

        Route::livewire('users', UsersIndex::class)
            ->middleware(
                EnsureInventoryPermission::class
                . ':users.manage'
            )
            ->name('users');
    });
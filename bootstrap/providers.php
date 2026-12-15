<?php

use App\Providers\AppServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\InventoryAuditServiceProvider;

return [
    AppServiceProvider::class,
    FortifyServiceProvider::class,
    InventoryAuditServiceProvider::class,
];

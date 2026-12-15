<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property-read int|null $stocks_count
 * @property-read string|null $total_quantity
 * @property-read string|null $reserved_quantity
 */
class Warehouse extends Model
{
    protected $fillable = [
        'name',
        'code',
        'phone',
        'address',
        'is_default',
        'is_active',
        'notes',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active' => 'boolean',
    ];

    /** @return HasMany<WarehouseStock, $this> */
    public function stocks(): HasMany
    {
        return $this->hasMany(WarehouseStock::class);
    }

    /** @return HasMany<Purchase, $this> */
    public function purchases(): HasMany
    {
        return $this->hasMany(Purchase::class);
    }

    /** @return HasMany<Sale, $this> */
    public function sales(): HasMany
    {
        return $this->hasMany(Sale::class);
    }

    /** @return HasMany<StockTransfer, $this> */
    public function outgoingTransfers(): HasMany
    {
        return $this->hasMany(
            StockTransfer::class,
            'from_warehouse_id'
        );
    }

    /** @return HasMany<StockTransfer, $this> */
    public function incomingTransfers(): HasMany
    {
        return $this->hasMany(
            StockTransfer::class,
            'to_warehouse_id'
        );
    }

    /** @return HasMany<InventoryCount, $this> */
    public function inventoryCounts(): HasMany
    {
        return $this->hasMany(InventoryCount::class);
    }

    /** @return HasMany<SalesReturn, $this> */
    public function salesReturns(): HasMany
    {
        return $this->hasMany(SalesReturn::class);
    }

    /** @return HasMany<PurchaseReturn, $this> */
    public function purchaseReturns(): HasMany
    {
        return $this->hasMany(PurchaseReturn::class);
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProductSku extends Model
{
    protected $fillable = [
        'product_variant_id',
        'sku',
        'barcode',
        'width_cm',
        'length_cm',
        'size_label',
        'notes',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'width_cm' => 'decimal:2',
        'length_cm' => 'decimal:2',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    /** @return BelongsTo<ProductVariant, $this> */
    public function variant(): BelongsTo
    {
        return $this->belongsTo(
            ProductVariant::class,
            'product_variant_id'
        );
    }

    /** @return HasMany<WarehouseStock, $this> */
    public function warehouseStocks(): HasMany
    {
        return $this->hasMany(
            WarehouseStock::class,
            'product_sku_id'
        );
    }

    /** @return HasMany<StockMovement, $this> */
    public function stockMovements(): HasMany
    {
        return $this->hasMany(
            StockMovement::class,
            'product_sku_id'
        );
    }

    /** @return HasMany<PurchaseItem, $this> */
    public function purchaseItems(): HasMany
    {
        return $this->hasMany(
            PurchaseItem::class,
            'product_sku_id'
        );
    }

    /** @return HasMany<SaleItem, $this> */
    public function saleItems(): HasMany
    {
        return $this->hasMany(
            SaleItem::class,
            'product_sku_id'
        );
    }

    /** @return HasMany<StockTransferItem, $this> */
    public function transferItems(): HasMany
    {
        return $this->hasMany(
            StockTransferItem::class,
            'product_sku_id'
        );
    }

    /** @return HasMany<InventoryCountItem, $this> */
    public function inventoryCountItems(): HasMany
    {
        return $this->hasMany(
            InventoryCountItem::class,
            'product_sku_id'
        );
    }

    /** @return HasMany<SalesReturnItem, $this> */
    public function salesReturnItems(): HasMany
    {
        return $this->hasMany(
            SalesReturnItem::class,
            'product_sku_id'
        );
    }

    /** @return HasMany<PurchaseReturnItem, $this> */
    public function purchaseReturnItems(): HasMany
    {
        return $this->hasMany(
            PurchaseReturnItem::class,
            'product_sku_id'
        );
    }

    /** @return HasMany<PriceListSkuPrice, $this> */
    public function priceListPrices(): HasMany
    {
        return $this->hasMany(
            PriceListSkuPrice::class,
            'product_sku_id'
        );
    }
}

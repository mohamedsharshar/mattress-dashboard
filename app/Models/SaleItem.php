<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SaleItem extends Model
{
    protected $fillable = [
        'sale_id',
        'product_sku_id',
        'shape_type',
        'quantity',
        'unit_price',
        'surcharge_amount',
        'custom_width_cm',
        'custom_length_cm',
        'unit_cost',
        'discount_amount',
        'tax_amount',
        'line_total',
        'notes',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'unit_price' => 'decimal:2',
        'surcharge_amount' => 'decimal:2',
        'custom_width_cm' => 'decimal:2',
        'custom_length_cm' => 'decimal:2',
        'unit_cost' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'tax_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    /** @return BelongsTo<Sale, $this> */
    public function sale(): BelongsTo
    {
        return $this->belongsTo(Sale::class);
    }

    /** @return BelongsTo<ProductSku, $this> */
    public function sku(): BelongsTo
    {
        return $this->belongsTo(
            ProductSku::class,
            'product_sku_id'
        );
    }

    /** @return HasMany<SalesReturnItem, $this> */
    public function returnItems(): HasMany
    {
        return $this->hasMany(SalesReturnItem::class);
    }
}

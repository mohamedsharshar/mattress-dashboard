<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PriceList extends Model
{
    protected $fillable = [
        'brand_id',
        'category_id',
        'title',
        'effective_date',
        'round_addition_price',
        'quarter_addition_price',
        'notes',
        'is_active',
    ];

    protected $casts = [
        'effective_date' => 'date',
        'round_addition_price' => 'decimal:2',
        'quarter_addition_price' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    /** @return BelongsTo<Brand, $this> */
    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    /** @return BelongsTo<Category, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /** @return HasMany<ProductLine, $this> */
    public function productLines(): HasMany
    {
        return $this->hasMany(ProductLine::class)
            ->orderBy('sort_order');
    }

    /** @return HasMany<PriceListSkuPrice, $this> */
    public function skuPrices(): HasMany
    {
        return $this->hasMany(PriceListSkuPrice::class);
    }
}

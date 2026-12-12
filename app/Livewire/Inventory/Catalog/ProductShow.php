<?php

namespace App\Livewire\Inventory\Catalog;

use App\Models\PriceList;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('تفاصيل المنتج')]
#[Layout('layouts::app')]
class ProductShow extends Component
{
    public Product $product;

    public bool $canViewStock = false;

    public function mount(Product $product): void
    {
        $this->authorizeCatalogView();
        $this->product = $product;
    }

    public function render(): View
    {
        $this->authorizeCatalogView();

        $this->canViewStock = (bool) Auth::user()?->hasInventoryPermission('warehouses.view');

        $relations = [
            'brand:id,name,name_en',
            'category:id,name',
            'variants.skus' => fn ($query) => $query
                ->reorder('width_cm')
                ->orderBy('length_cm'),
            'variants.skus.priceListPrices.priceList:id,title,effective_date,round_addition_price,quarter_addition_price,is_active',
        ];

        if ($this->canViewStock) {
            $relations['variants.skus.warehouseStocks'] = fn ($query) => $query
                ->select([
                    'id',
                    'warehouse_id',
                    'product_sku_id',
                    'quantity',
                    'reserved_quantity',
                ])
                ->with('warehouse:id,name,code');
        }

        $this->product->load($relations);

        $priceListsWithSurcharges = $this->extractPriceListsWithSurcharges($this->product);

        return view('livewire.inventory.catalog.product-show', [
            'product' => $this->product,
            'priceListsWithSurcharges' => $priceListsWithSurcharges,
        ]);
    }

    /**
     * @return Collection<int, PriceList>
     */
    private function extractPriceListsWithSurcharges(Product $product): Collection
    {
        return $product->variants
            ->flatMap(fn ($variant) => $variant->skus)
            ->flatMap(fn ($sku) => $sku->priceListPrices)
            ->map(fn ($skuPrice) => $skuPrice->priceList)
            ->filter()
            ->unique('id')
            ->filter(function (PriceList $priceList): bool {
                return ($priceList->round_addition_price !== null && (float) $priceList->round_addition_price > 0)
                    || ($priceList->quarter_addition_price !== null && (float) $priceList->quarter_addition_price > 0);
            })
            ->values();
    }

    private function authorizeCatalogView(): void
    {
        abort_unless(
            Auth::user()?->hasInventoryPermission('catalog.view'),
            403,
            'You do not have permission to view the catalog.'
        );
    }
}

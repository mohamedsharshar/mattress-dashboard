<?php

namespace App\Livewire\Inventory\Catalog;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('المنتجات')]
#[Layout('layouts::app')]
class CatalogIndex extends Component
{
    use WithPagination;

    public string $search = '';

    public ?int $brandId = null;

    public ?int $categoryId = null;

    public function mount(): void
    {
        $this->authorizeCatalogView();
    }

    public function updatingSearch(): void
    {
        $this->authorizeCatalogView();
        $this->resetPage();
    }

    public function updatingBrandId(): void
    {
        $this->authorizeCatalogView();
        $this->resetPage();
    }

    public function updatingCategoryId(): void
    {
        $this->authorizeCatalogView();
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->authorizeCatalogView();
        $this->search = '';
        $this->brandId = null;
        $this->categoryId = null;
        $this->resetPage();
    }

    public function render(): View
    {
        $this->authorizeCatalogView();

        $search = trim($this->search);

        $products = Product::query()
            ->with([
                'brand:id,name,name_en',
                'category:id,name',
                'variants' => fn ($query) => $query->withCount('skus'),
            ])
            ->when(
                $search !== '',
                function ($query) use ($search): void {
                    $term = "%{$search}%";

                    $query->where(function ($subQuery) use ($term): void {
                        $subQuery->where('name', 'like', $term)
                            ->orWhere('name_en', 'like', $term)
                            ->orWhereHas(
                                'brand',
                                fn ($brand) => $brand
                                    ->where('name', 'like', $term)
                                    ->orWhere('name_en', 'like', $term)
                            )
                            ->orWhereHas(
                                'variants.skus',
                                fn ($sku) => $sku->where('sku', 'like', $term)
                            );
                    });
                }
            )
            ->when(
                $this->brandId !== null,
                fn ($query) => $query->where('brand_id', $this->brandId)
            )
            ->when(
                $this->categoryId !== null,
                fn ($query) => $query->where('category_id', $this->categoryId)
            )
            ->orderBy('name')
            ->paginate(20);

        return view('livewire.inventory.catalog.catalog-index', [
            'products' => $products,
            'brands' => Brand::query()->orderBy('name')->get(['id', 'name']),
            'categories' => Category::query()->orderBy('name')->get(['id', 'name']),
        ]);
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

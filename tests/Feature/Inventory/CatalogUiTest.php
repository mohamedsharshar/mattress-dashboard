<?php

namespace Tests\Feature\Inventory;

use App\Livewire\Inventory\Catalog\CatalogIndex;
use App\Livewire\Inventory\Catalog\ProductShow;
use App\Models\Brand;
use App\Models\Category;
use App\Models\PriceList;
use App\Models\PriceListSkuPrice;
use App\Models\Product;
use App\Models\ProductSku;
use App\Models\ProductVariant;
use App\Models\User;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CatalogUiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_catalog_and_product_pages(): void
    {
        $product = $this->createSampleProduct()['product'];

        $this->get(route('manage.catalog'))
            ->assertRedirect(route('login'));

        $this->get(route('manage.catalog.show', $product))
            ->assertRedirect(route('login'));
    }

    public function test_catalog_index_lists_searches_and_filters_products_via_livewire(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $brandA = Brand::create(['name' => 'يانسن', 'name_en' => 'Janssen', 'is_active' => true]);
        $brandB = Brand::create(['name' => 'إنجلندر', 'name_en' => 'Englander', 'is_active' => true]);

        $catA = Category::create(['name' => 'مراتب', 'slug' => 'mattresses', 'sort_order' => 1, 'is_active' => true]);
        $catB = Category::create(['name' => 'مخدات', 'slug' => 'pillows', 'sort_order' => 2, 'is_active' => true]);

        $p1 = Product::create([
            'brand_id' => $brandA->id,
            'category_id' => $catA->id,
            'name' => 'ماريوت قطن',
            'slug' => 'mariot-cotton',
            'is_active' => true,
        ]);
        $v1 = ProductVariant::create([
            'product_id' => $p1->id,
            'name' => '25 سم',
            'thickness_cm' => 25,
            'sort_order' => 1,
            'is_active' => true,
        ]);
        ProductSku::create([
            'product_variant_id' => $v1->id,
            'sku' => 'JAN-MAR-120',
            'width_cm' => 120,
            'length_cm' => 200,
            'size_label' => '120×200',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $p2 = Product::create([
            'brand_id' => $brandB->id,
            'category_id' => $catB->id,
            'name' => 'فيكتوريا سوفت',
            'slug' => 'victoria-soft',
            'is_active' => true,
        ]);

        $this->actingAs($viewer)
            ->get(route('manage.catalog'))
            ->assertOk()
            ->assertSee('ماريوت قطن')
            ->assertSee('فيكتوريا سوفت');

        // Search by product name / SKU
        Livewire::actingAs($viewer)
            ->test(CatalogIndex::class)
            ->set('search', 'JAN-MAR-120')
            ->assertSee('ماريوت قطن')
            ->assertDontSee('فيكتوريا سوفت')
            ->set('search', '')
            ->set('brandId', $brandB->id)
            ->assertSee('فيكتوريا سوفت')
            ->assertDontSee('ماريوت قطن')
            ->set('brandId', null)
            ->set('categoryId', $catA->id)
            ->assertSee('ماريوت قطن')
            ->assertDontSee('فيكتوريا سوفت');
    }

    public function test_product_page_shows_sorted_sizes_price_with_list_name_surcharges_stock_and_never_shows_cost(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $data = $this->createSampleProduct();
        $product = $data['product'];

        $response = $this->actingAs($viewer)
            ->get(route('manage.catalog.show', $product))
            ->assertOk()
            ->assertSee('ماريوت')
            ->assertSee('25 سم')
            ->assertSee('قائمة أسعار أبريل')
            ->assertSee('7,500.00')
            ->assertSee('750.00')
            ->assertSee('2,200.00')
            ->assertSee('المخزن الرئيسي')
            ->assertSee('متاح 7')
            ->assertSee('محجوز 3')
            ->assertDontSee('4321.50')
            ->assertDontSee('4,321.50')
            ->assertDontSee('average_cost');

        // Verify sizes are sorted by width_cm then length_cm (100x190 before 100x200 before 120x200)
        $response->assertSeeInOrder(['100×190', '100×200', '120×200']);

        Livewire::actingAs($viewer)
            ->test(ProductShow::class, ['product' => $product])
            ->assertOk()
            ->assertSee('7,500.00')
            ->assertDontSee('4321.50');
    }

    public function test_product_page_hides_warehouse_stock_when_user_lacks_warehouses_view(): void
    {
        config()->set('inventory_permissions.roles.viewer', ['catalog.view']);

        $viewer = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $data = $this->createSampleProduct();
        $product = $data['product'];

        $this->actingAs($viewer)
            ->get(route('manage.catalog.show', $product))
            ->assertOk()
            ->assertSee('7,500.00')
            ->assertDontSee('المخزن الرئيسي')
            ->assertDontSee('الرصيد بالمخازن')
            ->assertDontSee('4321.50');
    }

    public function test_catalog_api_show_never_returns_average_cost_and_hides_stock_without_warehouses_view(): void
    {
        $data = $this->createSampleProduct();
        $product = $data['product'];

        // 1. User WITH warehouses.view sees stock quantities, but NEVER average_cost
        $viewerWithStock = User::factory()->create(['role' => 'viewer', 'is_active' => true]);
        $responseWithStock = $this->actingAs($viewerWithStock)
            ->getJson(route('inventory.catalog.show', $product))
            ->assertOk();

        $skus = data_get($responseWithStock->json(), 'data.variants.0.skus', []);
        $this->assertNotEmpty($skus);

        $firstSkuWithStock = collect($skus)->first(fn ($sku) => ! empty($sku['warehouse_stocks']));
        $this->assertNotNull($firstSkuWithStock);
        $this->assertArrayNotHasKey('average_cost', $firstSkuWithStock['warehouse_stocks'][0]);

        // 2. User WITHOUT warehouses.view does not see warehouse_stocks at all
        config()->set('inventory_permissions.roles.viewer', ['catalog.view']);
        $viewerWithoutStock = User::factory()->create(['role' => 'viewer', 'is_active' => true]);

        $responseWithoutStock = $this->actingAs($viewerWithoutStock)
            ->getJson(route('inventory.catalog.show', $product))
            ->assertOk();

        $skusWithoutStock = data_get($responseWithoutStock->json(), 'data.variants.0.skus', []);
        $this->assertNotEmpty($skusWithoutStock);

        foreach ($skusWithoutStock as $sku) {
            $this->assertArrayNotHasKey('warehouse_stocks', $sku);
        }
    }

    /**
     * @return array{product: Product}
     */
    private function createSampleProduct(): array
    {
        $brand = Brand::create(['name' => 'يانسن', 'name_en' => 'Janssen', 'is_active' => true]);
        $category = Category::create(['name' => 'مراتب', 'slug' => 'mattresses-test', 'sort_order' => 1, 'is_active' => true]);

        $product = Product::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'name' => 'ماريوت',
            'slug' => 'mariot-test',
            'is_active' => true,
        ]);

        $variant = ProductVariant::create([
            'product_id' => $product->id,
            'name' => '25 سم',
            'thickness_cm' => 25,
            'sort_order' => 1,
            'is_active' => true,
        ]);

        // Deliberately insert out of width/length order (and reverse sort_order) to prove width_cm, length_cm sorting
        $sku120 = ProductSku::create([
            'product_variant_id' => $variant->id,
            'sku' => 'MAR-120-200',
            'width_cm' => 120,
            'length_cm' => 200,
            'size_label' => '120×200',
            'sort_order' => 1,
            'is_active' => true,
        ]);

        $sku100x200 = ProductSku::create([
            'product_variant_id' => $variant->id,
            'sku' => 'MAR-100-200',
            'width_cm' => 100,
            'length_cm' => 200,
            'size_label' => '100×200',
            'sort_order' => 2,
            'is_active' => true,
        ]);

        $sku100x190 = ProductSku::create([
            'product_variant_id' => $variant->id,
            'sku' => 'MAR-100-190',
            'width_cm' => 100,
            'length_cm' => 190,
            'size_label' => '100×190',
            'sort_order' => 3,
            'is_active' => true,
        ]);

        $priceList = PriceList::create([
            'brand_id' => $brand->id,
            'category_id' => $category->id,
            'title' => 'قائمة أسعار أبريل',
            'effective_date' => '2026-04-01',
            'round_addition_price' => 750.00,
            'quarter_addition_price' => 2200.00,
            'is_active' => true,
        ]);

        PriceListSkuPrice::create([
            'price_list_id' => $priceList->id,
            'product_sku_id' => $sku120->id,
            'price' => 7500.00,
        ]);

        $warehouse = Warehouse::create([
            'name' => 'المخزن الرئيسي',
            'code' => 'MAIN-WH',
            'is_default' => true,
            'is_active' => true,
        ]);

        WarehouseStock::create([
            'warehouse_id' => $warehouse->id,
            'product_sku_id' => $sku120->id,
            'quantity' => 10,
            'reserved_quantity' => 3,
            'minimum_stock' => 2,
            'average_cost' => 4321.50,
        ]);

        return ['product' => $product];
    }
}

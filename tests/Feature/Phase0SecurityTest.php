<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\InventoryCount;
use App\Models\Purchase;
use App\Models\PurchaseReturn;
use App\Models\Sale;
use App\Models\SalesReturn;
use App\Models\StockTransfer;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class Phase0SecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_deactivated_user_loses_access_on_existing_session(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user);

        $this->get(route('dashboard'))->assertOk();

        $user->forceFill(['is_active' => false])->save();

        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    public function test_deactivated_user_loses_access_on_json_routes(): void
    {
        $user = User::factory()->create(['role' => 'admin']);

        $this->actingAs($user);

        $user->forceFill(['is_active' => false])->save();

        $this->getJson(route('inventory.catalog.index'))
            ->assertForbidden();

        $this->assertGuest();
    }

    public function test_deactivated_user_cannot_trigger_livewire_action(): void
    {
        $user = User::factory()->create([
            'name' => 'Original Name',
            'role' => 'admin',
        ]);

        $this->actingAs($user);

        $page = $this->get(route('profile.edit'));
        $page->assertOk();

        preg_match('/wire:snapshot="([^"]+)"/', $page->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null, 'Expected Livewire snapshot on profile page.');

        $snapshot = html_entity_decode($matches[1], ENT_QUOTES, 'UTF-8');

        $user->forceFill(['is_active' => false])->save();

        $response = $this->post(route('default-livewire.update'), [
            'components' => [
                [
                    'snapshot' => $snapshot,
                    'updates' => ['name' => 'Deactivated Update'],
                    'calls' => [
                        ['path' => '', 'method' => 'updateProfileInformation', 'params' => []],
                    ],
                ],
            ],
        ]);

        $response->assertRedirect(route('login'));
        $this->assertGuest();
        $this->assertSame('Original Name', $user->fresh()->name);
    }

    public function test_viewer_gets_403_on_restricted_read_routes_and_all_write_routes(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $this->actingAs($viewer);

        // Allowed read routes
        $this->get(route('manage.catalog'))->assertOk();
        $this->get(route('manage.warehouses'))->assertOk();
        $this->get(route('manage.stock'))->assertOk();
        $this->get(route('manage.movements'))->assertOk();
        $this->getJson(route('inventory.catalog.index'))->assertOk();
        $this->getJson(route('inventory.warehouses.index'))->assertOk();

        // Forbidden UI & API read routes (suppliers, customers, sales, purchases, transfers, counts)
        $forbiddenReadRoutes = [
            ['GET', route('manage.suppliers')],
            ['GET', route('manage.customers')],
            ['GET', route('manage.sales')],
            ['GET', route('manage.purchases')],
            ['GET', route('manage.transfers')],
            ['GET', route('manage.counts')],
            ['GET', route('inventory.suppliers.index')],
            ['GET', route('inventory.customers.index')],
            ['GET', route('inventory.sales.index')],
            ['GET', route('inventory.purchases.index')],
            ['GET', route('inventory.transfers.index')],
            ['GET', route('inventory.counts.index')],
        ];

        foreach ($forbiddenReadRoutes as [$method, $url]) {
            $this->json($method, $url)->assertForbidden();
        }

        $warehouse = Warehouse::create([
            'code' => 'WH-TEST',
            'name' => 'Test Warehouse',
        ]);

        $warehouse2 = Warehouse::create([
            'code' => 'WH-TEST-2',
            'name' => 'Test Warehouse 2',
        ]);

        $supplier = Supplier::create([
            'code' => 'SUP-TEST',
            'name' => 'Test Supplier',
        ]);

        $customer = Customer::create([
            'code' => 'CUS-TEST',
            'name' => 'Test Customer',
        ]);

        $purchase = Purchase::create([
            'purchase_number' => 'PUR-TEST-1',
            'supplier_id' => $supplier->id,
            'warehouse_id' => $warehouse->id,
            'purchase_date' => today(),
        ]);

        $sale = Sale::create([
            'sale_number' => 'SAL-TEST-1',
            'customer_id' => $customer->id,
            'warehouse_id' => $warehouse->id,
            'sale_date' => today(),
        ]);

        $transfer = StockTransfer::create([
            'transfer_number' => 'TRF-TEST-1',
            'from_warehouse_id' => $warehouse->id,
            'to_warehouse_id' => $warehouse2->id,
        ]);

        $count = InventoryCount::create([
            'count_number' => 'CNT-TEST-1',
            'warehouse_id' => $warehouse->id,
        ]);

        $salesReturn = SalesReturn::create([
            'return_number' => 'SR-TEST-1',
            'sale_id' => $sale->id,
            'warehouse_id' => $warehouse->id,
            'return_date' => today(),
        ]);

        $purchaseReturn = PurchaseReturn::create([
            'return_number' => 'PR-TEST-1',
            'purchase_id' => $purchase->id,
            'warehouse_id' => $warehouse->id,
            'return_date' => today(),
        ]);

        $routeParams = [
            'warehouse' => $warehouse->id,
            'supplier' => $supplier->id,
            'customer' => $customer->id,
            'purchase' => $purchase->id,
            'sale' => $sale->id,
            'transfer' => $transfer->id,
            'count' => $count->id,
            'salesReturn' => $salesReturn->id,
            'purchaseReturn' => $purchaseReturn->id,
        ];

        // Every write route in routes/inventory.php
        $writeRoutes = collect(Route::getRoutes()->getRoutes())
            ->filter(function ($route) {
                $name = $route->getName();

                return is_string($name)
                    && str_starts_with($name, 'inventory.')
                    && ! empty(array_intersect($route->methods(), ['POST', 'PUT', 'PATCH', 'DELETE']));
            });

        $this->assertNotEmpty($writeRoutes);

        foreach ($writeRoutes as $route) {
            $method = collect($route->methods())
                ->first(fn ($m) => in_array($m, ['POST', 'PUT', 'PATCH', 'DELETE'], true));

            $params = collect($route->parameterNames())
                ->mapWithKeys(fn ($param) => [$param => $routeParams[$param]])
                ->all();

            $this->json($method, route($route->getName(), $params))
                ->assertForbidden();
        }
    }

    public function test_viewer_dashboard_hides_sales_and_purchases_data(): void
    {
        $viewer = User::factory()->create(['role' => 'viewer']);
        $this->actingAs($viewer);

        $response = $this->get(route('dashboard'));
        $response->assertOk();

        $response->assertDontSee('مبيعات اليوم');
        $response->assertDontSee('مشتريات اليوم');
        $response->assertDontSee('آخر المبيعات');
    }
}

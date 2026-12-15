<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductSku;
use App\Models\Purchase;
use App\Models\Sale;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Models\WarehouseStock;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $canViewWarehouses = $user->hasInventoryPermission('warehouses.view');
        $canViewSales = $user->hasInventoryPermission('sales.view');
        $canViewPurchases = $user->hasInventoryPermission('purchases.view');

        $stats = [
            'products' => Product::where('is_active', true)->count(),
            'skus' => ProductSku::where('is_active', true)->count(),
            'warehouses' => $canViewWarehouses
                ? Warehouse::where('is_active', true)->count()
                : null,
            'stock_quantity' => $canViewWarehouses
                ? (float) WarehouseStock::sum('quantity')
                : null,
            'reserved_quantity' => $canViewWarehouses
                ? (float) WarehouseStock::sum('reserved_quantity')
                : null,
            'inventory_value' => $canViewWarehouses
                ? (float) (
                    DB::table('warehouse_stocks')
                        ->selectRaw('COALESCE(SUM(quantity * average_cost), 0) as total')
                        ->value('total')
                    ?? 0
                )
                : null,
            'today_sales' => $canViewSales
                ? (float) Sale::query()
                    ->whereDate('sale_date', today())
                    ->where('status', 'completed')
                    ->sum('total_amount')
                : null,
            'today_purchases' => $canViewPurchases
                ? (float) Purchase::query()
                    ->whereDate('purchase_date', today())
                    ->where('status', 'received')
                    ->sum('total_amount')
                : null,
        ];

        $lowStock = $canViewWarehouses
            ? WarehouseStock::query()
                ->with(['warehouse', 'sku.variant.product'])
                ->where('minimum_stock', '>', 0)
                ->whereRaw('(quantity - reserved_quantity) <= minimum_stock')
                ->orderByRaw('(minimum_stock - (quantity - reserved_quantity)) DESC')
                ->limit(8)
                ->get()
            : collect();

        $recentMovements = $canViewWarehouses
            ? StockMovement::query()
                ->with(['warehouse', 'sku.variant.product'])
                ->latest('occurred_at')
                ->limit(10)
                ->get()
            : collect();

        $recentSales = $canViewSales
            ? Sale::query()
                ->with(['customer', 'warehouse'])
                ->latest('created_at')
                ->limit(6)
                ->get()
            : collect();

        return view(
            'dashboard',
            compact(
                'stats',
                'lowStock',
                'recentMovements',
                'recentSales',
                'canViewWarehouses',
                'canViewSales',
                'canViewPurchases',
            )
        );
    }
}

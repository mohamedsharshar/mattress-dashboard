<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CatalogController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Product::query()
            ->with([
                'brand',
                'category',
                'variants.skus',
            ])
            ->where('is_active', true);

        if ($request->filled('brand_id')) {
            $query->where(
                'brand_id',
                $request->integer('brand_id')
            );
        }

        if ($request->filled('category_id')) {
            $query->where(
                'category_id',
                $request->integer('category_id')
            );
        }

        if ($request->filled('search')) {
            $search = $request->string('search');

            $query->where(function ($q) use ($search) {
                $q->where(
                    'name',
                    'like',
                    "%{$search}%"
                )
                    ->orWhereHas(
                        'variants.skus',
                        function ($skuQuery) use ($search) {
                            $skuQuery->where(
                                'sku',
                                'like',
                                "%{$search}%"
                            );
                        }
                    );
            });
        }

        return response()->json([
            'data' => $query
                ->orderBy('name')
                ->paginate(25),
        ]);
    }

    public function show(Request $request, Product $product): JsonResponse
    {
        $relations = [
            'brand',
            'category',
            'variants.skus' => fn ($query) => $query
                ->reorder('width_cm')
                ->orderBy('length_cm'),
            'variants.skus.priceListPrices.priceList',
        ];

        if ($request->user()?->hasInventoryPermission('warehouses.view')) {
            $relations['variants.skus.warehouseStocks'] = fn ($query) => $query
                ->select([
                    'id',
                    'warehouse_id',
                    'product_sku_id',
                    'quantity',
                    'reserved_quantity',
                    'minimum_stock',
                    'last_movement_at',
                ])
                ->with('warehouse');
        }

        $product->load($relations);

        return response()->json([
            'data' => $product,
        ]);
    }
}

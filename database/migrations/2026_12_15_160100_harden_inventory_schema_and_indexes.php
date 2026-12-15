<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_variants', function (Blueprint $table): void {
            $table->decimal('custom_meter_price', 14, 2)
                ->nullable()
                ->after('specification');
        });

        Schema::table('sale_items', function (Blueprint $table): void {
            $table->string('shape_type', 20)
                ->default('standard')
                ->after('product_sku_id');

            $table->decimal('surcharge_amount', 14, 2)
                ->default(0)
                ->after('unit_price');

            $table->decimal('custom_width_cm', 7, 2)
                ->nullable()
                ->after('surcharge_amount');

            $table->decimal('custom_length_cm', 7, 2)
                ->nullable()
                ->after('custom_width_cm');
        });

        foreach (['sales', 'purchases', 'stock_transfers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->timestamp('cancelled_at')
                    ->nullable()
                    ->after('status');

                $table->text('cancellation_reason')
                    ->nullable()
                    ->after('cancelled_at');

                $table->foreignId('cancelled_by')
                    ->nullable()
                    ->after('cancellation_reason')
                    ->constrained('users')
                    ->nullOnDelete();
            });
        }

        Schema::table('sales', function (Blueprint $table): void {
            $table->index(['customer_id', 'sale_date'], 'sales_customer_date_index');
        });

        Schema::table('purchases', function (Blueprint $table): void {
            $table->index(['supplier_id', 'purchase_date'], 'purchases_supplier_date_index');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->index(['direction', 'paid_at'], 'payments_direction_paid_at_index');
        });

        Schema::table('warehouse_stocks', function (Blueprint $table): void {
            $table->index(['warehouse_id', 'quantity', 'minimum_stock'], 'warehouse_stocks_alert_index');
        });
    }

    public function down(): void
    {
        Schema::table('warehouse_stocks', function (Blueprint $table): void {
            $table->dropIndex('warehouse_stocks_alert_index');
        });

        Schema::table('payments', function (Blueprint $table): void {
            $table->dropIndex('payments_direction_paid_at_index');
        });

        Schema::table('purchases', function (Blueprint $table): void {
            $table->dropIndex('purchases_supplier_date_index');
        });

        Schema::table('sales', function (Blueprint $table): void {
            $table->dropIndex('sales_customer_date_index');
        });

        foreach (['sales', 'purchases', 'stock_transfers'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('cancelled_by');
                $table->dropColumn(['cancelled_at', 'cancellation_reason']);
            });
        }

        Schema::table('sale_items', function (Blueprint $table): void {
            $table->dropColumn([
                'shape_type',
                'surcharge_amount',
                'custom_width_cm',
                'custom_length_cm',
            ]);
        });

        Schema::table('product_variants', function (Blueprint $table): void {
            $table->dropColumn('custom_meter_price');
        });
    }
};

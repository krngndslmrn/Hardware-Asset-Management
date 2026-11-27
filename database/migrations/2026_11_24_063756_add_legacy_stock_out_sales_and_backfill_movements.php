<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->decimal('unit_price', 12, 2)->nullable()->change();
            $table->decimal('total_amount', 14, 2)->nullable()->change();
            $table->boolean('is_legacy_stock_out')->default(false);
        });

        DB::table('inventory_movements')
            ->where('type', 'out')
            ->whereNull('sale_id')
            ->orderBy('id')
            ->chunkById(100, function ($movements): void {
                foreach ($movements as $movement) {
                    $saleId = DB::table('sales')->insertGetId([
                        'inventory_item_id' => $movement->inventory_item_id,
                        'warehouse_id' => $movement->warehouse_id,
                        'sold_by' => $movement->performed_by,
                        'quantity' => $movement->quantity,
                        'unit_price' => null,
                        'total_amount' => null,
                        'customer_name' => null,
                        'notes' => $movement->notes,
                        'is_legacy_stock_out' => true,
                        'created_at' => $movement->created_at,
                        'updated_at' => $movement->updated_at,
                    ]);

                    DB::table('inventory_movements')
                        ->where('id', $movement->id)
                        ->update(['sale_id' => $saleId]);
                }
            });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $legacySaleIds = DB::table('sales')
            ->where('is_legacy_stock_out', true)
            ->pluck('id');

        DB::table('inventory_movements')
            ->whereIn('sale_id', $legacySaleIds)
            ->update(['sale_id' => null]);

        DB::table('sales')->whereIn('id', $legacySaleIds)->delete();

        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn('is_legacy_stock_out');
            $table->decimal('unit_price', 12, 2)->nullable(false)->change();
            $table->decimal('total_amount', 14, 2)->nullable(false)->change();
        });
    }
};

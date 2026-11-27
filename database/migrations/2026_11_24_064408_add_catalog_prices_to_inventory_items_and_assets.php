<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->decimal('selling_price', 12, 2)->default(0);
            $table->boolean('selling_price_is_estimated')->default(true);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->decimal('purchase_value', 14, 2)->default(0);
            $table->boolean('purchase_value_is_estimated')->default(true);
        });

        foreach ([
            'MAT-STEEL-001' => [320, false],
            'MAT-NAIL-001' => [180, true],
            'MAT-SCREW-001' => [350, true],
            'MAT-PIPE-001' => [240, false],
            'MAT-ROOF-001' => [1250, false],
            'MAT-WELD-001' => [280, false],
        ] as $sku => [$price, $isEstimated]) {
            DB::table('inventory_items')->where('sku', $sku)->update([
                'selling_price' => $price,
                'selling_price_is_estimated' => $isEstimated,
            ]);
        }

        foreach ([
            'Miller Arc Welding Machine' => 35000,
            'Honda Portable Generator' => 85000,
            'Aluminum Extension Ladder' => 15000,
            'Makita Angle Grinder' => 15000,
            'Concrete Mixer' => 65000,
        ] as $name => $purchaseValue) {
            DB::table('assets')->where('name', $name)->update([
                'purchase_value' => $purchaseValue,
                'purchase_value_is_estimated' => true,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('inventory_items', function (Blueprint $table) {
            $table->dropColumn(['selling_price', 'selling_price_is_estimated']);
        });

        Schema::table('assets', function (Blueprint $table) {
            $table->dropColumn(['purchase_value', 'purchase_value_is_estimated']);
        });
    }
};

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            if (!Schema::hasColumn('menu_items', 'track_retail_stock')) {
                $table->boolean('track_retail_stock')->default(false)->after('is_online_visible');
            }
            if (!Schema::hasColumn('menu_items', 'stock_quantity')) {
                $table->decimal('stock_quantity', 12, 2)->default(0)->after('track_retail_stock');
            }
            if (!Schema::hasColumn('menu_items', 'low_stock_threshold')) {
                $table->decimal('low_stock_threshold', 12, 2)->default(10)->after('stock_quantity');
            }
            if (!Schema::hasColumn('menu_items', 'stock_unit')) {
                $table->string('stock_unit', 30)->default('Units')->after('low_stock_threshold');
            }
            if (!Schema::hasColumn('menu_items', 'is_packaged_good')) {
                $table->boolean('is_packaged_good')->default(false)->after('stock_unit');
            }
        });
    }

    public function down(): void
    {
        Schema::table('menu_items', function (Blueprint $table) {
            $cols = array_filter(
                ['track_retail_stock', 'stock_quantity', 'low_stock_threshold', 'stock_unit', 'is_packaged_good'],
                fn ($c) => Schema::hasColumn('menu_items', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};

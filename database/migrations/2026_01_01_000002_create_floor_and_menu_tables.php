<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_areas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name', 100);
            $table->string('floor_level', 40)->default('Ground Floor');
            $table->text('description')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('restaurant_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('dining_area_id')->constrained('dining_areas')->cascadeOnDelete();
            $table->string('table_number', 30);
            $table->string('name', 80)->nullable();
            $table->unsignedSmallInteger('capacity')->default(4);
            $table->string('status', 20)->default('available')->index(); // available, occupied, reserved, cleaning, inactive
            $table->string('qr_token', 64)->unique();
            $table->integer('position_x')->default(0);
            $table->integer('position_y')->default(0);
            $table->string('shape', 20)->default('square'); // square, round, rectangle
            $table->foreignId('merged_into_table_id')->nullable()->constrained('restaurant_tables')->nullOnDelete();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['branch_id', 'table_number']);
        });

        Schema::create('menu_categories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('parent_id')->nullable()->constrained('menu_categories')->nullOnDelete();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->string('image', 255)->nullable();
            $table->string('icon', 50)->nullable();
            $table->string('color', 30)->default('orange');
            $table->string('kitchen_station', 50)->default('Main Kitchen');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->constrained('menu_categories')->restrictOnDelete();
            $table->string('sku', 40)->unique();
            $table->string('name', 150);
            $table->string('slug', 170)->unique();
            $table->text('description')->nullable();
            $table->string('image', 255)->nullable();
            $table->decimal('base_price', 12, 2);
            $table->decimal('cost_price', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->nullable();
            $table->boolean('is_tax_inclusive')->default(false);
            $table->string('kitchen_station', 50)->default('Main Kitchen');
            $table->unsignedSmallInteger('prep_time_minutes')->default(15);
            $table->unsignedSmallInteger('calories')->nullable();
            $table->boolean('is_veg')->default(false);
            $table->boolean('is_spicy')->default(false);
            $table->boolean('is_combo')->default(false);
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_available')->default(true);
            $table->boolean('is_online_visible')->default(true);
            $table->decimal('offer_price', 12, 2)->nullable();
            $table->timestamp('offer_starts_at')->nullable();
            $table->timestamp('offer_ends_at')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            $table->index(['category_id', 'is_active', 'is_available']);
        });

        Schema::create('menu_variations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->string('name', 80); // Small, Regular, Large, Family
            $table->decimal('price_adjustment', 12, 2)->default(0);
            $table->decimal('selling_price', 12, 2);
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_modifiers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('group_name', 60)->default('Add-ons');
            $table->decimal('price', 12, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('menu_item_modifiers', function (Blueprint $table) {
            $table->foreignId('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->foreignId('menu_modifier_id')->constrained('menu_modifiers')->cascadeOnDelete();
            $table->boolean('is_required')->default(false);
            $table->unsignedSmallInteger('max_selections')->default(5);
            $table->primary(['menu_item_id', 'menu_modifier_id']);
        });

        Schema::create('branch_menu_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->decimal('custom_price', 12, 2)->nullable();
            $table->boolean('is_available')->default(true);
            $table->timestamps();
            $table->unique(['branch_id', 'menu_item_id']);
        });

        Schema::create('combo_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('combo_menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->foreignId('component_menu_item_id')->constrained('menu_items')->cascadeOnDelete();
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('combo_items');
        Schema::dropIfExists('branch_menu_items');
        Schema::dropIfExists('menu_item_modifiers');
        Schema::dropIfExists('menu_modifiers');
        Schema::dropIfExists('menu_variations');
        Schema::dropIfExists('menu_items');
        Schema::dropIfExists('menu_categories');
        Schema::dropIfExists('restaurant_tables');
        Schema::dropIfExists('dining_areas');
    }
};

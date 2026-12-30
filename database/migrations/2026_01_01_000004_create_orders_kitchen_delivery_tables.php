<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->restrictOnDelete();
            $table->string('order_number', 40)->unique();
            $table->string('order_type', 20)->default('dine_in')->index(); // dine_in, takeaway, delivery, online
            $table->string('order_source', 20)->default('pos'); // pos, waiter, qr, online
            $table->string('status', 20)->default('pending')->index(); // held, pending, accepted, preparing, ready, served, completed, cancelled
            $table->foreignId('table_id')->nullable()->constrained('restaurant_tables')->nullOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('waiter_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('cashier_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('merged_parent_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->foreignId('split_from_order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->unsignedSmallInteger('guest_count')->default(1);
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('item_discount_total', 12, 2)->default(0);
            $table->decimal('order_discount_amount', 12, 2)->default(0);
            $table->string('order_discount_type', 15)->nullable(); // fixed, percent
            $table->decimal('order_discount_value', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('service_charge_rate', 5, 2)->default(0);
            $table->decimal('service_charge_amount', 12, 2)->default(0);
            $table->decimal('delivery_charge', 12, 2)->default(0);
            $table->decimal('grand_total', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance_due', 12, 2)->default(0);
            $table->string('payment_status', 25)->default('unpaid')->index(); // unpaid, partial, paid, refunded, partially_refunded
            $table->boolean('is_priority')->default(false);
            $table->boolean('bill_requested')->default(false);
            $table->text('notes')->nullable();
            $table->text('kitchen_notes')->nullable();
            $table->text('cancel_reason')->nullable();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('stock_deducted_at')->nullable();
            $table->timestamp('stock_reversed_at')->nullable();
            $table->timestamp('sent_to_kitchen_at')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('preparing_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('served_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->string('idempotency_key', 100)->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['branch_id', 'created_at']);
            $table->index(['branch_id', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('menu_item_id')->nullable()->constrained('menu_items')->nullOnDelete();
            $table->foreignId('menu_variation_id')->nullable()->constrained('menu_variations')->nullOnDelete();
            $table->string('item_name', 150);
            $table->string('variation_name', 80)->nullable();
            $table->string('kitchen_station', 50)->default('Main Kitchen');
            $table->decimal('quantity', 10, 2);
            $table->decimal('unit_price', 12, 2);
            $table->decimal('modifier_total', 12, 2)->default(0);
            $table->string('discount_type', 15)->nullable(); // fixed, percent
            $table->decimal('discount_value', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_rate', 5, 2)->default(0);
            $table->decimal('line_total', 12, 2);
            $table->string('status', 20)->default('pending'); // pending, accepted, preparing, ready, served, cancelled
            $table->text('special_instructions')->nullable();
            $table->boolean('sent_to_kitchen')->default(false);
            $table->timestamps();
        });

        Schema::create('order_item_modifiers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->foreignId('menu_modifier_id')->nullable()->constrained('menu_modifiers')->nullOnDelete();
            $table->string('modifier_name', 100);
            $table->decimal('price', 12, 2)->default(0);
            $table->unsignedSmallInteger('quantity')->default(1);
            $table->timestamps();
        });

        Schema::create('kitchen_tickets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('ticket_number', 40)->unique();
            $table->string('kitchen_station', 50)->default('Main Kitchen')->index();
            $table->string('table_label', 60)->nullable();
            $table->string('order_type', 20)->default('dine_in');
            $table->string('status', 20)->default('pending')->index(); // pending, accepted, preparing, ready, served, completed, cancelled
            $table->boolean('is_priority')->default(false);
            $table->text('notes')->nullable();
            $table->timestamp('accepted_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('kitchen_ticket_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('kitchen_ticket_id')->constrained('kitchen_tickets')->cascadeOnDelete();
            $table->foreignId('order_item_id')->constrained('order_items')->cascadeOnDelete();
            $table->string('item_name', 150);
            $table->string('variation_name', 80)->nullable();
            $table->string('modifiers_summary', 255)->nullable();
            $table->decimal('quantity', 10, 2);
            $table->text('special_instructions')->nullable();
            $table->string('status', 20)->default('pending'); // pending, accepted, preparing, ready, served, cancelled
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ready_at')->nullable();
            $table->timestamps();
        });

        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->unique()->constrained('orders')->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('delivery_zone_id')->nullable()->constrained('delivery_zones')->nullOnDelete();
            $table->foreignId('driver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 40);
            $table->text('delivery_address');
            $table->string('landmark', 160)->nullable();
            $table->decimal('delivery_charge', 12, 2)->default(0);
            $table->decimal('cod_amount', 12, 2)->default(0);
            $table->boolean('cod_collected')->default(false);
            $table->timestamp('cod_settled_at')->nullable();
            $table->string('status', 25)->default('pending')->index(); // pending, assigned, picked_up, out_for_delivery, delivered, failed, cancelled
            $table->timestamp('dispatched_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('loyalty_transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('type', 20); // earn, redeem, adjust
            $table->integer('points');
            $table->integer('balance_after');
            $table->string('description', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('customer_feedback', function (Blueprint $table) {
            $table->foreign('order_id')->references('id')->on('orders')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_feedback', function (Blueprint $table) {
            $table->dropForeign(['order_id']);
        });
        Schema::dropIfExists('loyalty_transactions');
        Schema::dropIfExists('delivery_orders');
        Schema::dropIfExists('kitchen_ticket_items');
        Schema::dropIfExists('kitchen_tickets');
        Schema::dropIfExists('order_item_modifiers');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};

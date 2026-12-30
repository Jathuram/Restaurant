<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('name', 120);
            $table->string('phone', 40)->index();
            $table->string('email', 150)->nullable()->index();
            $table->text('address')->nullable();
            $table->string('city', 80)->nullable();
            $table->date('date_of_birth')->nullable();
            $table->string('membership_level', 20)->default('bronze'); // bronze, silver, gold, platinum
            $table->integer('loyalty_points')->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->decimal('outstanding_balance', 12, 2)->default(0);
            $table->text('preferences')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('delivery_zones', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name', 100);
            $table->decimal('charge', 12, 2)->default(0);
            $table->decimal('min_order_amount', 12, 2)->default(0);
            $table->unsignedSmallInteger('estimated_minutes')->default(40);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('restaurant_table_id')->nullable()->constrained('restaurant_tables')->nullOnDelete();
            $table->string('reservation_code', 30)->unique();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 40);
            $table->string('customer_email', 150)->nullable();
            $table->unsignedSmallInteger('guest_count')->default(2);
            $table->date('reservation_date')->index();
            $table->time('start_time');
            $table->time('end_time');
            $table->decimal('deposit_amount', 12, 2)->default(0);
            $table->boolean('deposit_paid')->default(false);
            $table->string('status', 20)->default('confirmed')->index(); // pending, confirmed, seated, completed, cancelled, no_show
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['restaurant_table_id', 'reservation_date', 'status'], 'res_table_date_status_idx');
        });

        Schema::create('customer_feedback', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->unsignedBigInteger('order_id')->nullable()->index();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->string('customer_name', 120);
            $table->unsignedTinyInteger('rating')->default(5);
            $table->unsignedTinyInteger('food_rating')->nullable();
            $table->unsignedTinyInteger('service_rating')->nullable();
            $table->text('comment')->nullable();
            $table->boolean('is_public')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_feedback');
        Schema::dropIfExists('reservations');
        Schema::dropIfExists('delivery_zones');
        Schema::dropIfExists('customers');
    }
};

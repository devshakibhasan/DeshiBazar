<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number', 32)->unique();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 20);
            $table->string('customer_email', 150)->nullable();
            $table->string('division', 60);
            $table->string('district', 60);
            $table->string('area', 100)->nullable();
            $table->text('shipping_address');
            $table->enum('delivery_zone', ['inside_dhaka', 'sub_dhaka', 'outside_dhaka'])->default('inside_dhaka');
            $table->enum('payment_method', ['cod', 'bkash', 'nagad', 'card'])->default('cod');
            $table->string('payment_trx_id', 80)->nullable();
            $table->enum('payment_status', ['unpaid', 'pending_verification', 'paid'])->default('unpaid');
            $table->enum('order_status', ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'])->default('pending');
            $table->decimal('subtotal', 10, 2);
            $table->decimal('discount_amount', 10, 2)->default(0);
            $table->decimal('shipping_cost', 10, 2)->default(0);
            $table->decimal('total', 10, 2);
            $table->string('coupon_code', 40)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['order_status', 'created_at']);
            $table->index('customer_phone');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};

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
        Schema::create('lost_customers', function (Blueprint $table) {
            $table->id();
            $table->string('session_id', 120)->nullable()->index();
            $table->string('customer_phone', 20)->unique();
            $table->string('customer_name', 120)->nullable();
            $table->string('customer_email', 150)->nullable();
            $table->string('district', 60)->nullable();
            $table->string('area', 100)->nullable();
            $table->text('shipping_address')->nullable();
            $table->string('delivery_zone', 30)->nullable();
            $table->string('payment_method', 30)->nullable();
            $table->json('cart_items')->nullable();
            $table->decimal('cart_total', 10, 2)->default(0);
            $table->enum('status', ['new', 'contacted', 'recovered', 'dismissed'])->default('new');
            $table->text('admin_notes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'last_activity_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('lost_customers');
    }
};

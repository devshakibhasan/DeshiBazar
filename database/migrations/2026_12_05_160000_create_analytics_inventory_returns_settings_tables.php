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
        Schema::table('products', function (Blueprint $table): void {
            $table->decimal('cost_price', 10, 2)->nullable()->after('price');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('vat_amount', 10, 2)->default(0)->after('discount_amount');
            $table->decimal('vat_rate', 5, 2)->default(0)->after('vat_amount');
        });

        Schema::create('store_settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 80)->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });

        Schema::create('inventory_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('actor_name', 120);
            $table->integer('previous_stock');
            $table->integer('change_amount');
            $table->integer('new_stock');
            $table->string('reason', 80);
            $table->string('reference', 160)->nullable();
            $table->timestamps();

            $table->index(['product_id', 'created_at']);
        });

        Schema::create('return_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('rma_number', 40)->unique();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('order_item_id')->nullable()->constrained('order_items')->nullOnDelete();
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 120);
            $table->string('customer_phone', 25);
            $table->enum('request_type', ['refund', 'exchange'])->default('refund');
            $table->string('reason', 140);
            $table->text('details')->nullable();
            $table->decimal('refund_amount', 10, 2)->default(0);
            $table->enum('status', ['pending', 'approved', 'rejected', 'completed'])->default('pending');
            $table->boolean('restock_on_complete')->default(true);
            $table->timestamp('restocked_at')->nullable();
            $table->text('admin_note')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('return_requests');
        Schema::dropIfExists('inventory_logs');
        Schema::dropIfExists('store_settings');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['vat_amount', 'vat_rate']);
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn('cost_price');
        });
    }
};

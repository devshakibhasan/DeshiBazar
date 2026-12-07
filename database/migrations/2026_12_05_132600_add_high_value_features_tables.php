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
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('courier_name', 60)->nullable()->after('order_status');
            $table->string('tracking_code', 100)->nullable()->after('courier_name');
            $table->text('admin_notes')->nullable()->after('notes');
        });

        Schema::table('lost_customers', function (Blueprint $table): void {
            $table->foreignId('converted_order_id')
                ->nullable()
                ->after('status')
                ->constrained('orders')
                ->nullOnDelete();
        });

        Schema::create('stock_alerts', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('email', 150)->nullable();
            $table->string('phone', 20)->nullable();
            $table->enum('status', ['pending', 'notified'])->default('pending');
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();

            $table->index(['product_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('stock_alerts');

        Schema::table('lost_customers', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('converted_order_id');
        });

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn(['courier_name', 'tracking_code', 'admin_notes']);
        });
    }
};

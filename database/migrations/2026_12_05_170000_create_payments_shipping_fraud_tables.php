<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->decimal('paid_amount', 10, 2)->default(0)->after('total');
            $table->decimal('due_amount', 10, 2)->default(0)->after('paid_amount');
            $table->decimal('refunded_amount', 10, 2)->default(0)->after('due_amount');
            $table->string('payment_screenshot')->nullable()->after('payment_trx_id');
            $table->boolean('cod_reconciled')->default(false)->after('payment_status');
            $table->decimal('cod_collected_amount', 10, 2)->nullable()->after('cod_reconciled');
            $table->timestamp('cod_reconciled_at')->nullable()->after('cod_collected_amount');
            $table->string('cod_settlement_ref', 120)->nullable()->after('cod_reconciled_at');
            $table->string('courier_status', 60)->nullable()->after('tracking_code');
            $table->timestamp('courier_synced_at')->nullable()->after('courier_status');
            $table->unsignedSmallInteger('risk_score')->default(0)->after('admin_notes');
            $table->string('risk_level', 20)->default('low')->after('risk_score');
            $table->json('risk_flags')->nullable()->after('risk_level');
            $table->string('fraud_status', 20)->default('clear')->after('risk_flags');
        });

        // Backfill paid_amount & due_amount cleanly for existing orders
        DB::table('orders')->where('payment_status', 'paid')->update([
            'paid_amount' => DB::raw('total'),
            'due_amount' => 0,
        ]);
        DB::table('orders')->where('payment_status', '!=', 'paid')->update([
            'paid_amount' => 0,
            'due_amount' => DB::raw('total'),
        ]);

        Schema::create('payment_transactions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('order_number', 60)->index();
            $table->string('method', 30);
            $table->string('type', 30)->default('payment');
            $table->decimal('amount', 10, 2);
            $table->string('trx_id', 100)->nullable();
            $table->string('screenshot_path')->nullable();
            $table->string('status', 30)->default('pending');
            $table->text('notes')->nullable();
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_transactions');

        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'paid_amount',
                'due_amount',
                'refunded_amount',
                'payment_screenshot',
                'cod_reconciled',
                'cod_collected_amount',
                'cod_reconciled_at',
                'cod_settlement_ref',
                'courier_status',
                'courier_synced_at',
                'risk_score',
                'risk_level',
                'risk_flags',
                'fraud_status',
            ]);
        });
    }
};

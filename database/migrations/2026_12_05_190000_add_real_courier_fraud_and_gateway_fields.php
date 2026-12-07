<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('gateway_session_id', 120)->nullable()->after('payment_screenshot');
            $table->json('courier_api_response')->nullable()->after('courier_synced_at');
            $table->json('external_fraud_report')->nullable()->after('fraud_status');
            $table->timestamp('external_fraud_checked_at')->nullable()->after('external_fraud_report');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->dropColumn([
                'gateway_session_id',
                'courier_api_response',
                'external_fraud_report',
                'external_fraud_checked_at',
            ]);
        });
    }
};

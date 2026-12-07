<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table): void {
            $table->string('payment_method', 30)->default('cod')->change();
            $table->string('payment_status', 30)->default('unpaid')->change();
        });
    }

    public function down(): void
    {
        // Intentionally left as string so rocket, upay, partially_paid, and refunded values remain lossless.
    }
};

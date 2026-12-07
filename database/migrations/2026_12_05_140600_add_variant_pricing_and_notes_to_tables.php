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
            $table->json('variant_prices')->nullable()->after('variants');
            $table->string('custom_note_label', 120)->nullable()->after('variant_prices');
        });

        Schema::table('order_items', function (Blueprint $table): void {
            $table->string('custom_note', 250)->nullable()->after('variant');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table): void {
            $table->dropColumn('custom_note');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['variant_prices', 'custom_note_label']);
        });
    }
};

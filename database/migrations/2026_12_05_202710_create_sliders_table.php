<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sliders', function (Blueprint $table) {
            $table->id();
            $table->string('badge_icon', 20)->default('🇧🇩');
            $table->string('badge_text', 150)->nullable();
            $table->string('title_lead', 150);
            $table->string('title_accent', 150);
            $table->text('subtitle')->nullable();
            $table->string('primary_button_text', 80)->nullable();
            $table->string('primary_button_url', 255)->nullable();
            $table->string('secondary_button_text', 80)->nullable();
            $table->string('secondary_button_url', 255)->nullable();
            $table->json('stats')->nullable();               // [{value, label} x3]
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sliders');
    }
};

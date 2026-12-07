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
        Schema::create('landing_pages', function (Blueprint $table) {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 190)->unique();
            $table->enum('mode', ['single', 'multi'])->default('single');
            $table->json('product_ids');
            $table->string('badge_text', 100)->nullable();
            $table->string('headline', 220);
            $table->text('subheadline')->nullable();
            $table->string('cta_text', 80)->default('Order Now (COD)');
            $table->enum('theme_color', ['emerald', 'amber', 'rose', 'slate'])->default('emerald');
            $table->string('hero_image')->nullable();
            $table->string('video_url')->nullable();
            $table->json('features')->nullable();
            $table->timestamp('countdown_ends_at')->nullable();
            $table->boolean('show_checkout_form')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('views_count')->default(0);
            $table->unsignedBigInteger('orders_count')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'mode']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('landing_pages');
    }
};

<?php

namespace Database\Factories;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Product>
 */
class ProductFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $name = ucwords(fake()->unique()->words(3, true));
        $price = fake()->numberBetween(450, 8500);

        return [
            'category_id' => Category::factory(),
            'name' => $name,
            'slug' => Str::slug($name).'-'.fake()->unique()->numberBetween(100, 999),
            'sku' => 'DB-'.strtoupper(fake()->bothify('??-####')),
            'short_description' => fake()->sentence(12),
            'description' => fake()->paragraphs(3, true),
            'price' => $price,
            'compare_price' => $price + fake()->numberBetween(200, 1200),
            'stock' => fake()->numberBetween(5, 80),
            'badge' => fake()->randomElement(['Hot', 'New', 'Sale', null]),
            'image' => '/images/products/earbuds.svg',
            'gallery' => ['/images/products/earbuds.svg'],
            'specs' => ['Origin' => 'Bangladesh', 'Warranty' => '6 Months'],
            'is_featured' => true,
            'is_active' => true,
            'views_count' => fake()->numberBetween(10, 500),
        ];
    }
}

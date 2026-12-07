<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Fashion & Jamdani',
                'slug' => 'fashion-jamdani',
                'icon' => '🧵',
                'image' => '/images/products/jamdani.svg',
                'description' => 'Handwoven Dhakai Jamdani, festive Panjabis, and curated ethnic wear.',
                'is_featured' => true,
                'sort_order' => 1,
            ],
            [
                'name' => 'Electronics & Gadgets',
                'slug' => 'electronics-gadgets',
                'icon' => '🎧',
                'image' => '/images/products/earbuds.svg',
                'description' => 'Smartwatches, ANC audio, power accessories, and daily tech.',
                'is_featured' => true,
                'sort_order' => 2,
            ],
            [
                'name' => 'Organic & Deshi Food',
                'slug' => 'organic-food',
                'icon' => '🍯',
                'image' => '/images/products/honey.svg',
                'description' => 'Sundarbans raw honey, Bogura shahi ghee, and farm-fresh essentials.',
                'is_featured' => true,
                'sort_order' => 3,
            ],
            [
                'name' => 'Home & Living',
                'slug' => 'home-living',
                'icon' => '🛋️',
                'image' => '/images/products/kantha.svg',
                'description' => 'Nakshi Kantha quilts, Sylhet cane craft, and warm ambient decor.',
                'is_featured' => true,
                'sort_order' => 4,
            ],
            [
                'name' => 'Beauty & Care',
                'slug' => 'beauty-care',
                'icon' => '✨',
                'image' => '/images/products/serum.svg',
                'description' => 'Botanical skincare, herbal hair oils, and clean daily self-care.',
                'is_featured' => true,
                'sort_order' => 5,
            ],
            [
                'name' => 'Leather & Footwear',
                'slug' => 'leather-footwear',
                'icon' => '👞',
                'image' => '/images/products/bag.svg',
                'description' => 'Full-grain Savar leather bags, wallets, and handcrafted loafers.',
                'is_featured' => true,
                'sort_order' => 6,
            ],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(['slug' => $category['slug']], $category);
        }
    }
}

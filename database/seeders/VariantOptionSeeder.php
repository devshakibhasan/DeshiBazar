<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\VariantOption;
use Illuminate\Database\Seeder;

class VariantOptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = Category::all()->keyBy('slug');

        $slugAliases = [
            'fashion-jamdani' => 'fashion',
            'electronics-gadgets' => 'electronics',
            'leather-footwear' => 'footwear',
        ];

        $resolveCategory = function (?string $slug) use ($categories, $slugAliases): ?int {
            if (! $slug) {
                return null;
            }
            $cat = $categories->get($slug) ?? $categories->get($slugAliases[$slug] ?? '');

            return $cat?->id;
        };

        $presets = [
            [
                'name' => 'Apparel Sizes (M–XXL)',
                'group_label' => 'Size',
                'category_slug' => 'fashion',
                'values' => ['M', 'L', 'XL', 'XXL'],
                'price_rules' => null,
                'custom_note_label' => 'Alteration / Chest Fit Note (Optional)',
                'sort_order' => 1,
            ],
            [
                'name' => 'Apparel Colors',
                'group_label' => 'Color',
                'category_slug' => 'fashion',
                'values' => ['Ivory White', 'Midnight Navy', 'Forest Green', 'Royal Emerald'],
                'price_rules' => null,
                'custom_note_label' => null,
                'sort_order' => 2,
            ],
            [
                'name' => 'Sharee Blouse & Gift Pack',
                'group_label' => 'Blouse Option',
                'category_slug' => 'fashion',
                'values' => ['Unstitched Blouse (Included)', 'Tailored Blouse'],
                'price_rules' => ['Tailored Blouse' => '+650'],
                'custom_note_label' => 'Blouse Measurement / Tailoring Note (Optional)',
                'sort_order' => 3,
            ],
            [
                'name' => 'Footwear EU Sizes (40–44)',
                'group_label' => 'EU Size',
                'category_slug' => 'footwear',
                'values' => ['EU 40', 'EU 41', 'EU 42', 'EU 43', 'EU 44'],
                'price_rules' => null,
                'custom_note_label' => null,
                'sort_order' => 4,
            ],
            [
                'name' => 'Leather Shades',
                'group_label' => 'Leather Color',
                'category_slug' => 'footwear',
                'values' => ['Dark Espresso', 'Tan Vintage', 'Classic Black'],
                'price_rules' => null,
                'custom_note_label' => 'Name Monogram / Leather Engraving (Optional)',
                'sort_order' => 5,
            ],
            [
                'name' => 'Gadget Finish Colors',
                'group_label' => 'Color',
                'category_slug' => 'electronics',
                'values' => ['Obsidian Black', 'Pearl White', 'Silver Grey', 'Rose Gold'],
                'price_rules' => null,
                'custom_note_label' => null,
                'sort_order' => 6,
            ],
            [
                'name' => 'Electronics Warranty Tiers',
                'group_label' => 'Warranty Plan',
                'category_slug' => 'electronics',
                'values' => ['12M Official Warranty', '24M Extended Care'],
                'price_rules' => ['24M Extended Care' => '+300'],
                'custom_note_label' => null,
                'sort_order' => 7,
            ],
            [
                'name' => 'Smart Watch Straps',
                'group_label' => 'Strap Type',
                'category_slug' => 'electronics',
                'values' => ['Silicone Sport', 'Milanese Metal', 'Genuine Leather'],
                'price_rules' => ['Milanese Metal' => '+450', 'Genuine Leather' => '+350'],
                'custom_note_label' => null,
                'sort_order' => 8,
            ],
            [
                'name' => 'Organic Food Pack Weights',
                'group_label' => 'Pack',
                'category_slug' => 'organic-food',
                'values' => ['500g Jar', '250g Jar', '1kg Family Jar'],
                'price_rules' => ['500g Jar' => '850', '250g Jar' => '480', '1kg Family Jar' => '1550'],
                'custom_note_label' => null,
                'sort_order' => 9,
            ],
            [
                'name' => 'Beauty Bottle Volumes',
                'group_label' => 'Bottle Size',
                'category_slug' => 'beauty-care',
                'values' => ['30ml Standard', '50ml Value Bottle', '2x30ml Twin Pack'],
                'price_rules' => ['30ml Standard' => '680', '50ml Value Bottle' => '990', '2x30ml Twin Pack' => '1240'],
                'custom_note_label' => null,
                'sort_order' => 10,
            ],
            [
                'name' => 'Nakshi Kantha Bed Sizes',
                'group_label' => 'Bed Size',
                'category_slug' => 'home-living',
                'values' => ['King (7.5x8 ft)', 'Queen (6x7.5 ft)', 'Single (5x7 ft)'],
                'price_rules' => ['King (7.5x8 ft)' => '3400', 'Queen (6x7.5 ft)' => '2950', 'Single (5x7 ft)' => '2400'],
                'custom_note_label' => 'Custom Embroidery Color Note (Optional)',
                'sort_order' => 11,
            ],
        ];

        foreach ($presets as $item) {
            $categoryId = $resolveCategory($item['category_slug']);
            unset($item['category_slug']);
            $item['category_id'] = $categoryId;
            $item['is_active'] = true;

            VariantOption::updateOrCreate(['name' => $item['name']], $item);
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = Category::all()->keyBy('slug');

        $products = [
            [
                'category_slug' => 'fashion-jamdani',
                'name' => 'Dhakai Jamdani Sharee — Royal Emerald & Gold',
                'slug' => 'dhakai-jamdani-sharee-royal-emerald',
                'sku' => 'DB-FAS-1001',
                'short_description' => '84-count handloom muslin Jamdani woven by Narayanganj master artisans.',
                'description' => "Crafted over 18 days on traditional pit looms in Rupganj, Narayanganj, this Royal Emerald Dhakai Jamdani Sharee features intricate gold zari geometric motifs.\n\nIncludes matching unstitched blouse piece. Breathable pure cotton-silk blend ideal for Eid, weddings, and Pohela Boishakh celebrations.",
                'price' => 6800,
                'compare_price' => 8500,
                'stock' => 14,
                'badge' => 'Deshi Craft',
                'image' => '/images/products/jamdani.svg',
                'gallery' => ['/images/products/jamdani.svg', '/images/products/jamdani-detail.svg', '/images/products/jamdani-pack.svg'],
                'specs' => ['Origin' => 'Rupganj, Narayanganj', 'Count' => '84 Count Muslin', 'Length' => '12 Haat + Blouse', 'Care' => 'Dry Clean Only'],
                'variants' => [
                    'Weave Color' => ['Royal Emerald & Gold', 'Crimson Maroon & Gold'],
                    'Blouse Option' => ['Unstitched Blouse (Included)', 'Tailored Blouse'],
                    'Gift Pack' => ['Standard Pack', 'Eid Velvet Box'],
                ],
                'variant_prices' => [
                    'Tailored Blouse' => '+650',
                    'Eid Velvet Box' => '+250',
                ],
                'custom_note_label' => 'Blouse Measurement / Tailoring Note (Optional)',
                'is_featured' => true,
                'views_count' => 420,
            ],
            [
                'category_slug' => 'fashion-jamdani',
                'name' => 'Premium Cotton Panjabi — Eid Heritage Cut',
                'slug' => 'premium-cotton-panjabi-eid-heritage',
                'sku' => 'DB-FAS-1002',
                'short_description' => 'Combed 100% Egyptian cotton slim-fit Panjabi with subtle collar embroidery.',
                'description' => "Tailored for Bangladesh's warm festive season with breathable mercerized cotton, hidden side pockets, and artisan threadwork along the placket and mandarin collar.",
                'price' => 2250,
                'compare_price' => 2800,
                'stock' => 38,
                'badge' => 'Hot',
                'image' => '/images/products/panjabi.svg',
                'gallery' => ['/images/products/panjabi.svg', '/images/products/panjabi-detail.svg', '/images/products/panjabi-pack.svg'],
                'specs' => ['Fabric' => '100% Combed Cotton', 'Fit' => 'Modern Tailored', 'Sizes' => 'M, L, XL, XXL', 'Wash' => 'Gentle Cold Wash'],
                'variants' => ['Size' => ['M', 'L', 'XL', 'XXL'], 'Color' => ['Ivory White', 'Midnight Navy', 'Forest Green']],
                'custom_note_label' => 'Alteration / Chest Fit Note (Optional)',
                'is_featured' => true,
                'views_count' => 365,
            ],
            [
                'category_slug' => 'electronics-gadgets',
                'name' => 'DeshiTech ANC Wireless Earbuds Pro',
                'slug' => 'deshitech-anc-wireless-earbuds-pro',
                'sku' => 'DB-ELC-2001',
                'short_description' => '38dB Active Noise Cancellation, 32-hour battery & USB-C fast charging.',
                'description' => "Engineered for Dhaka's busy commute. Features dual-mic ENC for crystal-clear voice calls, IPX5 splash resistance for monsoon weather, and low-latency gaming mode.",
                'price' => 2490,
                'compare_price' => 3200,
                'stock' => 45,
                'badge' => 'New',
                'image' => '/images/products/earbuds.svg',
                'gallery' => ['/images/products/earbuds.svg', '/images/products/earbuds-detail.svg', '/images/products/earbuds-pack.svg'],
                'specs' => ['Bluetooth' => 'v5.4', 'Battery' => '32 Hours Total', 'Charging' => 'USB-C Fast Charge', 'Warranty' => '12 Months Official'],
                'variants' => [
                    'Color' => ['Obsidian Black', 'Pearl White'],
                    'Warranty Plan' => ['12M Official Warranty', '24M Extended Care'],
                ],
                'variant_prices' => [
                    '24M Extended Care' => '+300',
                ],
                'is_featured' => true,
                'views_count' => 512,
            ],
            [
                'category_slug' => 'electronics-gadgets',
                'name' => 'AMOLED Smart Watch — Bangla Watchface Edition',
                'slug' => 'amoled-smart-watch-bangla-edition',
                'sku' => 'DB-ELC-2002',
                'short_description' => '1.43" Vivid AMOLED display, Bluetooth calling, SpO2 & Bangla calendar alerts.',
                'description' => 'Track heart rate, sleep, and daily steps with a crisp 60Hz AMOLED screen. Supports Bluetooth calling, Bangla/English notifications, and 7-day battery backup.',
                'price' => 3850,
                'compare_price' => 4500,
                'stock' => 24,
                'badge' => 'Sale',
                'image' => '/images/products/smartwatch.svg',
                'gallery' => ['/images/products/smartwatch.svg', '/images/products/smartwatch-detail.svg', '/images/products/smartwatch-pack.svg'],
                'specs' => ['Display' => '1.43" AMOLED', 'Waterproof' => 'IP68', 'Battery' => 'Up to 7 Days', 'Warranty' => '12 Months'],
                'variants' => [
                    'Case Color' => ['Matte Black', 'Silver Grey', 'Rose Gold'],
                    'Strap Type' => ['Silicone Sport', 'Milanese Metal', 'Genuine Leather'],
                ],
                'variant_prices' => [
                    'Milanese Metal' => '+450',
                    'Genuine Leather' => '+350',
                ],
                'is_featured' => true,
                'views_count' => 298,
            ],
            [
                'category_slug' => 'organic-food',
                'name' => 'Sundarbans Raw Forest Honey (500g Jar)',
                'slug' => 'sundarbans-raw-forest-honey-500g',
                'sku' => 'DB-ORG-3001',
                'short_description' => '100% pure, unprocessed Khalisha floral honey harvested from Satkhira.',
                'description' => 'Lab-tested raw mangrove honey collected ethically by traditional Mouals in the Sundarbans region. Zero added sugar, zero heat pasteurization—packed in sterilized glass jars.',
                'price' => 850,
                'compare_price' => 1050,
                'stock' => 75,
                'badge' => 'Organic',
                'image' => '/images/products/honey.svg',
                'gallery' => ['/images/products/honey.svg', '/images/products/honey-detail.svg', '/images/products/honey-pack.svg'],
                'specs' => ['Source' => 'Satkhira, Sundarbans', 'Net Weight' => '500g Glass Jar', 'Purity' => '100% Unfiltered', 'Shelf Life' => '24 Months'],
                'variants' => ['Pack' => ['500g Jar', '250g Jar', '1kg Family Jar']],
                'variant_prices' => ['500g Jar' => '850', '250g Jar' => '480', '1kg Family Jar' => '1550'],
                'is_featured' => true,
                'views_count' => 610,
            ],
            [
                'category_slug' => 'organic-food',
                'name' => 'Bogura Premium Shahi Danadar Ghee (500g)',
                'slug' => 'bogura-premium-shahi-danadar-ghee',
                'sku' => 'DB-ORG-3002',
                'short_description' => 'Aromatic grainy cow milk ghee slow-churned in traditional Bogura style.',
                'description' => 'Prepared from grass-fed local cow butter in small batches for authentic aroma and granular danadar texture—ideal for biriyani, polao, and morning paratha.',
                'price' => 1150,
                'compare_price' => 1350,
                'stock' => 42,
                'badge' => 'Hot',
                'image' => '/images/products/ghee.svg',
                'gallery' => ['/images/products/ghee.svg', '/images/products/ghee-detail.svg', '/images/products/ghee-pack.svg'],
                'specs' => ['Origin' => 'Bogura, Bangladesh', 'Net Weight' => '500g', 'Ingredients' => '100% Pure Milk Fat', 'Preservatives' => 'None'],
                'variants' => ['Pack' => ['500g Jar', '250g Jar', '1kg Tin']],
                'variant_prices' => ['500g Jar' => '1150', '250g Jar' => '620', '1kg Tin' => '2150'],
                'is_featured' => false,
                'views_count' => 289,
            ],
            [
                'category_slug' => 'home-living',
                'name' => 'Nakshi Kantha Hand-Stitched King Bed Cover',
                'slug' => 'nakshi-kantha-hand-stitched-bed-cover',
                'sku' => 'DB-HOM-4001',
                'short_description' => 'Authentic Rajshahi folk embroidery quilted on soft 3-layer cotton.',
                'description' => 'Handmade by rural women cooperatives in Rajshahi, each Nakshi Kantha takes weeks of detailed running-stitch artistry and tells a vibrant story of Bengal heritage.',
                'price' => 3400,
                'compare_price' => 4200,
                'stock' => 18,
                'badge' => 'Deshi Craft',
                'image' => '/images/products/kantha.svg',
                'gallery' => ['/images/products/kantha.svg', '/images/products/kantha-detail.svg', '/images/products/kantha-pack.svg'],
                'specs' => ['Origin' => 'Rajshahi', 'Size' => 'King (7.5 ft × 8 ft)', 'Material' => '100% Cotton', 'Pillow Covers' => '2 Matching Included'],
                'variants' => [
                    'Bed Size' => ['King (7.5x8 ft)', 'Queen (6x7.5 ft)', 'Single (5x7 ft)'],
                    'Stitch Theme' => ['Crimson Red', 'Indigo Blue', 'Earthy Multi'],
                ],
                'variant_prices' => ['King (7.5x8 ft)' => '3400', 'Queen (6x7.5 ft)' => '2950', 'Single (5x7 ft)' => '2400'],
                'custom_note_label' => 'Custom Embroidery Color Note (Optional)',
                'is_featured' => true,
                'views_count' => 330,
            ],
            [
                'category_slug' => 'home-living',
                'name' => 'Sylhet Cane & Bamboo Ambient Table Lamp',
                'slug' => 'sylhet-cane-bamboo-ambient-lamp',
                'sku' => 'DB-HOM-4002',
                'short_description' => 'Hand-woven eco-friendly bamboo lampshade with warm LED E27 bulb included.',
                'description' => 'Brings warm artisanal character to bedrooms, study desks, and living rooms. Treated against moisture and fitted with a 2-pin BD plug and inline switch.',
                'price' => 1650,
                'compare_price' => 2100,
                'stock' => 22,
                'badge' => 'New',
                'image' => '/images/products/lamp.svg',
                'gallery' => ['/images/products/lamp.svg', '/images/products/lamp-detail.svg', '/images/products/lamp-pack.svg'],
                'specs' => ['Material' => 'Seasoned Sylhet Cane', 'Height' => '14 Inches', 'Bulb' => '7W Warm LED Included', 'Plug' => 'BD 2-Pin AC'],
                'variants' => [
                    'LED Bulb Tone' => ['Warm Yellow (2700K)', 'Daylight White (6500K)', '3-Mode Dimmable LED'],
                    'Cane Finish' => ['Natural Cane', 'Smoked Walnut'],
                ],
                'variant_prices' => ['3-Mode Dimmable LED' => '+250'],
                'is_featured' => false,
                'views_count' => 195,
            ],
            [
                'category_slug' => 'beauty-care',
                'name' => 'Botanical Neem & Turmeric Glow Serum (30ml)',
                'slug' => 'botanical-neem-turmeric-glow-serum',
                'sku' => 'DB-BTY-5001',
                'short_description' => 'Lightweight niacinamide + deshi turmeric extract formulated for humid weather.',
                'description' => 'Non-sticky, fast-absorbing daily serum designed for South Asian skin tones. Helps calm blemishes, brighten uneven tone, and protect moisture barrier without oiliness.',
                'price' => 680,
                'compare_price' => 890,
                'stock' => 60,
                'badge' => 'Sale',
                'image' => '/images/products/serum.svg',
                'gallery' => ['/images/products/serum.svg', '/images/products/serum-detail.svg', '/images/products/serum-pack.svg'],
                'specs' => ['Volume' => '30ml Dropper', 'Key Actives' => 'Niacinamide 5%, Neem', 'Skin Type' => 'All / Humid Climate', 'Paraben Free' => 'Yes'],
                'variants' => ['Bottle Size' => ['30ml Standard', '50ml Value Bottle', '2x30ml Twin Pack']],
                'variant_prices' => ['30ml Standard' => '680', '50ml Value Bottle' => '990', '2x30ml Twin Pack' => '1240'],
                'is_featured' => true,
                'views_count' => 410,
            ],
            [
                'category_slug' => 'beauty-care',
                'name' => 'Natural Herbal Hair Growth Oil (200ml)',
                'slug' => 'natural-herbal-hair-growth-oil-200ml',
                'sku' => 'DB-BTY-5002',
                'short_description' => 'Cold-pressed coconut, black seed (Kalojira), amloki & bhringraj infusion.',
                'description' => 'Slow-infused herbal scalp nourishment free from mineral oil and artificial fragrance. Strengthens roots and reduces seasonal hair fall.',
                'price' => 540,
                'compare_price' => 650,
                'stock' => 55,
                'badge' => 'Popular',
                'image' => '/images/products/hairoil.svg',
                'gallery' => ['/images/products/hairoil.svg', '/images/products/hairoil-detail.svg', '/images/products/hairoil-pack.svg'],
                'specs' => ['Volume' => '200ml', 'Base' => 'Cold-Pressed Coconut', 'Herbs' => 'Kalojira, Amloki, Methi', 'Mineral Oil' => '0%'],
                'variants' => ['Bottle Size' => ['200ml Standard', '100ml Trial', '400ml Family Bottle']],
                'variant_prices' => ['200ml Standard' => '540', '100ml Trial' => '320', '400ml Family Bottle' => '950'],
                'is_featured' => false,
                'views_count' => 260,
            ],
            [
                'category_slug' => 'leather-footwear',
                'name' => 'Savar Full-Grain Leather Messenger Bag',
                'slug' => 'savar-full-grain-leather-messenger-bag',
                'sku' => 'DB-LTH-6001',
                'short_description' => 'Fits 15.6" laptop, solid brass buckles, and export-grade cowhide leather.',
                'description' => 'Crafted in Savar using vegetable-tanned full-grain cowhide that develops a rich patina over time. Padded laptop compartment, YKK zippers, and adjustable shoulder strap.',
                'price' => 4200,
                'compare_price' => 5200,
                'stock' => 16,
                'badge' => 'Hot',
                'image' => '/images/products/bag.svg',
                'gallery' => ['/images/products/bag.svg', '/images/products/bag-detail.svg', '/images/products/bag-pack.svg'],
                'specs' => ['Material' => '100% Full-Grain Cowhide', 'Laptop Fit' => 'Up to 15.6 inch', 'Hardware' => 'Antique Brass + YKK', 'Warranty' => '2 Years Stitching'],
                'variants' => [
                    'Leather Color' => ['Dark Espresso', 'Tan Vintage', 'Classic Black'],
                    'Laptop Fit' => ['15.6 inch Standard', '14 inch Compact'],
                ],
                'variant_prices' => ['15.6 inch Standard' => '4200', '14 inch Compact' => '3900'],
                'custom_note_label' => 'Name Monogram / Leather Engraving (Optional)',
                'is_featured' => true,
                'views_count' => 380,
            ],
            [
                'category_slug' => 'leather-footwear',
                'name' => 'Handcrafted Leather Loafer — Tan Brown',
                'slug' => 'handcrafted-leather-loafer-tan-brown',
                'sku' => 'DB-LTH-6002',
                'short_description' => 'Cushioned memory-foam insole with flexible anti-slip TPR outsole.',
                'description' => 'Versatile smart-casual loafers made for Dhaka offices and weekend outings. Breathable leather lining keeps feet comfortable all day.',
                'price' => 2890,
                'compare_price' => 3400,
                'stock' => 30,
                'badge' => 'New',
                'image' => '/images/products/loafer.svg',
                'gallery' => ['/images/products/loafer.svg', '/images/products/loafer-detail.svg', '/images/products/loafer-pack.svg'],
                'specs' => ['Upper' => 'Genuine Crust Leather', 'Sole' => 'Anti-Slip TPR', 'Sizes' => 'EU 40 – 44', 'Origin' => 'Dhaka, Bangladesh'],
                'variants' => ['EU Size' => ['EU 40', 'EU 41', 'EU 42', 'EU 43', 'EU 44'], 'Color' => ['Tan Brown', 'Classic Black']],
                'is_featured' => false,
                'views_count' => 215,
            ],
        ];

        $slugAliases = [
            'fashion-jamdani' => 'fashion',
            'electronics-gadgets' => 'electronics',
            'leather-footwear' => 'footwear',
        ];

        foreach ($products as $item) {
            $slugKey = $item['category_slug'];
            $category = $categories->get($slugKey) ?? $categories->get($slugAliases[$slugKey] ?? '');
            if (! $category) {
                continue;
            }

            unset($item['category_slug']);
            $item['category_id'] = $category->id;
            $item['is_active'] = true;

            $existing = Product::where('sku', $item['sku'])->first()
                ?? Product::where('slug', $item['slug'])->first();

            if ($existing) {
                $existing->update([
                    'variants' => $item['variants'] ?? null,
                    'variant_prices' => $item['variant_prices'] ?? null,
                    'custom_note_label' => $item['custom_note_label'] ?? null,
                ]);
            } else {
                Product::create($item);
            }
        }
    }
}

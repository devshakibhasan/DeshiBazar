<?php

namespace Database\Seeders;

use App\Models\Slider;
use Illuminate\Database\Seeder;

class SliderSeeder extends Seeder
{
    public function run(): void
    {
        Slider::truncate();

        $rows = [
            [
                'badge_icon' => '🇧🇩',
                'badge_text' => 'Curated for Bangladesh • 64 Districts Delivery',
                'title_lead' => 'Crafted Heritage Meets',
                'title_accent' => 'Modern Living',
                'subtitle' => 'Shop authentic Dhakai Jamdani, Savar full-grain leather, Sundarbans organic honey, and smart ANC tech—with Cash on Delivery, bKash & Nagad checkout.',
                'primary_button_text'   => 'Explore Collection',
                'primary_button_url'    => '/shop',
                'secondary_button_text' => '📦 Track My Order',
                'secondary_button_url'  => '/order/track',
                'stats' => [
                    ['value' => '৳60',  'label' => 'Dhaka Express Delivery'],
                    ['value' => '64',   'label' => 'Districts Nationwide'],
                    ['value' => '100%', 'label' => 'COD & bKash Verified'],
                ],
                'sort_order' => 1,
                'is_active'  => true,
            ],
            [
                'badge_icon' => '🎉',
                'badge_text' => 'Eid Special • Use Code EID20',
                'title_lead' => 'Festive Savings Up To',
                'title_accent' => '20% Off',
                'subtitle' => 'Celebrate with handpicked Panjabi, Jamdani sarees, leather wallets and gift hampers. Flat ৳100 off with DHAKA100 on every order above ৳1,500.',
                'primary_button_text'   => 'Shop Festive Deals',
                'primary_button_url'    => '/shop?sort=popular',
                'secondary_button_text' => 'View All Categories',
                'secondary_button_url'  => '/shop',
                'stats' => [
                    ['value' => '20%',  'label' => 'Eid Discount'],
                    ['value' => '৳100', 'label' => 'Flat Off with DHAKA100'],
                    ['value' => '48h',  'label' => 'Nationwide Delivery'],
                ],
                'sort_order' => 2,
                'is_active'  => true,
            ],
            [
                'badge_icon' => '🚚',
                'badge_text' => 'Free Delivery Over ৳3,000',
                'title_lead' => 'Authentic Local',
                'title_accent' => 'Craftsmanship',
                'subtitle' => 'Handwoven textiles, artisanal leather, and traditional sweets sourced straight from the makers — delivered to your door across Bangladesh.',
                'primary_button_text'   => 'Browse Heritage Collection',
                'primary_button_url'    => '/shop?category=jamdani',
                'secondary_button_text' => 'See Flash Deals',
                'secondary_button_url'  => '/shop?sort=discount',
                'stats' => [
                    ['value' => '10K+', 'label' => 'Happy Customers'],
                    ['value' => '4.9★', 'label' => 'Average Rating'],
                    ['value' => '7 Day','label' => 'Easy Return'],
                ],
                'sort_order' => 3,
                'is_active'  => true,
            ],
        ];

        foreach ($rows as $row) {
            Slider::create($row);
        }
    }
}

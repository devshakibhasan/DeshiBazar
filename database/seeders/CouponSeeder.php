<?php

namespace Database\Seeders;

use App\Models\Coupon;
use Illuminate\Database\Seeder;

class CouponSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $coupons = [
            [
                'code' => 'EID20',
                'type' => 'percent',
                'value' => 20,
                'min_order' => 1500,
                'max_uses' => 500,
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ],
            [
                'code' => 'DHAKA100',
                'type' => 'fixed',
                'value' => 100,
                'min_order' => 800,
                'max_uses' => 1000,
                'expires_at' => now()->addMonths(6),
                'is_active' => true,
            ],
            [
                'code' => 'WELCOME10',
                'type' => 'percent',
                'value' => 10,
                'min_order' => 500,
                'max_uses' => null,
                'expires_at' => now()->addYear(),
                'is_active' => true,
            ],
        ];

        foreach ($coupons as $coupon) {
            Coupon::updateOrCreate(['code' => $coupon['code']], $coupon);
        }
    }
}

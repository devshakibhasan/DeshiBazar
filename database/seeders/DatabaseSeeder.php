<?php

namespace Database\Seeders;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@deshibazar.com'],
            [
                'name' => 'Tariqul Islam (Admin)',
                'phone' => '01711000001',
                'role' => 'admin',
                'division' => 'Dhaka',
                'district' => 'Dhaka',
                'address' => 'House 24, Road 11, Banani, Dhaka 1213',
                'password' => Hash::make('password'),
            ]
        );

        $customer = User::updateOrCreate(
            ['email' => 'customer@deshibazar.com'],
            [
                'name' => 'Nusrat Jahan',
                'phone' => '01819000002',
                'role' => 'customer',
                'division' => 'Chattogram',
                'district' => 'Chattogram',
                'address' => 'Flat 4B, Nasirabad Housing Society, Chattogram',
                'password' => Hash::make('password'),
            ]
        );

        $this->call([
            CategorySeeder::class,
            ProductSeeder::class,
            CouponSeeder::class,
        ]);

        $products = Product::take(4)->get();

        if (Order::count() === 0 && $products->count() >= 2) {
            $sampleOrders = [
                [
                    'order_number' => 'DB-2026-1001',
                    'user_id' => $customer->id,
                    'customer_name' => $customer->name,
                    'customer_phone' => $customer->phone,
                    'customer_email' => $customer->email,
                    'division' => 'Chattogram',
                    'district' => 'Chattogram',
                    'area' => 'Nasirabad',
                    'shipping_address' => $customer->address,
                    'delivery_zone' => 'outside_dhaka',
                    'payment_method' => 'bkash',
                    'payment_trx_id' => 'BK9X42MPL7',
                    'payment_status' => 'paid',
                    'order_status' => 'delivered',
                    'product' => $products[0],
                    'qty' => 1,
                    'shipping' => 0,
                    'days_ago' => 3,
                ],
                [
                    'order_number' => 'DB-2026-1002',
                    'user_id' => null,
                    'customer_name' => 'Mahmudul Hasan',
                    'customer_phone' => '01912554433',
                    'customer_email' => 'mahmud@example.com',
                    'division' => 'Dhaka',
                    'district' => 'Dhaka',
                    'area' => 'Dhanmondi',
                    'shipping_address' => 'Road 7A, House 18, Dhanmondi, Dhaka',
                    'delivery_zone' => 'inside_dhaka',
                    'payment_method' => 'cod',
                    'payment_trx_id' => null,
                    'payment_status' => 'unpaid',
                    'order_status' => 'processing',
                    'product' => $products[2],
                    'qty' => 2,
                    'shipping' => 0,
                    'days_ago' => 1,
                ],
                [
                    'order_number' => 'DB-2026-1003',
                    'user_id' => null,
                    'customer_name' => 'Farhana Yasmin',
                    'customer_phone' => '01675889900',
                    'customer_email' => null,
                    'division' => 'Sylhet',
                    'district' => 'Sylhet',
                    'area' => 'Zindabazar',
                    'shipping_address' => 'Amberkhana Point, Sylhet',
                    'delivery_zone' => 'outside_dhaka',
                    'payment_method' => 'nagad',
                    'payment_trx_id' => 'NG7712KPL',
                    'payment_status' => 'pending_verification',
                    'order_status' => 'pending',
                    'product' => $products[1],
                    'qty' => 1,
                    'shipping' => 120,
                    'days_ago' => 0,
                ],
            ];

            foreach ($sampleOrders as $row) {
                $product = $row['product'];
                $subtotal = (float) $product->price * $row['qty'];
                $order = Order::create([
                    'order_number' => $row['order_number'],
                    'user_id' => $row['user_id'],
                    'customer_name' => $row['customer_name'],
                    'customer_phone' => $row['customer_phone'],
                    'customer_email' => $row['customer_email'],
                    'division' => $row['division'],
                    'district' => $row['district'],
                    'area' => $row['area'],
                    'shipping_address' => $row['shipping_address'],
                    'delivery_zone' => $row['delivery_zone'],
                    'payment_method' => $row['payment_method'],
                    'payment_trx_id' => $row['payment_trx_id'],
                    'payment_status' => $row['payment_status'],
                    'order_status' => $row['order_status'],
                    'subtotal' => $subtotal,
                    'discount_amount' => 0,
                    'shipping_cost' => $row['shipping'],
                    'total' => $subtotal + $row['shipping'],
                    'created_at' => now()->subDays($row['days_ago']),
                    'updated_at' => now()->subDays($row['days_ago']),
                ]);

                OrderItem::create([
                    'order_id' => $order->id,
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'product_image' => $product->image,
                    'unit_price' => $product->price,
                    'quantity' => $row['qty'],
                    'line_total' => $subtotal,
                ]);
            }
        }

        if (Review::count() === 0) {
            foreach ($products as $product) {
                Review::create([
                    'product_id' => $product->id,
                    'user_id' => $customer->id,
                    'author_name' => 'Nusrat Jahan',
                    'rating' => 5,
                    'comment' => 'Outstanding quality and super fast delivery to Chattogram! Packaging was neat and authentic.',
                    'is_approved' => true,
                ]);
            }
        }
    }
}

<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Vendor;
use App\Models\VendorProduct;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        Customer::updateOrCreate(
            ['email' => 'alex@example.com'],
            ['name' => 'Alex Rivera (Standard)', 'is_loyalty_member' => false]
        );

        Customer::updateOrCreate(
            ['email' => 'maya.vip@example.com'],
            ['name' => 'Maya Chen (Loyalty Member)', 'is_loyalty_member' => true]
        );

        $electronics = Category::updateOrCreate(
            ['slug' => 'electronics'],
            ['name' => 'Electronics']
        );
        $office = Category::updateOrCreate(
            ['slug' => 'home-office'],
            ['name' => 'Home & Office']
        );
        $accessories = Category::updateOrCreate(
            ['slug' => 'accessories'],
            ['name' => 'Accessories']
        );

        $techHub = Vendor::updateOrCreate(
            ['email' => 'orders@techhub.example'],
            ['name' => 'TechHub Direct']
        );
        $valueMart = Vendor::updateOrCreate(
            ['email' => 'fulfillment@valuemart.example'],
            ['name' => 'ValueMart Supply']
        );
        $primeGoods = Vendor::updateOrCreate(
            ['email' => 'dispatch@primegoods.example'],
            ['name' => 'PrimeGoods Co.']
        );

        $catalog = [
            [
                'sku' => 'EL-HDPH-01',
                'name' => 'Noise-Canceling Wireless Headphones',
                'category' => $electronics,
                'description' => 'Over-ear Bluetooth 5.3 headphones with 40-hour battery life.',
                'offers' => [
                    [$techHub, 189.00, 25],
                    [$valueMart, 174.50, 18],
                    [$primeGoods, 195.00, 30],
                ],
            ],
            [
                'sku' => 'EL-KBRD-02',
                'name' => 'Mechanical Tactile Keyboard',
                'category' => $electronics,
                'description' => 'Hot-swappable 75% aluminum mechanical keyboard with USB-C.',
                'offers' => [
                    [$techHub, 119.00, 20],
                    [$valueMart, 129.00, 15],
                    [$primeGoods, 124.50, 10],
                ],
            ],
            [
                'sku' => 'EL-MONI-03',
                'name' => '27" 4K IPS Monitor',
                'category' => $electronics,
                'description' => 'Ultra-sharp 4K USB-C display with 90W power delivery.',
                'offers' => [
                    [$techHub, 349.00, 12],
                    [$valueMart, 365.00, 8],
                    [$primeGoods, 339.00, 9],
                ],
            ],
            [
                'sku' => 'HO-LAMP-04',
                'name' => 'Architectural LED Desk Lamp',
                'category' => $office,
                'description' => 'Adjustable color temperature desk lamp with wireless charging base.',
                'offers' => [
                    [$techHub, 64.00, 40],
                    [$valueMart, 54.00, 35],
                    [$primeGoods, 59.50, 22],
                ],
            ],
            [
                'sku' => 'HO-STND-05',
                'name' => 'Ergonomic Aluminum Laptop Stand',
                'category' => $office,
                'description' => 'Height-adjustable ventilated aluminum riser for 13–17" laptops.',
                'offers' => [
                    [$techHub, 48.00, 50],
                    [$valueMart, 52.00, 40],
                    [$primeGoods, 42.00, 30],
                ],
            ],
            [
                'sku' => 'HO-MAT-06',
                'name' => 'Wool Felt Desk Mat',
                'category' => $office,
                'description' => 'Large 90x40cm minimalist merino-blend desk mat.',
                'offers' => [
                    [$valueMart, 29.00, 60],
                    [$primeGoods, 34.00, 45],
                ],
            ],
            [
                'sku' => 'AC-HUB-07',
                'name' => '8-in-1 USB-C Multiport Hub',
                'category' => $accessories,
                'description' => 'HDMI 4K, Gigabit Ethernet, SD/TF reader, and 100W PD pass-through.',
                'offers' => [
                    [$techHub, 38.00, 45],
                    [$valueMart, 44.00, 30],
                    [$primeGoods, 41.00, 25],
                ],
            ],
            [
                'sku' => 'AC-CABL-08',
                'name' => 'Braided 240W USB-C Cable (2m)',
                'category' => $accessories,
                'description' => 'High-durability nylon braided fast-charging cable.',
                'offers' => [
                    [$techHub, 18.00, 100],
                    [$valueMart, 15.00, 80],
                    [$primeGoods, 16.50, 90],
                ],
            ],
        ];

        foreach ($catalog as $item) {
            $product = Product::updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $item['category']->id,
                    'name' => $item['name'],
                    'description' => $item['description'],
                ]
            );

            foreach ($item['offers'] as [$vendor, $price, $stock]) {
                VendorProduct::updateOrCreate(
                    [
                        'vendor_id' => $vendor->id,
                        'product_id' => $product->id,
                    ],
                    [
                        'price' => $price,
                        'stock' => $stock,
                    ]
                );
            }
        }
    }
}

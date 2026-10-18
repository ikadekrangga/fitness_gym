<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\ProductCategory;
use App\Models\Product;

class ProductSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create or Find Categories
        $categories = [
            'membership' => ProductCategory::firstOrCreate(
                ['name' => 'Membership'],
                ['description' => 'Paket keanggotaan fitness center reguler & harian.']
            ),
            'drink' => ProductCategory::firstOrCreate(
                ['name' => 'Minuman'],
                ['description' => 'Minuman hidrasi, mineral, dan isotonik pendukung latihan.']
            ),
            'supplement' => ProductCategory::firstOrCreate(
                ['name' => 'Suplemen'],
                ['description' => 'Suplemen nutrisi protein, creatine, BCAA, dan pre-workout.']
            ),
        ];

        // 2. Raw Products Data
        $products = [
            // Membership
            [
                'name' => 'Daily One Day Pass',
                'description' => 'Akses gym harian selama 1 hari untuk semua fasilitas reguler.',
                'category' => 'membership',
                'price' => 20000,
                'duration_days' => 1,
                'stock' => 9999, // default unlimited stock for membership in application logic
                'is_active' => true,
            ],
            [
                'name' => 'Monthly Membership',
                'description' => 'Membership gym selama 1 bulan dengan akses fasilitas reguler.',
                'category' => 'membership',
                'price' => 150000,
                'duration_days' => 30,
                'stock' => 9999,
                'is_active' => true,
            ],
            [
                'name' => '2 Months Membership',
                'description' => 'Membership gym selama 2 bulan dengan harga lebih hemat.',
                'category' => 'membership',
                'price' => 270000,
                'duration_days' => 60,
                'stock' => 9999,
                'is_active' => true,
            ],
            [
                'name' => '3 Months Membership',
                'description' => 'Membership gym selama 3 bulan dengan akses fasilitas reguler.',
                'category' => 'membership',
                'price' => 400000,
                'duration_days' => 90,
                'stock' => 9999,
                'is_active' => true,
            ],

            // Minuman
            [
                'name' => 'Air Mineral 600ml',
                'description' => 'Air mineral botol ukuran 600ml.',
                'category' => 'drink',
                'price' => 5000,
                'duration_days' => null,
                'stock' => 100,
                'is_active' => true,
            ],
            [
                'name' => 'Air Mineral 1.5L',
                'description' => 'Air mineral botol ukuran 1.5 liter.',
                'category' => 'drink',
                'price' => 10000,
                'duration_days' => null,
                'stock' => 50,
                'is_active' => true,
            ],
            [
                'name' => 'Isotonic Drink',
                'description' => 'Minuman isotonik untuk membantu mengganti cairan tubuh setelah latihan.',
                'category' => 'drink',
                'price' => 12000,
                'duration_days' => null,
                'stock' => 40,
                'is_active' => true,
            ],

            // Supplement
            [
                'name' => 'Whey Protein Sachet',
                'description' => 'Whey protein kemasan sachet untuk kebutuhan protein setelah latihan.',
                'category' => 'supplement',
                'price' => 25000,
                'duration_days' => null,
                'stock' => 30,
                'is_active' => true,
            ],
            [
                'name' => 'Whey Protein 1kg',
                'description' => 'Whey protein kemasan 1kg untuk mendukung pembentukan otot.',
                'category' => 'supplement',
                'price' => 350000,
                'duration_days' => null,
                'stock' => 15,
                'is_active' => true,
            ],
            [
                'name' => 'Creatine Monohydrate 300g',
                'description' => 'Creatine monohydrate 300g untuk mendukung performa latihan.',
                'category' => 'supplement',
                'price' => 180000,
                'duration_days' => null,
                'stock' => 20,
                'is_active' => true,
            ],
            [
                'name' => 'Pre-Workout Sachet',
                'description' => 'Supplement pre-workout kemasan sachet untuk energi sebelum latihan.',
                'category' => 'supplement',
                'price' => 20000,
                'duration_days' => null,
                'stock' => 25,
                'is_active' => true,
            ],
            [
                'name' => 'BCAA Drink',
                'description' => 'Minuman BCAA siap konsumsi untuk mendukung recovery setelah latihan.',
                'category' => 'supplement',
                'price' => 18000,
                'duration_days' => null,
                'stock' => 35,
                'is_active' => true,
            ],
        ];

        // 3. Map and Insert Products
        foreach ($products as $p) {
            // Determine type
            $type = 'Membership';
            if ($p['category'] === 'drink') {
                $type = 'Drink';
            } elseif ($p['category'] === 'supplement') {
                $type = 'Suplemen';
            }

            Product::firstOrCreate(
                ['name' => $p['name']],
                [
                    'category_id' => $categories[$p['category']]->id,
                    'type' => $type,
                    'price' => $p['price'],
                    'stock' => $p['stock'],
                    'duration' => $p['duration_days'],
                    'is_active' => $p['is_active'],
                ]
            );
        }
    }
}

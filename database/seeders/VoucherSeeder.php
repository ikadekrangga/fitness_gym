<?php

namespace Database\Seeders;

use App\Enums\DiscountType;
use App\Models\Product;
use App\Models\Voucher;
use Illuminate\Database\Seeder;

/** Demo vouchers matching the Figma promo screen (WHEY20, MEMBER10, MINERAL15). */
class VoucherSeeder extends Seeder
{
    public function run(): void
    {
        $vouchers = [
            ['WHEY20', 'Diskon 20% Whey Protein 1kg', 'Whey Protein 1kg', 20, 20],
            ['MEMBER10', 'Diskon 10% Perpanjang Bulanan', 'Monthly Membership', 10, 50],
            ['MINERAL15', 'Diskon 15% Air Mineral 600ml', 'Air Mineral 600ml', 15, 30],
        ];

        foreach ($vouchers as [$code, $name, $productName, $percent, $quota]) {
            Voucher::firstOrCreate(['code' => $code], [
                'name' => $name,
                'description' => "Potongan {$percent}% untuk 1 unit {$productName}. Tunjukkan kode di kasir.",
                'product_id' => Product::where('name', $productName)->value('id'),
                'discount_type' => DiscountType::Percent,
                'discount_value' => $percent,
                'quota' => $quota,
                'claim_start_at' => now()->startOfDay(),
                'claim_end_at' => now()->addMonth()->endOfDay(),
                'valid_days' => 7,
                'valid_until' => now()->addMonths(2)->endOfDay(),
                'is_active' => true,
            ]);
        }
    }
}

<?php

namespace Database\Factories;

use App\Enums\DiscountType;
use App\Models\Voucher;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Voucher> */
class VoucherFactory extends Factory
{
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('????##')),
            'name' => 'Diskon '.fake()->word(),
            'description' => fake()->sentence(),
            'product_id' => null,
            'discount_type' => DiscountType::Percent,
            'discount_value' => 20,
            'quota' => 20,
            'claim_start_at' => now()->subDay(),
            'claim_end_at' => now()->addDays(10),
            'valid_days' => 7,
            'valid_until' => now()->addDays(30),
            'is_active' => true,
        ];
    }
}

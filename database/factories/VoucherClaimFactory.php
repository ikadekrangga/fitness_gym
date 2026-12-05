<?php

namespace Database\Factories;

use App\Enums\VoucherClaimStatus;
use App\Models\Customer;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<VoucherClaim> */
class VoucherClaimFactory extends Factory
{
    public function definition(): array
    {
        return [
            'voucher_id' => Voucher::factory(),
            'customer_id' => Customer::factory(),
            'status' => VoucherClaimStatus::Claimed,
            'claimed_at' => now(),
            'expires_at' => now()->addDays(7),
        ];
    }
}

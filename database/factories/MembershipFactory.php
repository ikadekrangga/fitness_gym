<?php

namespace Database\Factories;

use App\Enums\MembershipStatus;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\Product;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Membership> */
class MembershipFactory extends Factory
{
    public function definition(): array
    {
        return [
            'customer_id' => Customer::factory(),
            'product_id' => Product::factory()->membership(),
            'duration' => 30,
            'status' => MembershipStatus::Active,
            'start_date' => now()->subDays(5),
            'end_date' => now()->addDays(25),
        ];
    }

    /** Status still 'active' but the end date has passed (not yet swept by the scheduler). */
    public function lapsed(): static
    {
        return $this->state(fn () => [
            'start_date' => now()->subDays(40),
            'end_date' => now()->subDays(10),
        ]);
    }

    public function endingIn(int $days): static
    {
        return $this->state(fn () => ['end_date' => now()->addDays($days)]);
    }
}

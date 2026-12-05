<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\ProductCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    public function definition(): array
    {
        return [
            'category_id' => ProductCategory::factory(),
            'name' => fake()->unique()->words(3, true),
            'type' => ProductType::Suplemen,
            'price' => 50000,
            'stock' => 20,
            'duration' => null,
            'is_active' => true,
        ];
    }

    /** A membership package: no stock, access for $days days. */
    public function membership(int $days = 30, int $price = 150000): static
    {
        return $this->state(fn () => [
            'type' => ProductType::Membership,
            'price' => $price,
            'stock' => null,
            'duration' => $days,
        ]);
    }

    public function stock(int $stock): static
    {
        return $this->state(fn () => ['stock' => $stock]);
    }

    public function inactive(): static
    {
        return $this->state(fn () => ['is_active' => false]);
    }
}

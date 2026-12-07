<?php

use App\Enums\ProductType;
use App\Models\Payment;
use App\Models\Product;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;

it('seeds demo data without overselling stock', function () {
    $this->seed(DatabaseSeeder::class);

    // Run several times: product picks are random and repeated runs drain stock,
    // which is exactly the case that used to crash the seeder.
    foreach (range(1, 4) as $run) {
        $this->seed(DemoSeeder::class);
    }

    expect(Payment::count())->toBeGreaterThan(0);

    Product::whereIn('type', [ProductType::Suplemen, ProductType::Drink])->get()
        ->each(fn (Product $product) => expect($product->availableStock())->toBeGreaterThanOrEqual(0));
});

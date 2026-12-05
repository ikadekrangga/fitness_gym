<?php

use App\Models\Product;
use App\Models\ProductCategory;

test('membership products require a duration and never track stock', function () {
    actingAsRole('admin');
    $category = ProductCategory::factory()->create();

    $this->postJson('/api/products', [
        'category_id' => $category->id, 'name' => 'Bulanan', 'type' => 'Membership', 'price' => 150000,
    ])->assertUnprocessable()->assertJsonValidationErrors('duration');

    $this->postJson('/api/products', [
        'category_id' => $category->id, 'name' => 'Bulanan', 'type' => 'Membership',
        'price' => 150000, 'duration' => 30, 'stock' => 9999,
    ])->assertCreated()
        ->assertJsonPath('data.duration', 30)
        ->assertJsonPath('data.stock', null);
});

test('product type must be one of the known types', function () {
    actingAsRole('admin');

    $this->postJson('/api/products', [
        'category_id' => ProductCategory::factory()->create()->id, 'name' => 'X', 'type' => 'item', 'price' => 1,
    ])->assertUnprocessable()->assertJsonValidationErrors('type');
});

test('products can be filtered by type', function () {
    actingAsRole('staff');
    Product::factory()->membership()->create();
    Product::factory()->count(2)->create();

    $this->getJson('/api/products?type=Membership')->assertOk()->assertJsonCount(1, 'data');
});

test('deleting a product archives it', function () {
    actingAsRole('admin');
    $product = Product::factory()->create();

    $this->deleteJson("/api/products/{$product->id}")->assertOk();

    $archived = Product::withTrashed()->find($product->id);
    expect($archived->trashed())->toBeTrue()->and($archived->is_active)->toBeFalse();
});

test('a category with products cannot be deleted', function () {
    actingAsRole('admin');
    $product = Product::factory()->create();

    $this->deleteJson("/api/product-categories/{$product->category_id}")
        ->assertUnprocessable()
        ->assertJsonPath('success', false);
});

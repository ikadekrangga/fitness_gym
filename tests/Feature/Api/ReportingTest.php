<?php

use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Product;

test('customers can be filtered by membership status and counted per tab', function () {
    actingAsRole('staff');
    $active = Customer::factory()->create();
    Membership::factory()->for($active)->endingIn(20)->create();
    $expiring = Customer::factory()->create();
    Membership::factory()->for($expiring)->endingIn(3)->create();
    Customer::factory()->create(); // no membership

    $this->getJson('/api/customers/stats')
        ->assertOk()
        ->assertJsonPath('data', ['all' => 3, 'active' => 2, 'expiring' => 1, 'inactive' => 1]);

    $this->getJson('/api/customers?status=expiring')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $expiring->id);
    $this->getJson('/api/customers?status=inactive')->assertOk()->assertJsonCount(1, 'data');
});

test('a member with a renewal queued is not counted as expiring', function () {
    actingAsRole('staff');
    $customer = Customer::factory()->create();
    $current = Membership::factory()->for($customer)->endingIn(3)->create();
    Membership::factory()->for($customer)->create(['start_date' => $current->end_date, 'end_date' => $current->end_date->addDays(30)]);

    $this->getJson('/api/customers?status=expiring')->assertOk()->assertJsonCount(0, 'data');
});

test('customer list exports as csv', function () {
    actingAsRole('staff');
    Customer::factory()->create(['name' => 'Andi Setiawan']);

    $response = $this->get('/api/customers/export')->assertOk();

    expect($response->streamedContent())->toContain('Andi Setiawan');
});

test('transaction summary counts payments, paid revenue and cancellations', function () {
    actingAsRole('admin');
    Payment::factory()->create(['total_amount' => 100000, 'paid_at' => now()]);
    Payment::factory()->create(['total_amount' => 50000, 'paid_at' => now(), 'status' => PaymentStatus::Cancelled]);
    Payment::factory()->create(['total_amount' => 70000, 'paid_at' => now()->subMonth()]);

    $this->getJson('/api/payments/summary?period=today')
        ->assertOk()
        ->assertJsonPath('data.count', 2)
        ->assertJsonPath('data.revenue', 100000)
        ->assertJsonPath('data.cancelled', 1);
});

test('transaction report exports one csv row per item', function () {
    actingAsRole('staff');
    $customer = Customer::factory()->create();
    $product = Product::factory()->create(['name' => 'Whey Protein 1kg', 'stock' => 5]);
    $this->postJson('/api/payments', [
        'customer_id' => $customer->id, 'payment_method' => 'cash',
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
    ])->assertCreated();

    $csv = $this->get('/api/payments/export?period=today')->assertOk()->streamedContent();

    expect($csv)->toContain('Whey Protein 1kg')->toContain('INV-');
});

test('portal lists active membership packages', function () {
    actingAsRole('customer');
    Product::factory()->membership(30)->create(['name' => 'Bulanan']);
    Product::factory()->membership(1)->inactive()->create();
    Product::factory()->create();

    $this->getJson('/api/portal/packages')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.name', 'Bulanan');
});

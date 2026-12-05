<?php

use App\Models\Customer;
use App\Models\Payment;

test('customer list is paginated and searchable', function () {
    actingAsRole('staff');
    Customer::factory()->count(30)->create();
    Customer::factory()->create(['name' => 'Andi Setiawan']);

    $this->getJson('/api/customers?per_page=10')
        ->assertOk()
        ->assertJsonCount(10, 'data')
        ->assertJsonPath('meta.total', 31);

    $this->getJson('/api/customers?search=andi set')
        ->assertOk()
        ->assertJsonPath('data.0.name', 'Andi Setiawan');
});

test('staff can register a walk-in customer; email and address are optional', function () {
    actingAsRole('staff');

    $this->postJson('/api/customers', ['name' => 'Budi', 'phone' => '0812000111'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Budi');
});

test('phone must be unique', function () {
    actingAsRole('staff');
    Customer::factory()->create(['phone' => '0812000111']);

    $this->postJson('/api/customers', ['name' => 'Budi', 'phone' => '0812000111'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('phone');
});

test('admin can update a customer', function () {
    actingAsRole('admin');
    $customer = Customer::factory()->create();

    $this->putJson("/api/customers/{$customer->id}", ['name' => 'Nama Baru', 'phone' => $customer->phone])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nama Baru');
});

test('deleting a customer keeps their payment history', function () {
    actingAsRole('admin');
    $customer = Customer::factory()->create();
    $payment = Payment::factory()->for($customer)->create();

    $this->deleteJson("/api/customers/{$customer->id}")->assertOk();

    expect(Customer::find($customer->id))->toBeNull()
        ->and(Customer::withTrashed()->find($customer->id))->not->toBeNull()
        ->and(Payment::find($payment->id))->not->toBeNull();
});

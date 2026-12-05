<?php

use App\Models\Customer;
use App\Models\User;
use Laravel\Sanctum\Sanctum;

test('guests get 401 from protected endpoints', function () {
    $this->getJson('/api/customers')->assertUnauthorized()->assertJsonPath('success', false);
});

test('customers cannot use back-office endpoints', function () {
    actingAsRole('customer');

    $this->getJson('/api/customers')->assertForbidden();
    $this->postJson('/api/payments', [])->assertForbidden();
});

test('staff cannot use admin-only endpoints', function () {
    actingAsRole('staff');
    $customer = Customer::factory()->create();

    $this->deleteJson("/api/customers/{$customer->id}")->assertForbidden();
    $this->postJson('/api/products', [])->assertForbidden();
    $this->getJson('/api/users')->assertForbidden();
});

test('a deactivated staff member is locked out even with a valid token', function () {
    $user = User::factory()->staff()->inactive()->create();
    Sanctum::actingAs($user);

    $this->getJson('/api/customers')->assertForbidden();
});

test('unknown records return 404 in the standard envelope', function () {
    actingAsRole('staff');

    $this->getJson('/api/customers/999999')->assertNotFound()->assertJsonPath('success', false);
});

test('back-office web pages are not available to members', function () {
    $member = User::factory()->customer()->create();

    $this->actingAs($member)->get(route('dashboard'))->assertForbidden();
});

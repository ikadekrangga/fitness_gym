<?php

use App\Models\Customer;
use App\Models\Membership;
use App\Models\Payment;

test('a member sees only their own data', function () {
    $user = actingAsRole('customer');
    $me = $user->customer;
    Payment::factory()->for($me)->create();
    Payment::factory()->for(Customer::factory())->create();
    Membership::factory()->for($me)->create();

    $this->getJson('/api/portal/profile')->assertOk()->assertJsonPath('data.id', $me->id);
    $this->getJson('/api/portal/payments')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/portal/membership')->assertOk()->assertJsonPath('data.current.customer_id', $me->id);
});

test('a member updates their profile and login email together', function () {
    $user = actingAsRole('customer');

    $this->putJson('/api/portal/profile', ['name' => 'Andi S', 'email' => 'baru@example.com', 'phone' => '081299988877'])
        ->assertOk();

    expect($user->fresh()->email)->toBe('baru@example.com')
        ->and($user->customer->fresh()->phone)->toBe('081299988877');
});

test('staff cannot open the member portal', function () {
    actingAsRole('staff');

    $this->getJson('/api/portal/profile')->assertForbidden();
});

<?php

use App\Enums\MembershipStatus;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Visit;

beforeEach(function () {
    $this->staff = actingAsRole('staff');
    $this->customer = Customer::factory()->create();
    $this->monthly = Product::factory()->membership(30, 150000)->create();
});

test('a member with an active membership checks in', function () {
    Membership::factory()->for($this->customer)->create();

    $this->postJson('/api/check-in', ['customer_id' => $this->customer->id, 'action' => 'visit'])
        ->assertOk()
        ->assertJsonPath('data.payment', null)
        ->assertJsonPath('data.visit.customer_id', $this->customer->id);

    expect(Visit::first()->user_id)->toBe($this->staff->id);
});

test('checking in without an active membership is rejected', function () {
    Membership::factory()->for($this->customer)->lapsed()->create();

    $this->postJson('/api/check-in', ['customer_id' => $this->customer->id, 'action' => 'visit'])
        ->assertUnprocessable();

    expect(Visit::count())->toBe(0);
});

test('registering a membership creates payment, membership and visit together', function () {
    $response = $this->postJson('/api/check-in', [
        'customer_id' => $this->customer->id,
        'action' => 'register_membership',
        'product_id' => $this->monthly->id,
        'payment_method' => 'cash',
    ])->assertOk();

    $response->assertJsonPath('data.payment.total_amount', 150000)
        ->assertJsonPath('data.membership.duration', 30);

    $membership = Membership::sole();
    expect($membership->payment_id)->toBe($response->json('data.payment.id'))
        ->and((int) round($membership->start_date->diffInDays($membership->end_date)))->toBe(30)
        ->and(Visit::count())->toBe(1);
});

test('a failed registration saves nothing (no orphan payment)', function () {
    $notMembership = Product::factory()->create();

    $this->postJson('/api/check-in', [
        'customer_id' => $this->customer->id,
        'action' => 'register_membership',
        'product_id' => $notMembership->id,
        'payment_method' => 'cash',
    ])->assertUnprocessable();

    expect(Payment::count())->toBe(0)->and(Membership::count())->toBe(0)->and(Visit::count())->toBe(0);
});

test('register is refused while a membership is still active', function () {
    Membership::factory()->for($this->customer)->create();

    $this->postJson('/api/check-in', [
        'customer_id' => $this->customer->id, 'action' => 'register_membership',
        'product_id' => $this->monthly->id, 'payment_method' => 'cash',
    ])->assertUnprocessable();
});

test('early renewal adds a period after the current one', function () {
    $current = Membership::factory()->for($this->customer)->endingIn(5)->create();

    $this->postJson('/api/check-in', [
        'customer_id' => $this->customer->id, 'action' => 'renew_membership',
        'product_id' => $this->monthly->id, 'payment_method' => 'transfer',
    ])->assertOk()->assertJsonPath('data.membership.id', $current->id);

    $renewal = Membership::whereKeyNot($current->id)->sole();
    expect($renewal->start_date->equalTo($current->end_date))->toBeTrue()
        ->and($renewal->end_date->equalTo($current->end_date->addDays(30)))->toBeTrue();
});

test('renewing an expired membership starts today', function () {
    Membership::factory()->for($this->customer)->lapsed()->create();

    $this->postJson('/api/check-in', [
        'customer_id' => $this->customer->id, 'action' => 'renew_membership',
        'product_id' => $this->monthly->id, 'payment_method' => 'qris',
    ])->assertOk();

    $new = Membership::latest('id')->first();
    expect($new->start_date->isToday())->toBeTrue()->and(Visit::count())->toBe(1);
});

test('a member cannot check in twice without checking out', function () {
    Membership::factory()->for($this->customer)->create();
    $payload = ['customer_id' => $this->customer->id, 'action' => 'visit'];

    $visitId = $this->postJson('/api/check-in', $payload)->assertOk()->json('data.visit.id');
    $this->postJson('/api/check-in', $payload)->assertUnprocessable();

    $this->postJson("/api/visits/{$visitId}/check-out")->assertOk()->assertJsonPath('data.id', $visitId);
    $this->postJson("/api/visits/{$visitId}/check-out")->assertUnprocessable();
    $this->postJson('/api/check-in', $payload)->assertOk();
});

test('renewing while already inside does not create a second visit', function () {
    Membership::factory()->for($this->customer)->endingIn(2)->create();
    $this->postJson('/api/check-in', ['customer_id' => $this->customer->id, 'action' => 'visit'])->assertOk();

    $this->postJson('/api/check-in', [
        'customer_id' => $this->customer->id, 'action' => 'renew_membership',
        'product_id' => $this->monthly->id, 'payment_method' => 'cash',
    ])->assertOk();

    expect(Visit::count())->toBe(1);
});

test('cancelling the membership payment cancels the period it paid for', function () {
    $paymentId = $this->postJson('/api/check-in', [
        'customer_id' => $this->customer->id, 'action' => 'register_membership',
        'product_id' => $this->monthly->id, 'payment_method' => 'cash',
    ])->json('data.payment.id');

    actingAsRole('admin');
    $this->postJson("/api/payments/{$paymentId}/cancel")->assertOk();

    expect(Membership::sole()->status)->toBe(MembershipStatus::Cancelled);
});

test('buying a membership requires product and payment method', function () {
    $this->postJson('/api/check-in', ['customer_id' => $this->customer->id, 'action' => 'register_membership'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['product_id', 'payment_method']);
});

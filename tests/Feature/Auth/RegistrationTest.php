<?php

use App\Enums\UserRole;
use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users register as members and land on the portal', function () {
    $response = $this->post(route('register.store'), [
        'name' => 'Test User',
        'email' => 'test@example.com',
        'phone' => '081200000001',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    $this->assertAuthenticated();
    $response->assertRedirect(route('portal', absolute: false));

    $user = User::where('email', 'test@example.com')->first();
    expect($user->role)->toBe(UserRole::Customer)
        ->and($user->customer)->not->toBeNull()
        ->and($user->customer->phone)->toBe('081200000001');
});

test('public registration can never create a staff account', function () {
    $this->post(route('register.store'), [
        'name' => 'Sneaky',
        'email' => 'sneaky@example.com',
        'phone' => '081200000002',
        'role' => 'admin',
        'password' => 'password',
        'password_confirmation' => 'password',
    ]);

    expect(User::where('email', 'sneaky@example.com')->value('role'))->toBe(UserRole::Customer);
});

test('registration requires a phone number', function () {
    $this->post(route('register.store'), [
        'name' => 'No Phone',
        'email' => 'nophone@example.com',
        'password' => 'password',
        'password_confirmation' => 'password',
    ])->assertSessionHasErrors('phone');
});

<?php

use App\Enums\UserRole;
use App\Models\User;

test('staff can log in and receive a token', function () {
    $user = User::factory()->staff()->create(['password' => 'secret-pass']);

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret-pass'])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.user.role', 'staff')
        ->assertJsonStructure(['data' => ['token', 'token_type', 'user']]);
});

test('wrong credentials are rejected with 401', function () {
    $user = User::factory()->create();

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertUnauthorized()
        ->assertJsonPath('success', false);
});

test('deactivated accounts cannot log in', function () {
    $user = User::factory()->inactive()->create(['password' => 'secret-pass']);

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'secret-pass'])->assertForbidden();
});

test('login is rate limited per email and ip', function () {
    $user = User::factory()->create();

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])->assertUnauthorized();
    }

    $this->postJson('/api/login', ['email' => $user->email, 'password' => 'wrong'])
        ->assertStatus(429)
        ->assertJsonPath('success', false);
});

test('api registration creates a customer account and profile, never staff', function () {
    $this->postJson('/api/register', [
        'name' => 'Andi',
        'email' => 'andi@example.com',
        'phone' => '081233344455',
        'role' => 'admin',
        'password' => 'password123',
        'password_confirmation' => 'password123',
    ])->assertCreated()->assertJsonPath('data.user.role', 'customer');

    $user = User::where('email', 'andi@example.com')->firstOrFail();
    expect($user->role)->toBe(UserRole::Customer)
        ->and($user->customer->phone)->toBe('081233344455');
});

test('validation errors use the standard envelope with 422', function () {
    $this->postJson('/api/register', [])
        ->assertUnprocessable()
        ->assertJsonPath('success', false)
        ->assertJsonStructure(['message', 'errors' => ['name', 'email', 'phone', 'password']]);
});

test('logout revokes the current token', function () {
    $user = User::factory()->create();
    $token = $user->createToken('test')->plainTextToken;

    $this->withToken($token)->postJson('/api/logout')->assertOk();

    expect($user->tokens()->count())->toBe(0);
});

test('me returns the signed-in user', function () {
    $user = actingAsRole('staff');

    $this->getJson('/api/me')->assertOk()->assertJsonPath('data.email', $user->email);
});

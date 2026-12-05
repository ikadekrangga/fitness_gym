<?php

use App\Enums\UserRole;
use App\Models\User;

test('admin creates a staff account', function () {
    actingAsRole('admin');

    $this->postJson('/api/users', [
        'name' => 'Siska', 'email' => 'siska@nrgym.com', 'role' => 'staff',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertCreated()->assertJsonPath('data.role', 'staff');
});

test('the users endpoint cannot create member accounts', function () {
    actingAsRole('admin');

    $this->postJson('/api/users', [
        'name' => 'X', 'email' => 'x@nrgym.com', 'role' => 'customer',
        'password' => 'password123', 'password_confirmation' => 'password123',
    ])->assertUnprocessable()->assertJsonValidationErrors('role');
});

test('deactivating a user revokes their tokens', function () {
    actingAsRole('admin');
    $staff = User::factory()->staff()->create();
    $staff->createToken('device');

    $this->deleteJson("/api/users/{$staff->id}")->assertOk()->assertJsonPath('data.is_active', false);

    expect($staff->tokens()->count())->toBe(0);
});

test('admins cannot lock themselves out', function () {
    $admin = actingAsRole('admin');

    $this->deleteJson("/api/users/{$admin->id}")->assertUnprocessable();
    $this->putJson("/api/users/{$admin->id}", ['name' => $admin->name, 'email' => $admin->email, 'role' => 'staff'])
        ->assertUnprocessable();

    expect($admin->fresh()->role)->toBe(UserRole::Admin);
});

test('password is optional when updating a user', function () {
    actingAsRole('admin');
    $staff = User::factory()->staff()->create();

    $this->putJson("/api/users/{$staff->id}", ['name' => 'Nama Baru', 'email' => $staff->email, 'role' => 'staff'])
        ->assertOk()
        ->assertJsonPath('data.name', 'Nama Baru');
});

<?php

use App\Enums\MembershipStatus;
use App\Models\Membership;
use App\Models\Product;
use App\Models\User;

test('lapsed memberships are marked inactive', function () {
    $lapsed = Membership::factory()->lapsed()->create();
    $current = Membership::factory()->create();

    $this->artisan('gym:expire-memberships')->assertSuccessful();

    expect($lapsed->fresh()->status)->toBe(MembershipStatus::Inactive)
        ->and($current->fresh()->status)->toBe(MembershipStatus::Active);
});

test('daily alerts notify active back-office users about low stock and expiring memberships', function () {
    $admin = User::factory()->admin()->create();
    $staff = User::factory()->staff()->create();
    $inactive = User::factory()->staff()->inactive()->create();
    $member = User::factory()->customer()->create();
    Product::factory()->create(['stock' => 0, 'name' => 'Protein Bar']);
    Product::factory()->create(['stock' => 50]);
    Membership::factory()->endingIn(3)->create();

    $this->artisan('gym:send-alerts')->assertSuccessful();

    expect($admin->notifications()->count())->toBe(2)
        ->and($staff->notifications()->count())->toBe(2)
        ->and($inactive->notifications()->count())->toBe(0)
        ->and($member->notifications()->count())->toBe(0)
        ->and($admin->notifications->firstWhere('data.type', 'low_stock')->data['title'])->toBe('1 produk habis');
});

test('staff read and clear their notifications through the api', function () {
    $this->artisan('gym:send-alerts');
    $staff = actingAsRole('staff');
    Product::factory()->create(['stock' => 1]);
    $this->artisan('gym:send-alerts');

    $id = $this->getJson('/api/notifications')->assertOk()->assertJsonCount(1, 'data')->json('data.0.id');
    $this->postJson("/api/notifications/{$id}/read")->assertOk();

    expect($staff->unreadNotifications()->count())->toBe(0);
});

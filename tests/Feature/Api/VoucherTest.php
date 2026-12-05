<?php

use App\Enums\VoucherClaimStatus;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use Laravel\Sanctum\Sanctum;

function memberWithLogin(): Customer
{
    $user = User::factory()->customer()->create();

    return Customer::factory()->create(['user_id' => $user->id]);
}

test('admin creates a voucher; code is normalised to upper case', function () {
    actingAsRole('admin');
    $product = Product::factory()->create();

    $this->postJson('/api/vouchers', [
        'code' => 'whey20', 'name' => 'Diskon Whey', 'product_id' => $product->id,
        'discount_type' => 'percent', 'discount_value' => 20, 'quota' => 20,
        'claim_start_at' => now()->toDateTimeString(), 'claim_end_at' => now()->addWeek()->toDateTimeString(),
        'valid_days' => 7, 'valid_until' => now()->addMonth()->toDateTimeString(),
    ])->assertCreated()->assertJsonPath('data.code', 'WHEY20');
});

test('percent discounts cannot exceed 100', function () {
    actingAsRole('admin');

    $this->postJson('/api/vouchers', [
        'code' => 'X', 'name' => 'X', 'discount_type' => 'percent', 'discount_value' => 150, 'quota' => 1,
        'claim_start_at' => now(), 'claim_end_at' => now()->addDay(), 'valid_days' => 1, 'valid_until' => now()->addDays(2),
    ])->assertUnprocessable()->assertJsonValidationErrors('discount_value');
});

test('a member claims a voucher once; quota is consumed', function () {
    $member = memberWithLogin();
    Sanctum::actingAs($member->user);
    $voucher = Voucher::factory()->create(['quota' => 5]);

    $this->postJson("/api/portal/vouchers/{$voucher->code}/claim")->assertCreated()->assertJsonPath('data.status', 'claimed');
    $this->postJson("/api/portal/vouchers/{$voucher->code}/claim")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Anda sudah pernah mengklaim voucher ini.');

    expect($voucher->fresh()->claimed_count)->toBe(1);
});

test('claims stop when the quota is used up', function () {
    $voucher = Voucher::factory()->create(['quota' => 1]);

    Sanctum::actingAs(memberWithLogin()->user);
    $this->postJson("/api/portal/vouchers/{$voucher->code}/claim")->assertCreated();

    Sanctum::actingAs(memberWithLogin()->user);
    $this->postJson("/api/portal/vouchers/{$voucher->code}/claim")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Kuota voucher sudah habis.');

    expect($voucher->fresh()->claimed_count)->toBe(1);
});

test('a claim books one unit; when stock is fully booked further claims fail and quota is untouched', function () {
    $bar = Product::factory()->create(['stock' => 1]);
    $voucher = Voucher::factory()->create(['product_id' => $bar->id, 'quota' => 10]);

    Sanctum::actingAs(memberWithLogin()->user);
    $this->postJson("/api/portal/vouchers/{$voucher->code}/claim")->assertCreated();

    Sanctum::actingAs(memberWithLogin()->user);
    $this->postJson("/api/portal/vouchers/{$voucher->code}/claim")
        ->assertUnprocessable()
        ->assertJsonPath('message', 'Stok promo sudah habis. Coba lagi jika ada voucher yang kedaluwarsa.');

    expect($voucher->fresh()->claimed_count)->toBe(1)
        ->and($bar->fresh()->availableStock())->toBe(0);
});

test('booked units cannot be sold to walk-in buyers', function () {
    $bar = Product::factory()->create(['stock' => 1, 'name' => 'Protein Bar']);
    $voucher = Voucher::factory()->create(['product_id' => $bar->id]);
    $member = memberWithLogin();
    VoucherClaim::factory()->create([
        'voucher_id' => $voucher->id, 'customer_id' => $member->id, 'status' => VoucherClaimStatus::Claimed,
        'claimed_at' => now(), 'expires_at' => now()->addDays(3),
    ]);

    actingAsRole('staff');
    $this->postJson('/api/payments', [
        'customer_id' => Customer::factory()->create()->id, 'payment_method' => 'cash',
        'items' => [['product_id' => $bar->id, 'quantity' => 1]],
    ])->assertUnprocessable()->assertJsonPath('message', 'Stok Protein Bar tidak cukup (tersedia 0).');
});

test('the claimant redeems the voucher at the cashier for one discounted unit', function () {
    $whey = Product::factory()->create(['price' => 350000, 'stock' => 1]);
    $voucher = Voucher::factory()->create(['code' => 'WHEY20', 'product_id' => $whey->id, 'discount_value' => 20]);
    $member = memberWithLogin();
    Sanctum::actingAs($member->user);
    $this->postJson('/api/portal/vouchers/WHEY20/claim')->assertCreated();

    actingAsRole('staff');
    $response = $this->postJson('/api/payments', [
        'customer_id' => $member->id, 'payment_method' => 'qris',
        'items' => [['product_id' => $whey->id, 'quantity' => 1, 'voucher_code' => 'whey20']],
    ])->assertCreated();

    expect((float) $response->json('data.discount_amount'))->toBe(70000.0)
        ->and((float) $response->json('data.total_amount'))->toBe(280000.0)
        ->and(VoucherClaim::sole()->status)->toBe(VoucherClaimStatus::Used)
        ->and($whey->fresh()->stock)->toBe(0);

    // Used vouchers cannot be redeemed twice.
    $this->postJson('/api/payments', [
        'customer_id' => $member->id, 'payment_method' => 'qris',
        'items' => [['product_id' => Product::factory()->create(['stock' => 5])->id, 'quantity' => 1, 'voucher_code' => 'WHEY20']],
    ])->assertUnprocessable();
});

test('a voucher only applies to its product', function () {
    $voucher = Voucher::factory()->create(['product_id' => Product::factory()->create()->id]);
    $member = memberWithLogin();
    VoucherClaim::factory()->create(['voucher_id' => $voucher->id, 'customer_id' => $member->id, 'claimed_at' => now(), 'expires_at' => now()->addDay()]);

    actingAsRole('staff');
    $this->postJson('/api/payments', [
        'customer_id' => $member->id, 'payment_method' => 'cash',
        'items' => [['product_id' => Product::factory()->create()->id, 'quantity' => 1, 'voucher_code' => $voucher->code]],
    ])->assertUnprocessable();
});

test('cancelling a payment gives back a still-valid voucher claim', function () {
    $product = Product::factory()->create(['stock' => 3]);
    $voucher = Voucher::factory()->create(['product_id' => $product->id]);
    $member = memberWithLogin();
    $claim = VoucherClaim::factory()->create(['voucher_id' => $voucher->id, 'customer_id' => $member->id, 'claimed_at' => now(), 'expires_at' => now()->addDays(3)]);

    actingAsRole('staff');
    $paymentId = $this->postJson('/api/payments', [
        'customer_id' => $member->id, 'payment_method' => 'cash',
        'items' => [['product_id' => $product->id, 'quantity' => 1, 'voucher_code' => $voucher->code]],
    ])->assertCreated()->json('data.id');

    actingAsRole('admin');
    $this->postJson("/api/payments/{$paymentId}/cancel")->assertOk();

    expect($claim->fresh()->status)->toBe(VoucherClaimStatus::Claimed)->and($claim->fresh()->payment_id)->toBeNull();
});

test('expired claims release their booked unit', function () {
    $product = Product::factory()->create(['stock' => 1]);
    $voucher = Voucher::factory()->create(['product_id' => $product->id]);
    $claim = VoucherClaim::factory()->create([
        'voucher_id' => $voucher->id, 'customer_id' => memberWithLogin()->id,
        'claimed_at' => now()->subDays(8), 'expires_at' => now()->subDay(),
    ]);

    expect($product->availableStock())->toBe(1);

    $this->artisan('gym:expire-voucher-claims')->assertSuccessful();
    expect($claim->fresh()->status)->toBe(VoucherClaimStatus::Expired);
});

test('portal lists vouchers with the claim state for the member', function () {
    $member = memberWithLogin();
    $claimed = Voucher::factory()->create();
    $soldOut = Voucher::factory()->create(['quota' => 1]);
    $soldOut->forceFill(['claimed_count' => 1])->save();
    $outOfStock = Voucher::factory()->create(['product_id' => Product::factory()->create(['stock' => 0])->id]);
    $available = Voucher::factory()->create();
    VoucherClaim::factory()->create(['voucher_id' => $claimed->id, 'customer_id' => $member->id, 'claimed_at' => now(), 'expires_at' => now()->addDay()]);

    Sanctum::actingAs($member->user);
    $states = collect($this->getJson('/api/portal/vouchers')->assertOk()->json('data'))->pluck('claim_state', 'code');

    expect($states[$claimed->code])->toBe('claimed')
        ->and($states[$soldOut->code])->toBe('sold_out')
        ->and($states[$outOfStock->code])->toBe('out_of_stock')
        ->and($states[$available->code])->toBe('available');
});

<?php

use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;

beforeEach(function () {
    $this->staff = actingAsRole('staff');
    $this->customer = Customer::factory()->create();
});

test('cashier sells several items in one payment', function () {
    $whey = Product::factory()->create(['price' => 350000, 'stock' => 12]);
    $water = Product::factory()->create(['price' => 5000, 'stock' => 96]);

    $response = $this->postJson('/api/payments', [
        'customer_id' => $this->customer->id,
        'payment_method' => 'qris',
        'items' => [
            ['product_id' => $whey->id, 'quantity' => 1],
            ['product_id' => $water->id, 'quantity' => 2],
        ],
    ])->assertCreated();

    $response->assertJsonPath('data.total_amount', 360000)
        ->assertJsonPath('data.payment_method', 'qris')
        ->assertJsonCount(2, 'data.items')
        ->assertJsonPath('data.cashier.id', $this->staff->id);

    expect($response->json('data.invoice_number'))->toMatch('/^INV-\d{8}-0001$/')
        ->and($whey->fresh()->stock)->toBe(11)
        ->and($water->fresh()->stock)->toBe(94);
});

test('invoice numbers increase within the day', function () {
    $product = Product::factory()->create(['stock' => 10]);
    $payload = ['customer_id' => $this->customer->id, 'payment_method' => 'cash', 'items' => [['product_id' => $product->id, 'quantity' => 1]]];

    $first = $this->postJson('/api/payments', $payload)->json('data.invoice_number');
    $second = $this->postJson('/api/payments', $payload)->json('data.invoice_number');

    expect(substr($first, -4))->toBe('0001')->and(substr($second, -4))->toBe('0002');
});

test('insufficient stock rejects the whole sale and changes nothing', function () {
    $ok = Product::factory()->create(['stock' => 10]);
    $short = Product::factory()->create(['stock' => 1, 'name' => 'Protein Bar']);

    $this->postJson('/api/payments', [
        'customer_id' => $this->customer->id,
        'payment_method' => 'cash',
        'items' => [
            ['product_id' => $ok->id, 'quantity' => 2],
            ['product_id' => $short->id, 'quantity' => 3],
        ],
    ])->assertUnprocessable()->assertJsonPath('message', 'Stok Protein Bar tidak cukup (tersedia 1).');

    expect(Payment::count())->toBe(0)
        ->and($ok->fresh()->stock)->toBe(10)
        ->and($short->fresh()->stock)->toBe(1);
});

test('inactive products cannot be sold', function () {
    $product = Product::factory()->inactive()->create();

    $this->postJson('/api/payments', [
        'customer_id' => $this->customer->id, 'payment_method' => 'cash',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ])->assertUnprocessable();
});

test('membership packages are not sold at the cashier', function () {
    $membership = Product::factory()->membership()->create();

    $this->postJson('/api/payments', [
        'customer_id' => $this->customer->id, 'payment_method' => 'cash',
        'items' => [['product_id' => $membership->id, 'quantity' => 1]],
    ])->assertUnprocessable()->assertJsonPath('message', 'Paket membership dijual melalui menu Presensi (check-in).');
});

test('unknown payment methods are rejected', function () {
    $product = Product::factory()->create();

    $this->postJson('/api/payments', [
        'customer_id' => $this->customer->id, 'payment_method' => 'card',
        'items' => [['product_id' => $product->id, 'quantity' => 1]],
    ])->assertUnprocessable()->assertJsonValidationErrors('payment_method');
});

test('admin cancellation restores stock and records who cancelled', function () {
    $product = Product::factory()->create(['stock' => 5]);
    $paymentId = $this->postJson('/api/payments', [
        'customer_id' => $this->customer->id, 'payment_method' => 'cash',
        'items' => [['product_id' => $product->id, 'quantity' => 2]],
    ])->json('data.id');

    $admin = actingAsRole('admin');

    $this->postJson("/api/payments/{$paymentId}/cancel", ['reason' => 'Salah input'])
        ->assertOk()
        ->assertJsonPath('data.status', 'cancelled');

    $payment = Payment::find($paymentId);
    expect($product->fresh()->stock)->toBe(5)
        ->and($payment->cancelled_by)->toBe($admin->id)
        ->and($payment->cancel_reason)->toBe('Salah input');

    $this->postJson("/api/payments/{$paymentId}/cancel")->assertUnprocessable();
});

test('legacy cancel endpoint with payment_id in the body still works', function () {
    actingAsRole('admin');
    $payment = Payment::factory()->create();

    $this->postJson('/api/payments/cancel', ['payment_id' => $payment->id])->assertOk();

    expect($payment->fresh()->status)->toBe(PaymentStatus::Cancelled);
});

test('staff cannot cancel payments', function () {
    $payment = Payment::factory()->create();

    $this->postJson("/api/payments/{$payment->id}/cancel")->assertForbidden();
});

test('history can be filtered by period and searched by invoice or customer name', function () {
    $andi = Customer::factory()->create(['name' => 'Andi Setiawan']);
    Payment::factory()->for($andi)->create(['invoice_number' => 'INV-20261205-0001', 'paid_at' => now()]);
    Payment::factory()->create(['invoice_number' => 'INV-20261101-0001', 'paid_at' => now()->subMonth()]);

    $this->getJson('/api/payments/history?filter=today')->assertOk()->assertJsonCount(1, 'data');
    $this->getJson('/api/payments?search=andi')->assertOk()->assertJsonPath('data.0.customer.name', 'Andi Setiawan');
    $this->getJson('/api/payments?search=20261101')->assertOk()->assertJsonCount(1, 'data');
});

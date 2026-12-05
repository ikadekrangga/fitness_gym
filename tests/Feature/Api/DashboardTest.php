<?php

use App\Models\Payment;

test('admin sees revenue figures', function () {
    actingAsRole('admin');
    Payment::factory()->create(['total_amount' => 150000, 'paid_at' => now()]);

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonPath('data.today_revenue', 150000)
        ->assertJsonCount(7, 'data.revenue_last_7_days');
});

test('staff see operational numbers but not revenue', function () {
    actingAsRole('staff');

    $this->getJson('/api/dashboard')
        ->assertOk()
        ->assertJsonStructure(['data' => ['total_customers', 'active_memberships', 'today_visits', 'expiring_memberships', 'low_stock_products']])
        ->assertJsonMissingPath('data.today_revenue');
});

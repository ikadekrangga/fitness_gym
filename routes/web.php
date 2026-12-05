<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

// Back office (admin & staff). Admin-only actions are enforced by the API routes.
Route::middleware(['auth', 'verified', 'role:admin,staff'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::inertia('customers', 'Customers')->name('customers.index');
    Route::inertia('products', 'Products')->name('products.index');
    Route::inertia('check-in', 'CheckIn')->name('checkin.index');
    Route::inertia('purchase-history', 'PurchaseHistory')->name('purchase-history.index');
});

// Member portal.
Route::middleware(['auth', 'role:customer'])->group(function () {
    Route::inertia('portal', 'portal/Index')->name('portal');
});

require __DIR__.'/settings.php';

<?php

use App\Http\Controllers\WelcomeController;
use Illuminate\Support\Facades\Route;

Route::get('/', WelcomeController::class)->name('home');

// Back office (admin & staff). Admin-only actions are enforced by the API routes.
Route::middleware(['auth', 'verified', 'role:admin,staff'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::inertia('customers', 'Customers')->name('customers.index');
    Route::inertia('products', 'Products')->name('products.index');
    Route::inertia('check-in', 'CheckIn')->name('checkin.index');
    Route::inertia('cashier', 'Cashier')->name('cashier.index');
    Route::inertia('purchase-history', 'PurchaseHistory')->name('purchase-history.index');
    Route::inertia('settings', 'Settings')->name('settings.index');
});

// Member portal.
Route::middleware(['auth', 'role:customer'])->prefix('portal')->group(function () {
    Route::inertia('/', 'portal/Index')->name('portal');
    Route::inertia('history', 'portal/History')->name('portal.history');
    Route::inertia('promo', 'portal/Promo')->name('portal.promo');
    Route::inertia('vouchers', 'portal/Vouchers')->name('portal.vouchers');
    Route::inertia('profile', 'portal/Profile')->name('portal.profile');
});

require __DIR__.'/settings.php';

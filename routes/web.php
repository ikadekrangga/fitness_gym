<?php

use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Features;

Route::inertia('/', 'Welcome', [
    'canRegister' => Features::enabled(Features::registration()),
])->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');
    Route::inertia('customers', 'Customers')->name('customers.index');
    Route::inertia('products', 'Products')->name('products.index');
    Route::inertia('check-in', 'CheckIn')->name('checkin.index');
    Route::inertia('purchase-history', 'PurchaseHistory')->name('purchase-history.index');
});

require __DIR__.'/settings.php';

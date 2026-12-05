<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CheckInController;
use App\Http\Controllers\Api\CustomerController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\MembershipController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\Portal\PortalController;
use App\Http\Controllers\Api\ProductCategoryController;
use App\Http\Controllers\Api\ProductController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\VisitController;
use App\Http\Controllers\Api\VoucherController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Public
|--------------------------------------------------------------------------
*/
Route::middleware('throttle:login')->group(function () {
    Route::post('login', [AuthController::class, 'login'])->name('api.login');
    Route::post('register', [AuthController::class, 'register'])->name('api.register');
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::get('me', [AuthController::class, 'me'])->name('api.me');

    /*
    |----------------------------------------------------------------------
    | Back office: admin & staff
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin,staff')->group(function () {
        Route::get('dashboard', DashboardController::class)->name('api.dashboard');

        Route::get('customers', [CustomerController::class, 'index'])->name('api.customers.index');
        Route::get('customers/stats', [CustomerController::class, 'stats'])->name('api.customers.stats');
        Route::get('customers/export', [CustomerController::class, 'export'])->name('api.customers.export');
        Route::post('customers', [CustomerController::class, 'store'])->name('api.customers.store');
        Route::get('customers/{customer}', [CustomerController::class, 'show'])->name('api.customers.show');
        Route::get('customers/{customer}/payments', [CustomerController::class, 'payments'])->name('api.customers.payments');
        Route::get('customers/{customer}/visits', [CustomerController::class, 'visits'])->name('api.customers.visits');

        Route::get('products', [ProductController::class, 'index'])->name('api.products.index');
        Route::get('products/{product}', [ProductController::class, 'show'])->name('api.products.show');
        Route::get('product-categories', [ProductCategoryController::class, 'index'])->name('api.product-categories.index');
        Route::get('product-categories/{productCategory}', [ProductCategoryController::class, 'show'])->name('api.product-categories.show');

        Route::post('check-in', CheckInController::class)->name('api.check-in');
        Route::get('visits/today', [VisitController::class, 'today'])->name('api.visits.today');
        Route::get('visits/count/today', [VisitController::class, 'todayCount'])->name('api.visits.count-today');
        Route::post('visits/{visit}/check-out', [VisitController::class, 'checkOut'])->name('api.visits.check-out');

        Route::get('memberships', [MembershipController::class, 'index'])->name('api.memberships.index');
        Route::get('memberships/active', [MembershipController::class, 'active'])->name('api.memberships.active');

        Route::get('payments', [PaymentController::class, 'index'])->name('api.payments.index');
        Route::get('payments/history', [PaymentController::class, 'index'])->name('api.payments.history');
        Route::get('payments/revenue/today', [PaymentController::class, 'todayRevenue'])->name('api.payments.revenue-today');
        Route::get('payments/summary', [PaymentController::class, 'summary'])->name('api.payments.summary');
        Route::get('payments/export', [PaymentController::class, 'export'])->name('api.payments.export');
        Route::post('payments', [PaymentController::class, 'store'])->name('api.payments.store');
        Route::get('payments/{payment}', [PaymentController::class, 'show'])->name('api.payments.show');

        Route::get('vouchers', [VoucherController::class, 'index'])->name('api.vouchers.index');
        Route::get('vouchers/{voucher}', [VoucherController::class, 'show'])->name('api.vouchers.show');
        Route::get('vouchers/{voucher}/claims', [VoucherController::class, 'claims'])->name('api.vouchers.claims');

        Route::get('notifications', [NotificationController::class, 'index'])->name('api.notifications.index');
        Route::post('notifications/read-all', [NotificationController::class, 'markAllAsRead'])->name('api.notifications.read-all');
        Route::post('notifications/{id}/read', [NotificationController::class, 'markAsRead'])->name('api.notifications.read');
    });

    /*
    |----------------------------------------------------------------------
    | Admin only
    |----------------------------------------------------------------------
    */
    Route::middleware('role:admin')->group(function () {
        Route::put('customers/{customer}', [CustomerController::class, 'update'])->name('api.customers.update');
        Route::delete('customers/{customer}', [CustomerController::class, 'destroy'])->name('api.customers.destroy');

        Route::post('products', [ProductController::class, 'store'])->name('api.products.store');
        Route::put('products/{product}', [ProductController::class, 'update'])->name('api.products.update');
        Route::delete('products/{product}', [ProductController::class, 'destroy'])->name('api.products.destroy');

        Route::post('product-categories', [ProductCategoryController::class, 'store'])->name('api.product-categories.store');
        Route::put('product-categories/{productCategory}', [ProductCategoryController::class, 'update'])->name('api.product-categories.update');
        Route::delete('product-categories/{productCategory}', [ProductCategoryController::class, 'destroy'])->name('api.product-categories.destroy');

        Route::post('memberships/{membership}/cancel', [MembershipController::class, 'cancel'])->name('api.memberships.cancel');

        Route::post('payments/cancel', [PaymentController::class, 'cancel'])->name('api.payments.cancel-legacy');
        Route::post('payments/{payment}/cancel', [PaymentController::class, 'cancel'])->name('api.payments.cancel');

        Route::post('vouchers', [VoucherController::class, 'store'])->name('api.vouchers.store');
        Route::put('vouchers/{voucher}', [VoucherController::class, 'update'])->name('api.vouchers.update');
        Route::delete('vouchers/{voucher}', [VoucherController::class, 'destroy'])->name('api.vouchers.destroy');

        Route::get('users', [UserController::class, 'index'])->name('api.users.index');
        Route::post('users', [UserController::class, 'store'])->name('api.users.store');
        Route::put('users/{user}', [UserController::class, 'update'])->name('api.users.update');
        Route::delete('users/{user}', [UserController::class, 'destroy'])->name('api.users.destroy');
    });

    /*
    |----------------------------------------------------------------------
    | Member portal: customer
    |----------------------------------------------------------------------
    */
    Route::middleware('role:customer')->prefix('portal')->name('api.portal.')->group(function () {
        Route::get('profile', [PortalController::class, 'profile'])->name('profile');
        Route::put('profile', [PortalController::class, 'updateProfile'])->name('profile.update');
        Route::get('membership', [PortalController::class, 'membership'])->name('membership');
        Route::get('packages', [PortalController::class, 'packages'])->name('packages');
        Route::get('visits', [PortalController::class, 'visits'])->name('visits');
        Route::get('payments', [PortalController::class, 'payments'])->name('payments');
        Route::get('vouchers', [PortalController::class, 'vouchers'])->name('vouchers');
        Route::post('vouchers/{voucher:code}/claim', [PortalController::class, 'claim'])->name('vouchers.claim');
        Route::get('voucher-claims', [PortalController::class, 'claims'])->name('voucher-claims');
    });
});

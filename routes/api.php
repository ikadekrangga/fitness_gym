<?php

use Illuminate\Support\Facades\Route;

/**
 * CONTROLLERS
 */
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CheckInController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\VisitController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ProductCategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;

/*
|--------------------------------------------------------------------------
| PUBLIC ROUTES
|--------------------------------------------------------------------------
*/

/**
 * AUTH
 */
Route::post('/login', [
    AuthController::class,
    'login'
]);

Route::post('/register', [
    AuthController::class,
    'register'
]);

/*
|--------------------------------------------------------------------------
| PROTECTED ROUTES
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')
->group(function () {

    /**
     * AUTH
     */
    Route::post('/logout', [
        AuthController::class,
        'logout'
    ]);

    Route::get('/me', [
        AuthController::class,
        'me'
    ]);

    /*
    |--------------------------------------------------------------------------
    | CHECK-IN
    |--------------------------------------------------------------------------
    */

    Route::post('/check-in', [
        CheckInController::class,
        'checkIn'
    ]);

    /*
    |--------------------------------------------------------------------------
    | MEMBERSHIP
    |--------------------------------------------------------------------------
    */

    Route::get('/memberships', [
        MembershipController::class,
        'getAllMemberships'
    ]);

    Route::post('/memberships', [
        MembershipController::class,
        'createMembership'
    ]);

    Route::post('/memberships/renew', [
        MembershipController::class,
        'renewMembership'
    ]);

    Route::get('/memberships/active', [
        MembershipController::class,
        'getActiveMembership'
    ]);

    /*
    |--------------------------------------------------------------------------
    | PAYMENTS
    |--------------------------------------------------------------------------
    */

    Route::get('/payments', [
        PaymentController::class,
        'getAllPayments'
    ]);

    Route::post('/payments', [
        PaymentController::class,
        'createPayment'
    ]);

    Route::get('/payments/customer/{id}', [
        PaymentController::class,
        'getCustomerPayments'
    ]);

    Route::get('/payments/revenue/today', [
        PaymentController::class,
        'getTodayRevenue'
    ]);

    Route::get('/payments/history', [
        PaymentController::class,
        'getPurchaseHistory'
    ]);

    /*
    |--------------------------------------------------------------------------
    | VISITS
    |--------------------------------------------------------------------------
    */

    Route::get('/visits/today', [
        VisitController::class,
        'getTodayVisit'
    ]);

    Route::get('/visits/customer/{id}', [
        VisitController::class,
        'getCustomerVisitHistory'
    ]);

    Route::get('/visits/count/today', [
        VisitController::class,
        'getTodayVisitorCount'
    ]);

    /*
    |--------------------------------------------------------------------------
    | CUSTOMERS
    |--------------------------------------------------------------------------
    */

    Route::get('/customers', [
        CustomerController::class,
        'getCustomers'
    ]);

    Route::get('/customers/{id}', [
        CustomerController::class,
        'getCustomer'
    ]);

    Route::post('/customers', [
        CustomerController::class,
        'createCustomer'
    ]);

    /*
    |--------------------------------------------------------------------------
    | PRODUCTS & CATEGORIES (READ ONLY FOR ALL AUTHENTICATED USERS)
    |--------------------------------------------------------------------------
    */
    Route::get('/products', [
        ProductController::class,
        'getProductList'
    ]);

    Route::get('/products/{id}', [
        ProductController::class,
        'getProductById'
    ]);

    Route::get('/products/category/{id}', [
        ProductController::class,
        'getProductByCategory'
    ]);

    Route::get('/products/type/{type}', [
        ProductController::class,
        'getProductByType'
    ]);

    Route::get('/product-categories', [
        ProductCategoryController::class,
        'getProductCategoryList'
    ]);

    Route::get('/product-categories/{id}', [
        ProductCategoryController::class,
        'findProductCategory'
    ]);

    /*
    |--------------------------------------------------------------------------
    | ADMIN ONLY ROUTES
    |--------------------------------------------------------------------------
    */

    Route::middleware('role:admin')
    ->group(function () {

        /*
        |--------------------------------------------------------------------------
        | CUSTOMERS (ADMIN WRITE ONLY)
        |--------------------------------------------------------------------------
        */
        Route::put('/customers/{id}', [
            CustomerController::class,
            'updateCustomer'
        ]);

        Route::delete('/customers/{id}', [
            CustomerController::class,
            'deleteCustomer'
        ]);

        /*
        |--------------------------------------------------------------------------
        | MEMBERSHIPS (ADMIN WRITE ONLY)
        |--------------------------------------------------------------------------
        */
        Route::post('/memberships/cancel', [
            MembershipController::class,
            'cancelMembership'
        ]);

        /*
        |--------------------------------------------------------------------------
        | PAYMENTS (ADMIN WRITE ONLY)
        |--------------------------------------------------------------------------
        */
        Route::post('/payments/cancel', [
            PaymentController::class,
            'cancelPayment'
        ]);

        /*
        |--------------------------------------------------------------------------
        | PRODUCTS
        |--------------------------------------------------------------------------
        */

        Route::post('/products', [
            ProductController::class,
            'createProduct'
        ]);

        Route::put('/products/{id}', [
            ProductController::class,
            'updateProduct'
        ]);

        Route::delete('/products/{id}', [
            ProductController::class,
            'deleteProduct'
        ]);

        /*
        |--------------------------------------------------------------------------
        | PRODUCT CATEGORIES
        |--------------------------------------------------------------------------
        */

        Route::post('/product-categories', [
            ProductCategoryController::class,
            'createProductCategory'
        ]);

        Route::put('/product-categories/{id}', [
            ProductCategoryController::class,
            'updateProductCategory'
        ]);

        Route::delete('/product-categories/{id}', [
            ProductCategoryController::class,
            'deleteProductCategory'
        ]);

        /*
        |--------------------------------------------------------------------------
        | DASHBOARD
        |--------------------------------------------------------------------------
        */

        Route::get('/dashboard', [
            DashboardController::class,
            'getDashboardSummary'
        ]);
    });
});
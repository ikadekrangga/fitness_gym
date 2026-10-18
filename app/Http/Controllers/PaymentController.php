<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ApiResponse;
use App\Models\Product;
use App\Models\Customer;

use App\Services\PaymentService;

use Illuminate\Validation\ValidationException;

class PaymentController extends Controller
{
    protected $paymentService;

    public function __construct(
        PaymentService $paymentService
    ) {
        $this->paymentService = $paymentService;
    }

    /**
     * CREATE PAYMENT
     */
    public function createPayment(
        Request $request
    ) {

        try {

            $validated =
                $request->validate([

                'customer_id' =>
                    'required|exists:customers,id',

                'product_id' =>
                    'required|exists:products,id',

                'payment_method' =>
                    'required|in:cash,transfer,virtual_account',
            ]);

            $customer = Customer::findOrFail(
                $validated['customer_id']
            );

            $product = Product::findOrFail(
                $validated['product_id']
            );

            $payment =
                $this->paymentService
                    ->createPayment(

                    $customer,
                    $product,
                    $validated['payment_method']
                );

            return ApiResponse::success(
                $payment,
                'Pembayaran berhasil dibuat!',
                201
            );

        } catch (\Exception $e) {

            return ApiResponse::error(
                'Failed to create payment',
                400,
                $e->getMessage()
            );
        }
    }

    /**
     * CANCEL PAYMENT
     */
    public function cancelPayment(
        Request $request
    ) {

        try {

            $validated =
                $request->validate([

                'payment_id' =>
                    'required|exists:payments,id',
            ]);

            $payment =
                $this->paymentService
                    ->cancelPayment(
                        $validated['payment_id']
                    );

            return ApiResponse::success(
                $payment,
                'Pembayaran berhasil dibatalkan!',
                200
            );

        } catch (\Exception $e) {

            return ApiResponse::error(
                'Failed to cancel payment',
                400,
                $e->getMessage()
            );
        }
    }

    /**
     * CUSTOMER PAYMENT HISTORY
     */
    public function getCustomerPayments(
        $id
    ) {

        try {

            $payments =
                $this->paymentService
                    ->getCustomerPayments($id);

            return ApiResponse::success(
                $payments,
                'Customer payment history retrieved successfully!',
                200
            );

        } catch (\Exception $e) {

            return ApiResponse::error(
                'Failed to retrieve customer payment history',
                400,
                $e->getMessage()
            );
        }
    }

    /**
     * TODAY REVENUE
     */
    public function getTodayRevenue()
    {

        try {

            $revenue =
                $this->paymentService
                    ->getTodayRevenue();

            return ApiResponse::success(
                $revenue,
                'Today revenue retrieved successfully!',
                200
            );

        } catch (\Exception $e) {

            return ApiResponse::error(
                'Failed to retrieve today revenue',
                400,
                $e->getMessage()
            );
        }
    }

    /**
     * GET ALL PAYMENTS
     */
    public function getAllPayments()
    {
        try {
            $payments = $this->paymentService->getAllPayments();
            return ApiResponse::success(
                $payments,
                'All payments retrieved successfully!',
                200
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve payments',
                400,
                $e->getMessage()
            );
        }
    }

    /**
     * PURCHASE HISTORY (WITH FILTERS)
     * Accessible by Admin and Staff
     */
    public function getPurchaseHistory(Request $request)
    {
        try {
            $payments = $this->paymentService->getFilteredPayments(
                $request->query('filter'),
                $request->query('date_from'),
                $request->query('date_to'),
                $request->query('search')
            );

            return ApiResponse::success(
                $payments,
                'Purchase history retrieved successfully!',
                200
            );
        } catch (\Exception $e) {
            return ApiResponse::error(
                'Failed to retrieve purchase history',
                400,
                $e->getMessage()
            );
        }
    }
}

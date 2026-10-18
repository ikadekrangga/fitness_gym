<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Helpers\ApiResponse;
use App\Models\Customer;
use App\Models\Product;

use App\Services\MembershipService;

class MembershipController extends Controller
{
    protected $membershipService;

    public function __construct(
        MembershipService $membershipService
    ) {

        $this->membershipService =
            $membershipService;
    }

    /**
     * CREATE MEMBERSHIP
     */
    public function createMembership(
        Request $request
    ) {

        try {

            /**
             * VALIDATE REQUEST
             */
            $validated =
                $request->validate([

                'customer_id' =>
                    'required|exists:customers,id',

                'product_id' =>
                    'required|exists:products,id',
            ]);

            /**
             * FIND CUSTOMER
             */
            $customer =
                Customer::findOrFail(
                    $validated['customer_id']
                );

            /**
             * FIND PRODUCT
             */
            $product =
                Product::findOrFail(
                    $validated['product_id']
                );

            /**
             * CREATE MEMBERSHIP
             */
            $membership =
                $this->membershipService
                    ->createMembership(
                        $customer,
                        $product
                    );

            /**
             * RESPONSE
             */
            return ApiResponse::success(
                $membership,
                'Membership created successfully!',
                201
            );

        } catch (\Exception $e) {

            return ApiResponse::error(
                'Failed to create membership',
                400,
                $e->getMessage()
            );
        }
    }

    /**
     * GET ACTIVE MEMBERSHIP
     */
    public function getActiveMembership(
        Request $request
    ) {

        try {

            /**
             * VALIDATE
             */
            $validated =
                $request->validate([

                'customer_id' =>
                    'required|exists:customers,id'
            ]);

            /**
             * FIND CUSTOMER
             */
            $customer =
                Customer::findOrFail(
                    $validated['customer_id']
                );

            /**
             * GET ACTIVE MEMBERSHIP
             */
            $membership =
                $this->membershipService
                    ->getActiveMembership(
                        $customer
                    );

            /**
             * CHECK MEMBERSHIP
             */
            if (!$membership) {
                return ApiResponse::notFound(
                    'Customer tidak memiliki membership aktif',
                    404,
                    null
                );
            }

            /**
             * RESPONSE
             */
            return ApiResponse::success(
                $membership,
                'Active membership retrieved successfully!',
                200
            );

        } catch (\Exception $e) {

            return ApiResponse::error(
                'Failed to retrieve active membership',
                400,
                $e->getMessage()
            );
        }
    }

    /**
     * RENEW MEMBERSHIP
     */
    public function renewMembership(
        Request $request
    ) {

        try {

            /**
             * VALIDATE
             */
            $validated =
                $request->validate([

                'customer_id' =>
                    'required|exists:customers,id',

                'product_id' =>
                    'required|exists:products,id'
            ]);

            /**
             * FIND CUSTOMER
             */
            $customer =
                Customer::findOrFail(
                    $validated['customer_id']
                );

            /**
             * FIND PRODUCT
             */
            $product =
                Product::findOrFail(
                    $validated['product_id']
                );

            /**
             * RENEW MEMBERSHIP
             */
            $membership =
                $this->membershipService
                    ->renewMembership(
                        $customer,
                        $product
                    );

            /**
             * RESPONSE
             */
            return ApiResponse::success(
                $membership,
                'Membership renewed successfully!',
                200
            );

        } catch (\Exception $e) {

            return ApiResponse::error(
                'Failed to renew membership',
                400,
                $e->getMessage()
            );
        }
    }

    /**
     * CANCEL MEMBERSHIP
     */
    public function cancelMembership(
        Request $request
    ) {

        try {

            /**
             * VALIDATE
             */
            $validated =
                $request->validate([

                'customer_id' =>
                    'required|exists:customers,id'
            ]);

            /**
             * FIND CUSTOMER
             */
            $customer =
                Customer::findOrFail(
                    $validated['customer_id']
                );

            /**
             * CANCEL MEMBERSHIP
             */
            $membership =
                $this->membershipService
                    ->cancelMembership(
                        $customer
                    );

            /**
             * RESPONSE
             */
            return ApiResponse::success(
                $membership,
                'Membership cancelled successfully!',
                200
            );

        } catch (\Exception $e) {

            return ApiResponse::error(
                'Failed to cancel membership',
                400,
                $e->getMessage()
            );
        }
    }

    /**
     * GET ALL MEMBERSHIPS
     */
    public function getAllMemberships()
    {

        try {

            /**
             * GET ALL MEMBERSHIPS
             */
            $memberships =
                $this->membershipService
                    ->getAllMemberships();

            /**
             * RESPONSE
             */
            return ApiResponse::success(
                $memberships,
                'Memberships retrieved successfully!',
                200
            );

        } catch (\Exception $e) {

            return ApiResponse::error(
                'Failed to retrieve memberships',
                400,
                $e->getMessage()
            );
                
        }
    }
}
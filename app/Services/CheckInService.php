<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Product;

class CheckInService
{
    protected $membershipService;
    protected $paymentService;
    protected $visitService;

    public function __construct(
        MembershipService $membershipService,
        PaymentService $paymentService,
        VisitService $visitService
    ) {

        $this->membershipService =
            $membershipService;

        $this->paymentService =
            $paymentService;

        $this->visitService =
            $visitService;
    }

    public function checkIn(
        $customerId,
        $productId,
        $paymentMethod,
        $action
    ) {

        $customer =
            Customer::findOrFail($customerId);

        $product =
            Product::findOrFail($productId);

        /**
         * ACTIVE MEMBERSHIP
         */
        $membership = $this->membershipService->getActiveMembership($customer);
        if ($membership) {
            return $this->visitService->createVisit(
                $customer,
                $membership
            );
        }

        /**
         * REGISTER NEW MEMBERSHIP
         */
        if (
            $action == 'register_membership'
        ) {

            $this->paymentService
                ->createPayment(
                    $customer,
                    $product,
                    $paymentMethod
                );

            $membership =
                $this->membershipService
                    ->createMembership(
                        $customer,
                        $product
                    );

            return $this->visitService
                ->createVisit(
                    $customer,
                    $membership
                );
        }

        /**
         * RENEW MEMBERSHIP
         */
        if (
            $action == 'renew_membership'
        ) {

            $this->paymentService
                ->createPayment(
                    $customer,
                    $product,
                    $paymentMethod
                );

            $membership =
                $this->membershipService
                    ->renewMembership(
                        $customer,
                        $product
                    );

            return $this->visitService
                ->createVisit(
                    $customer,
                    $membership
                );
        }

        /**
         * CUSTOMER CANCEL
         */
        throw new \Exception(
            'Customer batal gym!'
        );
    }
}
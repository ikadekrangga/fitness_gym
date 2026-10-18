<?php

namespace App\Http\Controllers;

use App\Helpers\ApiResponse;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Visit;

class DashboardController extends Controller
{
    /**
     * DASHBOARD SUMMARY
     */
    public function getDashboardSummary()
    {
        try {

            /**
             * TOTAL CUSTOMERS
             */
            $totalCustomers = Customer::count();

            /**
             * ACTIVE MEMBERSHIPS
             */
            $activeMemberships = Membership::where(
                'status',
                'active'
            )
            ->where(
                'end_date',
                '>',
                now()
            )
            ->count();

            /**
             * TODAY VISITS
             */
            $todayVisits = Visit::whereDate(
                'check_in_time',
                today()
            )->count();

            /**
             * TODAY REVENUE
             */
            $todayRevenue = Payment::where(
                'status',
                'paid'
            )
            ->whereDate(
                'paid_at',
                today()
            )
            ->sum('total_amount');

            /**
             * TOTAL REVENUE
             */
            $totalRevenue = Payment::where(
                'status',
                'paid'
            )
            ->sum('total_amount');

            /**
             * FINAL RESPONSE DATA
             */
            $dashboardData = [
                'total_customers' => $totalCustomers,
                'active_memberships' => $activeMemberships,
                'today_visits' => $todayVisits,
                'today_revenue' => $todayRevenue,
                'total_revenue' => $totalRevenue,
            ];

            /**
             * SUCCESS RESPONSE
             */
            return ApiResponse::success(
                $dashboardData,
                'Dashboard summary retrieved successfully',
                200
            );

        } catch (\Exception $e) {

            /**
             * ERROR RESPONSE
             */
            return ApiResponse::error(
                $e->getMessage(),
                500
            );
        }
    }
}
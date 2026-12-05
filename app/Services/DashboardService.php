<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Product;
use App\Models\Visit;

class DashboardService
{
    public function __construct(private readonly PaymentService $payments) {}

    public function summary(bool $includeRevenue): array
    {
        $summary = [
            'total_customers' => Customer::count(),
            'new_customers_this_month' => Customer::where('created_at', '>=', now()->startOfMonth())->count(),
            'active_memberships' => Membership::query()
                ->where('status', MembershipStatus::Active)
                ->where('start_date', '<=', now())
                ->where('end_date', '>', now())
                ->distinct('customer_id')
                ->count('customer_id'),
            'expiring_memberships' => Membership::query()
                ->where('status', MembershipStatus::Active)
                ->whereBetween('end_date', [now(), now()->addDays(config('gym.membership_expiring_days'))])
                ->count(),
            'today_visits' => Visit::whereDate('check_in_time', today())->count(),
            'yesterday_visits' => Visit::whereDate('check_in_time', today()->subDay())->count(),
            'low_stock_products' => Product::query()
                ->active()
                ->whereNotNull('stock')
                ->where('stock', '<=', config('gym.low_stock_threshold'))
                ->count(),
        ];

        if ($includeRevenue) {
            $summary['today_revenue'] = $this->payments->revenueOn(today());
            $summary['yesterday_revenue'] = $this->payments->revenueOn(today()->subDay());
            $summary['total_revenue'] = (float) Payment::where('status', PaymentStatus::Paid)->sum('total_amount');
            $summary['revenue_last_7_days'] = collect(range(6, 0))
                ->map(fn (int $daysAgo) => today()->subDays($daysAgo))
                ->map(fn ($day) => ['date' => $day->toDateString(), 'total' => $this->payments->revenueOn($day)])
                ->all();
        }

        return $summary;
    }
}

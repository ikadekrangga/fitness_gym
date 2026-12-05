<?php

namespace App\Services;

use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Database\Eloquent\Collection;

class VisitService
{
    /** A check-in today that has not been checked out yet. */
    public function openVisitToday(Customer $customer): ?Visit
    {
        return $customer->visits()
            ->whereDate('check_in_time', today())
            ->whereNull('check_out_time')
            ->first();
    }

    public function record(Customer $customer, Membership $membership, ?User $recorder): Visit
    {
        return Visit::create([
            'customer_id' => $customer->id,
            'membership_id' => $membership->id,
            'user_id' => $recorder?->id,
            'check_in_time' => now(),
        ]);
    }

    public function checkOut(Visit $visit): Visit
    {
        if ($visit->check_out_time !== null) {
            throw new BusinessRuleException('Pelanggan sudah check-out.');
        }

        $visit->update(['check_out_time' => now()]);

        return $visit;
    }

    /** @return Collection<int, Visit> */
    public function today(): Collection
    {
        return Visit::query()
            ->with(['customer', 'membership.product', 'recorder'])
            ->whereDate('check_in_time', today())
            ->latest('check_in_time')
            ->get();
    }

    public function todayCount(): int
    {
        return Visit::whereDate('check_in_time', today())->count();
    }
}

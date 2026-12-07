<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Product;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class MembershipService
{
    /** The membership granting access right now (started and not yet ended). */
    public function activeFor(Customer $customer): ?Membership
    {
        return $customer->memberships()
            ->where('status', MembershipStatus::Active)
            ->where('start_date', '<=', now())
            ->where('end_date', '>', now())
            ->orderBy('start_date')
            ->first();
    }

    /** End of the last paid period, including renewals queued after the current one. */
    public function coveredUntil(Customer $customer): ?CarbonInterface
    {
        $end = $customer->memberships()
            ->where('status', MembershipStatus::Active)
            ->where('end_date', '>', now())
            ->max('end_date');

        return $end ? now()->parse($end) : null;
    }

    /**
     * Creates the membership period bought by $payment.
     *
     * A renewal never edits the existing row: it adds a new period that starts
     * when the current coverage ends. Each period is linked to its payment, so
     * cancelling a payment cancels exactly the period it paid for.
     */
    public function createPeriod(Customer $customer, Product $product, Payment $payment): Membership
    {
        if (! $product->type->isMembership() || ! $product->duration) {
            throw new BusinessRuleException("{$product->name} bukan paket membership.");
        }

        $start = $this->coveredUntil($customer) ?? now();

        return Membership::create([
            'customer_id' => $customer->id,
            'product_id' => $product->id,
            'payment_id' => $payment->id,
            'duration' => $product->duration,
            'status' => MembershipStatus::Active,
            'start_date' => $start,
            'end_date' => $start->addDays($product->duration),
        ]);
    }

    public function cancel(Membership $membership): Membership
    {
        if ($membership->status !== MembershipStatus::Active) {
            throw new BusinessRuleException('Hanya membership aktif yang bisa dibatalkan.');
        }

        $membership->update(['status' => MembershipStatus::Cancelled]);

        return $membership;
    }

    /** Marks memberships whose period has ended as inactive. Returns the number updated. */
    public function expireLapsed(): int
    {
        return Membership::query()
            ->where('status', MembershipStatus::Active)
            ->where('end_date', '<=', now())
            ->update(['status' => MembershipStatus::Inactive, 'updated_at' => now()]);
    }

    /** @param  array{status?: string, customer_id?: int, expiring_within_days?: int}  $filters */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        return Membership::query()
            ->with(['customer', 'product'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['customer_id'] ?? null, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($filters['expiring_within_days'] ?? null, fn ($q, $days) => $q
                ->where('status', MembershipStatus::Active)
                ->whereBetween('end_date', [now(), now()->addDays((int) $days)]))
            // Expiring lists show the soonest first; everything else the newest first.
            ->orderBy('end_date', isset($filters['expiring_within_days']) ? 'asc' : 'desc')
            ->paginate($perPage);
    }
}

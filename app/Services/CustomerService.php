<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\LazyCollection;

class CustomerService
{
    /**
     * @param  array{search?: string|null, status?: string|null, product_id?: int|null}  $filters
     *                                                                                             status: active | expiring | inactive
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->query($filters)->with('activeMembership.product')->orderBy('name')->paginate($perPage);
    }

    /** Counts for the status tabs on the Pelanggan page. */
    public function stats(): array
    {
        return [
            'all' => Customer::count(),
            'active' => $this->query(['status' => 'active'])->count(),
            'expiring' => $this->query(['status' => 'expiring'])->count(),
            'inactive' => $this->query(['status' => 'inactive'])->count(),
        ];
    }

    /** @return LazyCollection<int, Customer> */
    public function forExport(array $filters): LazyCollection
    {
        return $this->query($filters)->with('activeMembership.product')->orderBy('name')->lazy();
    }

    /** @return Builder<Customer> */
    private function query(array $filters): Builder
    {
        $search = $filters['search'] ?? null;
        $expiringDays = config('gym.membership_expiring_days');

        $current = fn (Builder $q) => $q->where('status', MembershipStatus::Active)
            ->where('start_date', '<=', now())
            ->where('end_date', '>', now());

        return Customer::query()
            ->when($search, fn ($q) => $q->where(fn ($inner) => $inner
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('phone', "%{$search}%")
                ->orWhereLike('email', "%{$search}%")))
            ->when($filters['product_id'] ?? null, fn ($q, $productId) => $q
                ->whereHas('memberships', fn ($m) => $current($m)->where('product_id', $productId)))
            ->when(($filters['status'] ?? null) === 'active', fn ($q) => $q->whereHas('memberships', $current))
            ->when(($filters['status'] ?? null) === 'expiring', fn ($q) => $q
                ->whereHas('memberships', $current)
                // Expiring = no paid period continues beyond the window.
                ->whereDoesntHave('memberships', fn ($m) => $m
                    ->where('status', MembershipStatus::Active)
                    ->where('end_date', '>', now()->addDays($expiringDays))))
            ->when(($filters['status'] ?? null) === 'inactive', fn ($q) => $q->whereDoesntHave('memberships', $current));
    }

    public function create(array $data): Customer
    {
        return Customer::create($data);
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);

        return $customer;
    }

    /** Soft delete: payments, memberships and visits stay in the books. */
    public function delete(Customer $customer): void
    {
        $customer->delete();
    }
}

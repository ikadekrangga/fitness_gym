<?php

namespace App\Services;

use App\Models\Customer;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class CustomerService
{
    public function paginate(?string $search, int $perPage): LengthAwarePaginator
    {
        return Customer::query()
            ->with('activeMembership.product')
            ->when($search, fn ($q) => $q->where(fn ($inner) => $inner
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('phone', "%{$search}%")
                ->orWhereLike('email', "%{$search}%")))
            ->orderBy('name')
            ->paginate($perPage);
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

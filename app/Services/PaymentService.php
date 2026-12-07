<?php

namespace App\Services;

use App\Enums\MembershipStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\VoucherClaimStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\VoucherClaim;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;

class PaymentService
{
    public function __construct(
        private readonly InvoiceNumberGenerator $invoices,
        private readonly VoucherService $vouchers,
    ) {}

    /**
     * Records a paid sale atomically: validates products, stock and vouchers,
     * issues the invoice number, decrements stock and redeems voucher claims.
     * Any failure rolls back everything.
     *
     * @param  list<array{product_id: int, quantity: int, voucher_code?: string|null}>  $items
     * @param  bool  $allowMembership  Only the check-in flow may sell membership packages,
     *                                 because it also creates the membership period.
     */
    public function checkout(
        Customer $customer,
        array $items,
        PaymentMethod $method,
        ?User $cashier,
        bool $allowMembership = false,
    ): Payment {
        return DB::transaction(function () use ($customer, $items, $method, $cashier, $allowMembership) {
            // Lock in a fixed order (by id) so concurrent sales cannot deadlock.
            $products = Product::query()
                ->whereIn('id', array_column($items, 'product_id'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            $lines = [];
            $usedClaimIds = [];
            $subtotal = 0.0;
            $discountTotal = 0.0;

            foreach ($items as $item) {
                /** @var Product|null $product */
                $product = $products->get($item['product_id']);
                $quantity = (int) $item['quantity'];

                if (! $product || ! $product->is_active) {
                    throw new BusinessRuleException('Produk '.($product->name ?? "#{$item['product_id']}").' tidak aktif.');
                }

                if ($product->type->isMembership()) {
                    if (! $allowMembership) {
                        throw new BusinessRuleException('Paket membership dijual melalui menu Presensi (check-in).');
                    }
                    if ($quantity !== 1) {
                        throw new BusinessRuleException('Paket membership hanya bisa dibeli 1 per transaksi.');
                    }
                }

                $claim = empty($item['voucher_code'])
                    ? null
                    : $this->vouchers->lockRedeemableClaim($item['voucher_code'], $customer, $product);

                if ($claim && in_array($claim->id, $usedClaimIds, true)) {
                    throw new BusinessRuleException("Voucher {$item['voucher_code']} hanya bisa dipakai untuk satu produk.");
                }
                if ($claim) {
                    $usedClaimIds[] = $claim->id;
                }

                if ($product->tracksStock()) {
                    // A claim on this product already booked one unit for this customer.
                    $ownBooking = $claim && $claim->voucher->product_id === $product->id ? 1 : 0;
                    $available = $product->availableStock() + $ownBooking;

                    if ($quantity > $available) {
                        throw new BusinessRuleException("Stok {$product->name} tidak cukup (tersedia {$available}).");
                    }
                }

                $price = (float) $product->price;
                // One voucher discounts one unit.
                $discount = $claim ? $claim->voucher->discountFor($price) : 0.0;
                $lineTotal = round($price * $quantity - $discount, 2);

                $subtotal += $price * $quantity;
                $discountTotal += $discount;
                $lines[] = compact('product', 'quantity', 'price', 'discount', 'lineTotal', 'claim');
            }

            $payment = Payment::create([
                'customer_id' => $customer->id,
                'user_id' => $cashier?->id,
                'invoice_number' => $this->invoices->next(),
                'method' => $method,
                'subtotal_amount' => round($subtotal, 2),
                'discount_amount' => round($discountTotal, 2),
                'total_amount' => round($subtotal - $discountTotal, 2),
                'status' => PaymentStatus::Paid,
                'paid_at' => now(),
            ]);

            foreach ($lines as $line) {
                $payment->items()->create([
                    'product_id' => $line['product']->id,
                    'voucher_claim_id' => $line['claim']?->id,
                    'quantity' => $line['quantity'],
                    'price' => $line['price'],
                    'discount_amount' => $line['discount'],
                    'subtotal' => $line['lineTotal'],
                ]);

                if ($line['product']->tracksStock()) {
                    $line['product']->decrement('stock', $line['quantity']);
                }

                $line['claim']?->update([
                    'status' => VoucherClaimStatus::Used,
                    'used_at' => now(),
                    'payment_id' => $payment->id,
                ]);
            }

            return $payment->load(['items.product', 'customer', 'cashier']);
        });
    }

    /**
     * Admin cancels a paid transaction: restores stock, cancels the membership
     * period it paid for and gives back voucher claims that are still valid.
     */
    public function cancel(Payment $payment, User $admin, ?string $reason = null): Payment
    {
        return DB::transaction(function () use ($payment, $admin, $reason) {
            $payment = Payment::query()->with('items.product')->lockForUpdate()->findOrFail($payment->id);

            if ($payment->status !== PaymentStatus::Paid) {
                throw new BusinessRuleException('Hanya transaksi berstatus lunas yang bisa dibatalkan.');
            }

            foreach ($payment->items as $item) {
                if ($item->product?->tracksStock()) {
                    Product::withTrashed()->whereKey($item->product_id)->increment('stock', $item->quantity);
                }
            }

            // The membership period bought by this payment no longer grants access.
            $payment->memberships()->update(['status' => MembershipStatus::Cancelled]);

            VoucherClaim::query()->where('payment_id', $payment->id)->get()->each(
                fn (VoucherClaim $claim) => $claim->update([
                    'status' => $claim->expires_at->isFuture() ? VoucherClaimStatus::Claimed : VoucherClaimStatus::Expired,
                    'used_at' => null,
                    'payment_id' => null,
                ])
            );

            $payment->update([
                'status' => PaymentStatus::Cancelled,
                'cancelled_at' => now(),
                'cancelled_by' => $admin->id,
                'cancel_reason' => $reason,
            ]);

            return $payment->load(['items.product', 'customer', 'cashier']);
        });
    }

    /**
     * @param  array{period?: string|null, date_from?: string|null, date_to?: string|null, search?: string|null,
     *               status?: string|null, payment_method?: string|null, customer_id?: int|null}  $filters
     */
    public function paginate(array $filters, int $perPage): LengthAwarePaginator
    {
        return $this->filtered($filters)
            ->with(['customer', 'items.product', 'cashier'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate($perPage);
    }

    /** Totals for the summary cards of the Riwayat Transaksi page. */
    public function summary(array $filters): array
    {
        $filters = array_diff_key($filters, ['status' => true]);

        return [
            'count' => $this->filtered($filters)->count(),
            'revenue' => (float) $this->filtered($filters)->where('status', PaymentStatus::Paid)->sum('total_amount'),
            'cancelled' => $this->filtered($filters)->where('status', PaymentStatus::Cancelled)->count(),
        ];
    }

    /** @return LazyCollection<int, Payment> */
    public function forExport(array $filters): LazyCollection
    {
        return $this->filtered($filters)->with(['customer', 'items.product', 'cashier'])->orderBy('paid_at')->lazy();
    }

    /** @return Builder<Payment> */
    private function filtered(array $filters): Builder
    {
        $query = Payment::query();

        match ($filters['period'] ?? null) {
            'today' => $query->whereDate('paid_at', today()),
            'week' => $query->whereBetween('paid_at', [now()->startOfWeek(), now()->endOfWeek()]),
            'month' => $query->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()]),
            'custom' => $query->when(
                ($filters['date_from'] ?? null) && ($filters['date_to'] ?? null),
                fn ($q) => $q->whereBetween('paid_at', [
                    now()->parse($filters['date_from'])->startOfDay(),
                    now()->parse($filters['date_to'])->endOfDay(),
                ]),
            ),
            default => null,
        };

        return $query
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['payment_method'] ?? null, fn ($q, $method) => $q->where('method', $method))
            ->when($filters['customer_id'] ?? null, fn ($q, $id) => $q->where('customer_id', $id))
            ->when($filters['search'] ?? null, fn ($q, $search) => $q->where(fn ($inner) => $inner
                ->whereLike('invoice_number', "%{$search}%")
                ->orWhereHas('customer', fn ($c) => $c->withTrashed()->whereLike('name', "%{$search}%"))));
    }

    public function revenueOn(\DateTimeInterface $date): float
    {
        return (float) Payment::query()
            ->where('status', PaymentStatus::Paid)
            ->whereDate('paid_at', $date)
            ->sum('total_amount');
    }
}

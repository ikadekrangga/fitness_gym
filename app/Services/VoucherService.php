<?php

namespace App\Services;

use App\Enums\VoucherClaimStatus;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Product;
use App\Models\User;
use App\Models\Voucher;
use App\Models\VoucherClaim;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Limited-quota vouchers (first come, first served).
 *
 * Rules agreed for NR Gym:
 * - A voucher has a fixed quota; claims beyond it are rejected.
 * - Each customer may claim a given voucher at most once.
 * - A voucher tied to a stock-tracked product books one unit per claim
 *   until the claim is used or expires.
 */
class VoucherService
{
    public function create(array $data, User $admin): Voucher
    {
        $voucher = new Voucher($data);
        $voucher->created_by = $admin->id;
        $voucher->save();

        return $voucher;
    }

    public function update(Voucher $voucher, array $data): Voucher
    {
        $voucher->update($data);

        return $voucher;
    }

    /** Soft delete: existing claims and payment history keep pointing at it. */
    public function delete(Voucher $voucher): void
    {
        $voucher->update(['is_active' => false]);
        $voucher->delete();
    }

    /**
     * Vouchers shown in the member portal, each with a claim_state for this customer:
     * claimed | sold_out | out_of_stock | available.
     *
     * @return Collection<int, Voucher>
     */
    public function listForCustomer(Customer $customer): Collection
    {
        $claimedIds = $customer->voucherClaims()->pluck('voucher_id')->all();

        return Voucher::claimable()
            ->with('product')
            ->orderBy('claim_end_at')
            ->get()
            ->each(function (Voucher $voucher) use ($claimedIds) {
                $voucher->setAttribute('claim_state', match (true) {
                    in_array($voucher->id, $claimedIds, true) => 'claimed',
                    $voucher->remainingQuota() === 0 => 'sold_out',
                    $voucher->product?->tracksStock() && $voucher->product->availableStock() < 1 => 'out_of_stock',
                    default => 'available',
                });
            });
    }

    public function claim(Voucher $voucher, Customer $customer): VoucherClaim
    {
        return DB::transaction(function () use ($voucher, $customer) {
            if (! Voucher::claimable()->whereKey($voucher->id)->exists()) {
                throw new BusinessRuleException('Voucher tidak sedang dalam periode klaim.');
            }

            if ($customer->voucherClaims()->where('voucher_id', $voucher->id)->exists()) {
                throw new BusinessRuleException('Anda sudah pernah mengklaim voucher ini.');
            }

            // Atomic quota check: only succeeds while claimed_count < quota.
            $taken = Voucher::query()
                ->whereKey($voucher->id)
                ->whereColumn('claimed_count', '<', 'quota')
                ->update(['claimed_count' => DB::raw('claimed_count + 1')]);

            if ($taken === 0) {
                throw new BusinessRuleException('Kuota voucher sudah habis.');
            }

            if ($voucher->product_id) {
                // Lock the product row so stock checks and bookings are serialized.
                $product = Product::query()->lockForUpdate()->findOrFail($voucher->product_id);

                if ($product->tracksStock() && $product->availableStock() < 1) {
                    throw new BusinessRuleException('Stok promo sudah habis. Coba lagi jika ada voucher yang kedaluwarsa.');
                }
            }

            $claimedAt = now();
            $expiresAt = $claimedAt->addDays($voucher->valid_days);
            if ($expiresAt->greaterThan($voucher->valid_until)) {
                $expiresAt = $voucher->valid_until;
            }

            try {
                return VoucherClaim::create([
                    'voucher_id' => $voucher->id,
                    'customer_id' => $customer->id,
                    'status' => VoucherClaimStatus::Claimed,
                    'claimed_at' => $claimedAt,
                    'expires_at' => $expiresAt,
                ]);
            } catch (UniqueConstraintViolationException) {
                // Two simultaneous claims by the same customer: the unique index decides.
                throw new BusinessRuleException('Anda sudah pernah mengklaim voucher ini.');
            }
        });
    }

    /**
     * Finds and locks the customer's redeemable claim for $code on $product.
     * Must run inside the payment transaction.
     */
    public function lockRedeemableClaim(string $code, Customer $customer, Product $product): VoucherClaim
    {
        $claim = VoucherClaim::query()
            ->where('customer_id', $customer->id)
            ->whereHas('voucher', fn ($q) => $q->withTrashed()->where('code', strtoupper($code)))
            ->with('voucher')
            ->lockForUpdate()
            ->first();

        if (! $claim) {
            throw new BusinessRuleException("Voucher {$code} belum diklaim oleh pelanggan ini.");
        }

        if (! $claim->isRedeemable()) {
            throw new BusinessRuleException("Voucher {$code} sudah dipakai atau kedaluwarsa.");
        }

        if ($claim->voucher->product_id !== null && $claim->voucher->product_id !== $product->id) {
            throw new BusinessRuleException("Voucher {$code} hanya berlaku untuk {$claim->voucher->product->name}.");
        }

        return $claim;
    }

    /** Releases bookings of claims that passed their expiry. Returns the number expired. */
    public function expireClaims(): int
    {
        return VoucherClaim::query()
            ->where('status', VoucherClaimStatus::Claimed)
            ->where('expires_at', '<=', now())
            ->update(['status' => VoucherClaimStatus::Expired, 'updated_at' => now()]);
    }
}

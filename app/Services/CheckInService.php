<?php

namespace App\Services;

use App\Enums\CheckInAction;
use App\Enums\PaymentMethod;
use App\Exceptions\BusinessRuleException;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\Payment;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use Illuminate\Support\Facades\DB;

/**
 * Front-desk check-in (menu Presensi).
 *
 * visit               -> customer must already have an active membership.
 * register_membership -> customer has no active membership; buys one, then checks in.
 * renew_membership    -> customer buys another period (queued after the current one), then checks in.
 *
 * Payment, membership and visit are written in ONE transaction: either all
 * succeed or nothing is saved.
 */
class CheckInService
{
    public function __construct(
        private readonly MembershipService $memberships,
        private readonly PaymentService $payments,
        private readonly VisitService $visits,
    ) {}

    /**
     * @return array{visit: Visit, membership: Membership, payment: Payment|null}
     */
    public function checkIn(
        Customer $customer,
        CheckInAction $action,
        ?User $staff,
        ?int $productId = null,
        ?PaymentMethod $method = null,
        ?string $voucherCode = null,
    ): array {
        return DB::transaction(function () use ($customer, $action, $staff, $productId, $method, $voucherCode) {
            // Serialize check-ins for the same customer (double-click, two desks).
            Customer::query()->whereKey($customer->id)->lockForUpdate()->first();

            $active = $this->memberships->activeFor($customer);
            $openVisit = $this->visits->openVisitToday($customer);
            $payment = null;

            if ($action === CheckInAction::Visit) {
                if (! $active) {
                    throw new BusinessRuleException('Pelanggan tidak memiliki membership aktif. Pilih daftar atau perpanjang membership.');
                }
                if ($openVisit) {
                    throw new BusinessRuleException('Pelanggan sudah check-in hari ini dan belum check-out.');
                }
            }

            if ($action === CheckInAction::RegisterMembership && $active) {
                throw new BusinessRuleException('Pelanggan masih memiliki membership aktif. Gunakan perpanjang membership.');
            }

            if ($action !== CheckInAction::Visit) {
                $product = Product::query()->findOrFail($productId);

                if (! $product->type->isMembership()) {
                    throw new BusinessRuleException('Produk yang dipilih bukan paket membership.');
                }

                $payment = $this->payments->checkout(
                    customer: $customer,
                    items: [['product_id' => $product->id, 'quantity' => 1, 'voucher_code' => $voucherCode]],
                    method: $method,
                    cashier: $staff,
                    allowMembership: true,
                );

                $period = $this->memberships->createPeriod($customer, $product, $payment);
                $active ??= $period;
            }

            // Renewing while already inside the gym must not create a second visit.
            $visit = $openVisit ?? $this->visits->record($customer, $active, $staff);

            return [
                'visit' => $visit->load(['customer', 'membership.product']),
                'membership' => $active->load('product'),
                'payment' => $payment,
            ];
        });
    }
}

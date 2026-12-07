<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Models\Customer;
use App\Models\Membership;
use App\Models\Product;
use App\Models\User;
use App\Models\Visit;
use App\Services\PaymentService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Date;

/**
 * Realistic demo data for local development, QA and screenshots.
 * Run after DatabaseSeeder: php artisan db:seed --class=DemoSeeder
 */
class DemoSeeder extends Seeder
{
    public function run(PaymentService $payments): void
    {
        $staff = User::where('email', 'staff@nrgym.com')->firstOrFail();
        $packages = Product::where('type', ProductType::Membership)->get()->keyBy('duration');
        $retail = Product::whereIn('type', [ProductType::Suplemen, ProductType::Drink])->get();

        $customers = Customer::factory()->count(40)->create();

        foreach ($customers as $index => $customer) {
            // Spread customers over active, expiring and lapsed memberships.
            $endsIn = match (true) {
                $index % 7 === 0 => -5,
                $index % 5 === 0 => random_int(1, 6),
                default => random_int(8, 80),
            };
            $package = $packages[$endsIn > 30 ? 90 : 30] ?? $packages->first();

            $membership = Membership::factory()->for($customer)->for($package)->create([
                'duration' => $package->duration,
                'start_date' => now()->addDays($endsIn - $package->duration),
                'end_date' => now()->addDays($endsIn),
            ]);

            if ($endsIn > 0 && $index % 3 === 0) {
                Visit::create([
                    'customer_id' => $customer->id,
                    'membership_id' => $membership->id,
                    'user_id' => $staff->id,
                    'check_in_time' => today()->setTime(6 + $index % 12, ($index * 7) % 60),
                ]);
            }
        }

        // A week of cashier sales so the dashboard chart and history have data.
        $today = now();
        foreach (range(6, 0) as $daysAgo) {
            Date::setTestNow($today->subDays($daysAgo)->setTime(8 + $daysAgo, 15));
            foreach ($customers->random(random_int(3, 7)) as $customer) {
                // Only pick products that still have enough unreserved stock,
                // otherwise the checkout (correctly) rejects the sale.
                $items = $retail->random(random_int(1, 2))
                    ->map(fn (Product $p) => ['product' => $p->fresh(), 'quantity' => random_int(1, 2)])
                    ->filter(fn (array $line) => $line['product']->availableStock() >= $line['quantity'])
                    ->map(fn (array $line) => ['product_id' => $line['product']->id, 'quantity' => $line['quantity']])
                    ->values()->all();

                if ($items === []) {
                    continue;
                }

                $payments->checkout($customer, $items, collect(PaymentMethod::cases())->random(), $staff);
            }
        }
        Date::setTestNow();
    }
}

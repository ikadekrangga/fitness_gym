<?php

namespace App\Console\Commands;

use App\Enums\MembershipStatus;
use App\Enums\UserRole;
use App\Models\Membership;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LowStockNotification;
use App\Notifications\MembershipsExpiringNotification;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;

/** Daily alerts for the back office: low stock and memberships about to end. */
class SendOperationalAlerts extends Command
{
    protected $signature = 'gym:send-alerts';

    protected $description = 'Notify admins and staff about low stock and expiring memberships';

    public function handle(): int
    {
        $recipients = User::query()
            ->whereIn('role', [UserRole::Admin, UserRole::Staff])
            ->where('is_active', true)
            ->get();

        $lowStock = Product::query()
            ->active()
            ->whereNotNull('stock')
            ->where('stock', '<=', config('gym.low_stock_threshold'))
            ->orderBy('stock')
            ->get();

        if ($lowStock->isNotEmpty()) {
            Notification::send($recipients, new LowStockNotification($lowStock));
        }

        $days = config('gym.membership_expiring_days');
        $expiring = Membership::query()
            ->where('status', MembershipStatus::Active)
            ->whereBetween('end_date', [now(), now()->addDays($days)])
            ->count();

        if ($expiring > 0) {
            Notification::send($recipients, new MembershipsExpiringNotification($expiring, $days));
        }

        $this->info("Stok menipis: {$lowStock->count()}, membership segera berakhir: {$expiring}.");

        return self::SUCCESS;
    }
}

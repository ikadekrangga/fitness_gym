<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class MembershipsExpiringNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(private readonly int $count, private readonly int $days) {}

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /** @return array<string, mixed> */
    public function toArray(object $notifiable): array
    {
        return [
            'type' => 'memberships_expiring',
            'title' => "{$this->count} keanggotaan segera berakhir",
            'message' => "Dalam {$this->days} hari ke depan. Hubungi pelanggan untuk perpanjangan.",
            'count' => $this->count,
            'days' => $this->days,
        ];
    }
}

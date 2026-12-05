<?php

return [
    /*
    | Business settings for NR Gym. Override per environment in .env.
    */

    // A stock-tracked product at or below this quantity triggers a low-stock notification.
    'low_stock_threshold' => (int) env('GYM_LOW_STOCK_THRESHOLD', 5),

    // Memberships ending within this many days are reported as "segera berakhir".
    'membership_expiring_days' => (int) env('GYM_MEMBERSHIP_EXPIRING_DAYS', 7),

    'pagination' => [
        'default' => 25,
        'max' => 100,
    ],
];

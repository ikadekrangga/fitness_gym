<?php

use Illuminate\Support\Facades\Schedule;

/*
| Run the scheduler every minute on the server:
|   * * * * * cd /path/to/app && php artisan schedule:run >> /dev/null 2>&1
*/

Schedule::command('gym:expire-memberships')->dailyAt('00:05')->withoutOverlapping();
Schedule::command('gym:expire-voucher-claims')->hourly()->withoutOverlapping();
Schedule::command('gym:send-alerts')->dailyAt('07:00')->withoutOverlapping();

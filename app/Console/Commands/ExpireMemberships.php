<?php

namespace App\Console\Commands;

use App\Services\MembershipService;
use Illuminate\Console\Command;

class ExpireMemberships extends Command
{
    protected $signature = 'gym:expire-memberships';

    protected $description = 'Mark memberships whose period has ended as inactive';

    public function handle(MembershipService $memberships): int
    {
        $this->info("{$memberships->expireLapsed()} membership ditandai tidak aktif.");

        return self::SUCCESS;
    }
}

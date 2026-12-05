<?php

namespace App\Console\Commands;

use App\Services\VoucherService;
use Illuminate\Console\Command;

class ExpireVoucherClaims extends Command
{
    protected $signature = 'gym:expire-voucher-claims';

    protected $description = 'Expire unused voucher claims that passed their validity (releases booked stock)';

    public function handle(VoucherService $vouchers): int
    {
        $this->info("{$vouchers->expireClaims()} klaim voucher kedaluwarsa.");

        return self::SUCCESS;
    }
}

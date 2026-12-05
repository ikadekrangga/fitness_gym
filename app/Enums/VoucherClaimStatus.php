<?php

namespace App\Enums;

enum VoucherClaimStatus: string
{
    case Claimed = 'claimed';
    case Used = 'used';
    case Expired = 'expired';
}

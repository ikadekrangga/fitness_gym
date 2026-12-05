<?php

namespace App\Enums;

enum ProductType: string
{
    case Membership = 'Membership';
    case Insidentil = 'Insidentil';
    case Suplemen = 'Suplemen';
    case Drink = 'Drink';

    /**
     * Membership products grant access for a duration and never track stock.
     */
    public function isMembership(): bool
    {
        return $this === self::Membership;
    }
}

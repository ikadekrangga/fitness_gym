<?php

namespace App\Enums;

enum UserRole: string
{
    case Admin = 'admin';
    case Staff = 'staff';
    case Customer = 'customer';

    /**
     * Roles that operate the gym back office (dashboard, cashier, check-in).
     *
     * @return list<self>
     */
    public static function backOffice(): array
    {
        return [self::Admin, self::Staff];
    }
}

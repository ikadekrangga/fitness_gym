<?php

namespace App\Enums;

enum CheckInAction: string
{
    /** Customer already has an active membership: just record the visit. */
    case Visit = 'visit';

    /** Customer buys a new membership, then the visit is recorded. */
    case RegisterMembership = 'register_membership';

    /** Customer extends an existing (active or expired) membership, then the visit is recorded. */
    case RenewMembership = 'renew_membership';
}

<?php

namespace App\Models;

use App\Enums\MembershipStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'user_id',
        'name',
        'email',
        'phone',
        'address',
    ];

    /** Portal login account (role customer), if the customer registered online. */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    /** The membership that currently grants gym access, if any. */
    public function activeMembership(): HasOne
    {
        return $this->hasOne(Membership::class)
            ->ofMany(['start_date' => 'max'], function ($query) {
                $query->where('status', MembershipStatus::Active)
                    ->where('start_date', '<=', now())
                    ->where('end_date', '>', now());
            });
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function visits(): HasMany
    {
        return $this->hasMany(Visit::class);
    }

    public function voucherClaims(): HasMany
    {
        return $this->hasMany(VoucherClaim::class);
    }
}

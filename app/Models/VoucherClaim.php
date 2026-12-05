<?php

namespace App\Models;

use App\Enums\VoucherClaimStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class VoucherClaim extends Model
{
    use HasFactory;

    protected $fillable = [
        'voucher_id',
        'customer_id',
        'status',
        'claimed_at',
        'expires_at',
        'used_at',
        'payment_id',
    ];

    protected function casts(): array
    {
        return [
            'status' => VoucherClaimStatus::class,
            'claimed_at' => 'datetime',
            'expires_at' => 'datetime',
            'used_at' => 'datetime',
        ];
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(Voucher::class)->withTrashed();
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class)->withTrashed();
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    /** Claimed and not yet past its expiry; the only state that can be redeemed. */
    public function isRedeemable(): bool
    {
        return $this->status === VoucherClaimStatus::Claimed && $this->expires_at->isFuture();
    }
}

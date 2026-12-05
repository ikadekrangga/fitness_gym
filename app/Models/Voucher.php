<?php

namespace App\Models;

use App\Enums\DiscountType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Voucher extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'code',
        'name',
        'description',
        'product_id',
        'discount_type',
        'discount_value',
        'quota',
        'claim_start_at',
        'claim_end_at',
        'valid_days',
        'valid_until',
        'is_active',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'discount_type' => DiscountType::class,
            'discount_value' => 'decimal:2',
            'quota' => 'integer',
            'claimed_count' => 'integer',
            'valid_days' => 'integer',
            'claim_start_at' => 'datetime',
            'claim_end_at' => 'datetime',
            'valid_until' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function claims(): HasMany
    {
        return $this->hasMany(VoucherClaim::class);
    }

    /** Vouchers that can be claimed right now (quota is checked atomically on claim). @param  Builder<Voucher>  $query */
    public function scopeClaimable(Builder $query): void
    {
        $query->where('is_active', true)
            ->where('claim_start_at', '<=', now())
            ->where('claim_end_at', '>=', now());
    }

    public function remainingQuota(): int
    {
        return max(0, $this->quota - $this->claimed_count);
    }

    /** Discount for one unit at the given price, never more than the price itself. */
    public function discountFor(float $unitPrice): float
    {
        $discount = $this->discount_type === DiscountType::Percent
            ? $unitPrice * ((float) $this->discount_value / 100)
            : (float) $this->discount_value;

        return round(min($discount, $unitPrice), 2);
    }
}

<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Enums\VoucherClaimStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'name',
        'type',
        'price',
        'stock',
        'duration',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'price' => 'decimal:2',
            'stock' => 'integer',
            'duration' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function paymentItems(): HasMany
    {
        return $this->hasMany(PaymentItem::class);
    }

    public function vouchers(): HasMany
    {
        return $this->hasMany(Voucher::class);
    }

    /** @param  Builder<Product>  $query */
    public function scopeActive(Builder $query): void
    {
        $query->where('is_active', true);
    }

    /** Whether this product keeps a physical stock count (memberships do not). */
    public function tracksStock(): bool
    {
        return ! $this->type->isMembership() && $this->stock !== null;
    }

    /** Units currently booked by unexpired voucher claims. */
    public function reservedStock(): int
    {
        return VoucherClaim::query()
            ->where('status', VoucherClaimStatus::Claimed)
            ->where('expires_at', '>', now())
            ->whereHas('voucher', fn (Builder $q) => $q->where('product_id', $this->id))
            ->count();
    }

    /** Units that can be sold to walk-in buyers or booked by new claims. */
    public function availableStock(): ?int
    {
        return $this->tracksStock() ? $this->stock - $this->reservedStock() : null;
    }
}

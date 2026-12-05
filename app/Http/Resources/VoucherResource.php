<?php

namespace App\Http\Resources;

use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Voucher */
class VoucherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'product_id' => $this->product_id,
            'product' => ProductResource::make($this->whenLoaded('product')),
            'discount_type' => $this->discount_type->value,
            'discount_value' => (float) $this->discount_value,
            'quota' => $this->quota,
            'claimed_count' => $this->claimed_count,
            'remaining_quota' => $this->remainingQuota(),
            'claim_start_at' => $this->claim_start_at,
            'claim_end_at' => $this->claim_end_at,
            'valid_days' => $this->valid_days,
            'valid_until' => $this->valid_until,
            'is_active' => $this->is_active,
            // Portal only: availability for the signed-in customer (set by VoucherService::claimableFor()).
            'claim_state' => $this->when(
                array_key_exists('claim_state', $this->resource->getAttributes()),
                fn () => $this->resource->getAttribute('claim_state'),
            ),
        ];
    }
}

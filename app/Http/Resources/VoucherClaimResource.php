<?php

namespace App\Http\Resources;

use App\Models\VoucherClaim;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin VoucherClaim */
class VoucherClaimResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'voucher' => VoucherResource::make($this->whenLoaded('voucher')),
            'customer_id' => $this->customer_id,
            'status' => $this->status->value,
            'claimed_at' => $this->claimed_at,
            'expires_at' => $this->expires_at,
            'used_at' => $this->used_at,
            'payment_id' => $this->payment_id,
        ];
    }
}

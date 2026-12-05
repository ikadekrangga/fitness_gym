<?php

namespace App\Http\Resources;

use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'invoice_number' => $this->invoice_number,
            'customer_id' => $this->customer_id,
            'customer' => CustomerResource::make($this->whenLoaded('customer')),
            'payment_method' => $this->method->value,
            'subtotal_amount' => (float) $this->subtotal_amount,
            'discount_amount' => (float) $this->discount_amount,
            'total_amount' => (float) $this->total_amount,
            'status' => $this->status->value,
            'paid_at' => $this->paid_at,
            'created_at' => $this->created_at,
            'cashier' => $this->whenLoaded('cashier', fn () => $this->cashier ? ['id' => $this->cashier->id, 'name' => $this->cashier->name] : null),
            'cancelled_at' => $this->cancelled_at,
            'cancel_reason' => $this->cancel_reason,
            'items' => PaymentItemResource::collection($this->whenLoaded('items')),
        ];
    }
}

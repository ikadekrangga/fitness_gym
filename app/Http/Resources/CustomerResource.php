<?php

namespace App\Http\Resources;

use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Customer */
class CustomerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone,
            'address' => $this->address,
            'has_portal_account' => $this->user_id !== null,
            'active_membership' => MembershipResource::make($this->whenLoaded('activeMembership')),
            'created_at' => $this->created_at,
        ];
    }
}

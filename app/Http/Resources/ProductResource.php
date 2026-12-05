<?php

namespace App\Http\Resources;

use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'category_id' => $this->category_id,
            'category' => ProductCategoryResource::make($this->whenLoaded('category')),
            'name' => $this->name,
            'type' => $this->type->value,
            'price' => (float) $this->price,
            'stock' => $this->stock,
            'duration' => $this->duration,
            'is_active' => $this->is_active,
        ];
    }
}

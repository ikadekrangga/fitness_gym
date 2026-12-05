<?php

namespace App\Http\Requests\Product;

use App\Enums\ProductType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        // Membership packages never track stock.
        if ($this->input('type') === ProductType::Membership->value) {
            $this->merge(['stock' => null]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;

        return [
            'category_id' => ['required', Rule::exists('product_categories', 'id')->whereNull('deleted_at')],
            'name' => ['required', 'string', 'max:255', Rule::unique('products', 'name')->ignore($id)->whereNull('deleted_at')],
            'type' => ['required', Rule::enum(ProductType::class)],
            'price' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'stock' => ['nullable', 'integer', 'min:0'],
            'duration' => [
                Rule::requiredIf($this->input('type') === ProductType::Membership->value),
                'nullable', 'integer', 'min:1', 'max:3650',
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'duration.required' => 'Durasi (hari) wajib diisi untuk produk Membership.',
        ];
    }
}

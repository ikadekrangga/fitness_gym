<?php

namespace App\Http\Requests\Product;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductCategoryRequest extends FormRequest
{
    public function rules(): array
    {
        $id = $this->route('productCategory')?->id;

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('product_categories', 'name')->ignore($id)->whereNull('deleted_at')],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }
}

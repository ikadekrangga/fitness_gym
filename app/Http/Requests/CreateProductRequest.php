<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class CreateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'category_id' => 'required|exists:product_categories,id',
            'name'        => 'required|string|max:255',
            'type'        => 'required|in:Membership,Insidentil,Suplemen,Drink',
            'price'       => 'required|numeric|min:0',
            'stock'       => 'nullable|integer|min:0',
            'is_active'   => 'nullable|boolean',
        ];
    }

    public function message():array {
        return [
            'category_id.required'=>'Kategori Wajib Diisi.',
            'category_id.exists'=>'Kategori Tidak Ditemukan.',
            
            'name.required'=>'Nama Produk Wajib Diisi.',
            'name.max'=>'Nama Produk Maksimal 255 Karakter.',

            'type.required'=>'Tipe Produk Wajib Diisi.',
            'type.in'=>'Tipe Produk Tidak Valid.',

            'price.required'=>'Harga Wajib Diisi.',
            'price.numeric'=>'Harga Wajib Angka.',
            'price.min'=>'Harga Minimal 0.',

            'stock.integer'=>'Stock Wajib Angka Bulat.',
            'stock.min'=>'Stock Minimal 0.',

            'is_active.boolean'=>'Status Aktif Wajib True atau False.',
        ];
    }
}

<?php

namespace App\Http\Requests\Payment;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Cashier (Kasir) sale with one or more items.
 *
 * {
 *   "customer_id": 1,
 *   "payment_method": "qris",
 *   "items": [
 *     { "product_id": 5, "quantity": 2 },
 *     { "product_id": 7, "quantity": 1, "voucher_code": "WHEY20" }
 *   ]
 * }
 */
class StorePaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'customer_id' => ['required', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'payment_method' => ['required', Rule::enum(PaymentMethod::class)],
            'items' => ['required', 'array', 'min:1', 'max:50'],
            'items.*.product_id' => ['required', 'integer', 'distinct', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000'],
            'items.*.voucher_code' => ['nullable', 'string', 'max:32'],
        ];
    }

    public function messages(): array
    {
        return [
            'items.*.product_id.distinct' => 'Produk yang sama tidak boleh muncul dua kali; gunakan jumlah (quantity).',
        ];
    }
}

<?php

namespace App\Http\Requests\Voucher;

use App\Enums\DiscountType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class VoucherRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    public function rules(): array
    {
        $voucher = $this->route('voucher');

        return [
            'code' => ['required', 'string', 'max:32', 'alpha_num', Rule::unique('vouchers', 'code')->ignore($voucher?->id)],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'product_id' => ['nullable', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'discount_type' => ['required', Rule::enum(DiscountType::class)],
            'discount_value' => [
                'required', 'numeric', 'min:0.01',
                Rule::when($this->input('discount_type') === DiscountType::Percent->value, ['max:100']),
            ],
            // Lowering the quota below what has already been claimed would be meaningless.
            'quota' => ['required', 'integer', 'min:'.max(1, (int) $voucher?->claimed_count), 'max:100000'],
            'claim_start_at' => ['required', 'date'],
            'claim_end_at' => ['required', 'date', 'after:claim_start_at'],
            'valid_days' => ['required', 'integer', 'min:1', 'max:365'],
            'valid_until' => ['required', 'date', 'after_or_equal:claim_end_at'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

<?php

namespace App\Http\Requests\CheckIn;

use App\Enums\CheckInAction;
use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckInRequest extends FormRequest
{
    public function rules(): array
    {
        $buying = Rule::requiredIf(fn () => in_array($this->input('action'), [
            CheckInAction::RegisterMembership->value,
            CheckInAction::RenewMembership->value,
        ], true));

        return [
            'customer_id' => ['required', Rule::exists('customers', 'id')->whereNull('deleted_at')],
            'action' => ['required', Rule::enum(CheckInAction::class)],
            'product_id' => [$buying, 'nullable', 'integer', Rule::exists('products', 'id')->whereNull('deleted_at')],
            'payment_method' => [$buying, 'nullable', Rule::enum(PaymentMethod::class)],
            'voucher_code' => ['nullable', 'string', 'max:32'],
        ];
    }
}

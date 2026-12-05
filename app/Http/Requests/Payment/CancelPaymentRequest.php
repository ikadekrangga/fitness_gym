<?php

namespace App\Http\Requests\Payment;

use Illuminate\Foundation\Http\FormRequest;

class CancelPaymentRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            // Kept for the legacy POST /payments/cancel endpoint, which sends the id in the body.
            'payment_id' => [$this->route('payment') ? 'prohibited' : 'required', 'integer', 'exists:payments,id'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}

<?php

namespace App\Http\Requests\User;

use App\Concerns\PasswordValidationRules;
use App\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/** Admin creates or updates a back-office account (admin or staff). */
class UserRequest extends FormRequest
{
    use PasswordValidationRules;

    public function rules(): array
    {
        $user = $this->route('user');

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user?->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'role' => ['required', Rule::in([UserRole::Admin->value, UserRole::Staff->value])],
            // Password is optional on update: leave empty to keep the current one.
            'password' => $user ? ['nullable', 'string', Password::default(), 'confirmed'] : $this->passwordRules(),
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}

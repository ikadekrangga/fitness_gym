<?php

namespace App\Actions\Fortify;

use App\Actions\Auth\RegisterCustomer;
use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Laravel\Fortify\Contracts\CreatesNewUsers;

/**
 * Web registration (Fortify). Public sign-up always creates a member (customer)
 * account; staff accounts are created by an admin.
 */
class CreateNewUser implements CreatesNewUsers
{
    use PasswordValidationRules, ProfileValidationRules;

    public function __construct(private readonly RegisterCustomer $registerCustomer) {}

    /**
     * @param  array<string, string>  $input
     */
    public function create(array $input): User
    {
        $validated = Validator::make($input, [
            ...$this->profileRules(),
            'email' => [...$this->emailRules(), 'unique:customers,email'],
            'phone' => ['required', 'string', 'max:20', 'unique:customers,phone'],
            'password' => $this->passwordRules(),
        ])->validate();

        return $this->registerCustomer->handle($validated);
    }
}

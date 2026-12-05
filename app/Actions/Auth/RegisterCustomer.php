<?php

namespace App\Actions\Auth;

use App\Enums\UserRole;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Self-service registration from the public site / member portal.
 *
 * Always creates a CUSTOMER account. Back-office accounts (admin, staff)
 * can only be created by an admin through UserService.
 */
class RegisterCustomer
{
    /** @param  array{name: string, email: string, phone: string, password: string}  $data */
    public function handle(array $data): User
    {
        return DB::transaction(function () use ($data) {
            $user = new User([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
                'password' => $data['password'],
            ]);
            $user->role = UserRole::Customer;
            $user->is_active = true;
            $user->save();

            Customer::create([
                'user_id' => $user->id,
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'],
            ]);

            return $user;
        });
    }
}

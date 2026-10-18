<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use App\Helpers\ApiResponse;

class AuthController extends Controller
{
    /**
     * LOGIN
     */
    public function login(Request $request)
    {
        try {

            /**
             * VALIDATION
             */
            $validated = $request->validate([

                'email' => [
                    'required',
                    'email'
                ],

                'password' => [
                    'required'
                ]
            ]);

            /**
             * FIND USER
             */
            $user = User::where(
                'email',
                $validated['email']
            )->first();

            /**
             * INVALID CREDENTIALS
             */
            if (
                ! $user ||
                ! Hash::check(
                    $validated['password'],
                    $user->password
                )
            ) {

                return ApiResponse::error(
                    'Email atau Password salah!',
                    401
                );
            }

            /**
             * CREATE TOKEN
             */
            $token = $user
                ->createToken('authToken')
                ->plainTextToken;

            /**
             * SUCCESS RESPONSE
             */
            return ApiResponse::success(
                [

                    'token' => $token,

                    'user' => [

                        'id' => $user->id,

                        'name' => $user->name,

                        'email' => $user->email,

                        'role' => $user->role,

                        'is_active' => $user->is_active,
                    ]
                ],
                'Login berhasil!',
                200
            );

        } catch (\Exception $e) {

            /**
             * ERROR RESPONSE
             */
            return ApiResponse::error(
                $e->getMessage(),
                500
            );
        }
    }

    /**
     * REGISTER
     */
    public function register(Request $request)
    {
        try {

            /**
             * VALIDATION
             */
            $validated = $request->validate([

                'name' => [
                    'required',
                    'string',
                    'max:255'
                ],

                'email' => [
                    'required',
                    'email',
                    'unique:users,email'
                ],

                'password' => [
                    'required',
                    'min:6',
                    'confirmed'
                ],

                'phone' => [
                    'required',
                    'string',
                    'max:15'
                ]
            ]);

            /**
             * CREATE USER
             */
            $user = User::create([

                'name' => $validated['name'],

                'email' => $validated['email'],

                'password' => Hash::make(
                    $validated['password']
                ),

                'role' => 'staff',

                'is_active' => true,

                'phone' => $validated['phone']
            ]);

            /**
             * CREATE TOKEN
             */
            $token = $user
                ->createToken('authToken')
                ->plainTextToken;

            /**
             * SUCCESS RESPONSE
             */
            return ApiResponse::success(
                [

                    'token' => $token,

                    'user' => [

                        'id' => $user->id,

                        'name' => $user->name,

                        'email' => $user->email,

                        'role' => $user->role,

                        'is_active' => $user->is_active,

                        'phone' => $user->phone,
                    ]
                ],
                'Registrasi berhasil!',
                201
            );

        } catch (\Exception $e) {

            /**
             * ERROR RESPONSE
             */
            return ApiResponse::error(
                $e->getMessage(),
                500
            );
        }
    }

    /**
     * LOGOUT
     */
    public function logout(Request $request)
    {
        try {

            /**
             * DELETE CURRENT TOKEN
             */
            if (
                $request->user()?->currentAccessToken()
            ) {

                $request
                    ->user()
                    ->currentAccessToken()
                    ->delete();
            }

            /**
             * SUCCESS RESPONSE
             */
            return ApiResponse::success(
                null,
                'Logout berhasil!',
                200
            );

        } catch (\Exception $e) {

            /**
             * ERROR RESPONSE
             */
            return ApiResponse::error(
                $e->getMessage(),
                500
            );
        }
    }

    /**
     * CURRENT AUTH USER
     */
    public function me(Request $request)
    {
        try {

            /**
             * GET AUTH USER
             */
            $user = $request->user();

            /**
             * USER NOT FOUND
             */
            if (! $user) {

                return ApiResponse::error(
                    'User tidak ditemukan!',
                    404
                );
            }

            /**
             * SUCCESS RESPONSE
             */
            return ApiResponse::success(
                [

                    'id' => $user->id,

                    'name' => $user->name,

                    'email' => $user->email,

                    'role' => $user->role,

                    'is_active' => $user->is_active,
                    
                    'phone' => $user->phone,
                ],
                'User berhasil ditemukan!',
                200
            );

        } catch (\Exception $e) {

            /**
             * ERROR RESPONSE
             */
            return ApiResponse::error(
                $e->getMessage(),
                500
            );
        }
    }
}
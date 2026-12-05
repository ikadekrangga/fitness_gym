<?php

namespace App\Http\Controllers\Api;

use App\Actions\Auth\RegisterCustomer;
use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Requests\Auth\RegisterCustomerRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Laravel\Sanctum\PersonalAccessToken;

/**
 * Token authentication for API clients (mobile app, external tools).
 * The Inertia web app uses Fortify session login instead.
 */
class AuthController extends Controller
{
    public function login(LoginRequest $request): JsonResponse
    {
        $user = User::where('email', $request->validated('email'))->first();

        if (! $user || ! Hash::check($request->validated('password'), $user->password)) {
            return ApiResponse::error('Email atau kata sandi salah.', 401);
        }

        if (! $user->is_active) {
            return ApiResponse::error('Akun Anda dinonaktifkan. Hubungi admin.', 403);
        }

        $token = $user->createToken($request->validated('device_name') ?? 'api')->plainTextToken;

        return ApiResponse::success([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => UserResource::make($user->load('customer'))->resolve(),
        ], 'Login berhasil.');
    }

    public function register(RegisterCustomerRequest $request, RegisterCustomer $registerCustomer): JsonResponse
    {
        $user = $registerCustomer->handle($request->validated());

        return ApiResponse::created([
            'token' => $user->createToken('api')->plainTextToken,
            'token_type' => 'Bearer',
            'user' => UserResource::make($user->load('customer'))->resolve(),
        ], 'Registrasi berhasil.');
    }

    public function logout(Request $request): JsonResponse
    {
        $token = $request->user()->currentAccessToken();

        // Cookie (SPA) sessions have no personal access token to revoke.
        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        return ApiResponse::success(null, 'Logout berhasil.');
    }

    public function me(Request $request): JsonResponse
    {
        return ApiResponse::success(UserResource::make($request->user()->load('customer')));
    }
}

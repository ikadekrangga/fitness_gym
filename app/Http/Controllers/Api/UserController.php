<?php

namespace App\Http\Controllers\Api;

use App\Helpers\ApiResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\UserService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Admin manages back-office accounts (Pengaturan > Pengguna & Peran). */
class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(Request $request): JsonResponse
    {
        return ApiResponse::success(
            UserResource::collection($this->users->paginate($request->string('search')->trim()->value() ?: null, $this->perPage($request))),
            'Daftar pengguna.',
        );
    }

    public function store(UserRequest $request): JsonResponse
    {
        return ApiResponse::created(UserResource::make($this->users->create($request->validated())), 'Akun berhasil dibuat.');
    }

    public function update(UserRequest $request, User $user): JsonResponse
    {
        abort_if($user->isCustomer(), 404);

        return ApiResponse::success(UserResource::make($this->users->update($user, $request->validated(), $request->user())), 'Akun diperbarui.');
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        abort_if($user->isCustomer(), 404);

        return ApiResponse::success(UserResource::make($this->users->deactivate($user, $request->user())), 'Akun dinonaktifkan.');
    }
}

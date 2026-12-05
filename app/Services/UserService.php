<?php

namespace App\Services;

use App\Enums\UserRole;
use App\Exceptions\BusinessRuleException;
use App\Models\User;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/** Back-office accounts (admin and staff), managed by admins in Pengaturan. */
class UserService
{
    public function paginate(?string $search, int $perPage): LengthAwarePaginator
    {
        return User::query()
            ->whereIn('role', [UserRole::Admin, UserRole::Staff])
            ->when($search, fn ($q) => $q->where(fn ($inner) => $inner
                ->whereLike('name', "%{$search}%")
                ->orWhereLike('email', "%{$search}%")))
            ->orderBy('name')
            ->paginate($perPage);
    }

    public function create(array $data): User
    {
        $user = new User([
            'name' => $data['name'],
            'email' => $data['email'],
            'phone' => $data['phone'] ?? null,
            'password' => $data['password'],
        ]);
        $user->role = UserRole::from($data['role']);
        $user->is_active = $data['is_active'] ?? true;
        $user->email_verified_at = now();
        $user->save();

        return $user;
    }

    public function update(User $user, array $data, User $actor): User
    {
        $role = UserRole::from($data['role']);
        $active = $data['is_active'] ?? $user->is_active;

        $this->guardAgainstLockout($user, $actor, $role, $active);

        return DB::transaction(function () use ($user, $data, $role, $active) {
            $user->fill([
                'name' => $data['name'],
                'email' => $data['email'],
                'phone' => $data['phone'] ?? null,
            ]);
            if (! empty($data['password'])) {
                $user->password = $data['password'];
            }
            $user->role = $role;
            $user->is_active = $active;
            $user->save();

            if (! $active) {
                $user->tokens()->delete();
            }

            return $user;
        });
    }

    /** Accounts are deactivated, never deleted, so audit columns stay meaningful. */
    public function deactivate(User $user, User $actor): User
    {
        $this->guardAgainstLockout($user, $actor, $user->role, false);

        $user->is_active = false;
        $user->save();
        $user->tokens()->delete();

        return $user;
    }

    private function guardAgainstLockout(User $user, User $actor, UserRole $newRole, bool $newActive): void
    {
        $losesAdmin = $user->isAdmin() && ($newRole !== UserRole::Admin || ! $newActive);

        if ($losesAdmin && $user->is($actor)) {
            throw new BusinessRuleException('Anda tidak bisa menonaktifkan atau menurunkan peran akun Anda sendiri.');
        }

        if ($losesAdmin && User::where('role', UserRole::Admin)->where('is_active', true)->count() <= 1) {
            throw new BusinessRuleException('Minimal harus ada satu admin aktif.');
        }
    }
}

<?php

namespace App\Services\Inventory;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class UserManagementService
{
    /**
     * Create a new employee account.
     *
     * @param  array{name: string, email: string, password: string, role: string, is_active?: bool}  $data
     */
    public function createUser(array $data): User
    {
        $role = $this->ensureValidRole((string) ($data['role'] ?? ''));

        return DB::transaction(function () use ($data, $role): User {
            return User::create([
                'name' => (string) $data['name'],
                'email' => (string) $data['email'],
                'password' => (string) $data['password'],
                'role' => $role,
                'is_active' => (bool) ($data['is_active'] ?? true),
            ]);
        });
    }

    /**
     * Update an employee's name, email, and role.
     *
     * @param  array{name: string, email: string, role: string}  $data
     */
    public function updateUser(User $target, array $data, User $actor): User
    {
        $role = $this->ensureValidRole((string) ($data['role'] ?? ''));

        return DB::transaction(function () use ($target, $data, $role): User {
            $lockedTarget = User::query()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTarget->role === 'admin' && $lockedTarget->is_active && $role !== 'admin') {
                $this->ensureAnotherActiveAdminExists(
                    $lockedTarget->id,
                    'role',
                    'لا يمكن تخفيض دور آخر مدير نشط في النظام.'
                );
            }

            $lockedTarget->forceFill([
                'name' => (string) $data['name'],
                'email' => (string) $data['email'],
                'role' => $role,
            ])->save();

            return $lockedTarget->fresh();
        });
    }

    /**
     * Activate or deactivate an employee account.
     */
    public function setActive(User $target, bool $isActive, User $actor): User
    {
        if (! $isActive && $target->getKey() === $actor->getKey()) {
            throw ValidationException::withMessages([
                'user' => 'لا يمكنك تعطيل حسابك الشخصي.',
            ]);
        }

        return DB::transaction(function () use ($target, $isActive): User {
            $lockedTarget = User::query()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if (! $isActive && $lockedTarget->role === 'admin' && $lockedTarget->is_active) {
                $this->ensureAnotherActiveAdminExists(
                    $lockedTarget->id,
                    'user',
                    'لا يمكن تعطيل آخر مدير نشط في النظام.'
                );
            }

            $lockedTarget->is_active = $isActive;

            if (! $isActive) {
                $lockedTarget->setRememberToken(Str::random(60));
            }

            $lockedTarget->save();

            if (! $isActive) {
                $this->terminateUserSessions($lockedTarget->id);
            }

            return $lockedTarget->fresh();
        });
    }

    /**
     * Set a new password for an employee account.
     */
    public function resetPassword(User $target, string $newPassword, User $actor): User
    {
        return DB::transaction(function () use ($target, $newPassword, $actor): User {
            $lockedTarget = User::query()
                ->whereKey($target->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $lockedTarget->password = $newPassword;
            $lockedTarget->setRememberToken(Str::random(60));
            $lockedTarget->save();

            $exceptSessionId = $lockedTarget->getKey() === $actor->getKey()
                ? Session::getId()
                : null;

            $this->terminateUserSessions($lockedTarget->id, $exceptSessionId);

            return $lockedTarget->fresh();
        });
    }

    /**
     * Ensure the given role exists in config('inventory_permissions.roles').
     */
    private function ensureValidRole(string $role): string
    {
        $validRoles = array_keys(config('inventory_permissions.roles', []));

        if (! in_array($role, $validRoles, true)) {
            throw ValidationException::withMessages([
                'role' => 'الدور المحدد غير صالح.',
            ]);
        }

        return $role;
    }

    /**
     * Ensure at least one other active admin exists under row lock.
     */
    private function ensureAnotherActiveAdminExists(int $excludedUserId, string $errorKey, string $message): void
    {
        $hasOtherActiveAdmin = User::query()
            ->where('role', 'admin')
            ->where('is_active', true)
            ->where('id', '!=', $excludedUserId)
            ->lockForUpdate()
            ->exists();

        if (! $hasOtherActiveAdmin) {
            throw ValidationException::withMessages([
                $errorKey => $message,
            ]);
        }
    }

    /**
     * Delete existing database sessions for the given user, optionally keeping one session.
     */
    private function terminateUserSessions(int $userId, ?string $exceptSessionId = null): void
    {
        DB::table('sessions')
            ->where('user_id', $userId)
            ->when(
                filled($exceptSessionId),
                fn ($query) => $query->where('id', '!=', $exceptSessionId)
            )
            ->delete();
    }
}

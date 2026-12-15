<?php

namespace App\Livewire\Inventory\Users;

use App\Concerns\PasswordValidationRules;
use App\Concerns\ProfileValidationRules;
use App\Models\User;
use App\Services\Inventory\UserManagementService;
use Flux\Flux;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('إدارة المستخدمين')]
#[Layout('layouts::app')]
class UsersIndex extends Component
{
    use PasswordValidationRules;
    use ProfileValidationRules;
    use WithPagination;

    public string $search = '';

    public bool $showCreateModal = false;

    public bool $showEditModal = false;

    public bool $showPasswordModal = false;

    public ?int $editingUserId = null;

    public ?int $passwordUserId = null;

    public string $name = '';

    public string $email = '';

    public string $role = '';

    public string $password = '';

    public string $password_confirmation = '';

    public function mount(): void
    {
        $this->authorizeUsersManage();
        $this->role = $this->defaultRole();
    }

    public function updatingSearch(): void
    {
        $this->authorizeUsersManage();
        $this->resetPage();
    }

    public function openCreateModal(): void
    {
        $this->authorizeUsersManage();
        $this->resetForm();
        $this->showCreateModal = true;
    }

    public function createUser(UserManagementService $service): void
    {
        $this->authorizeUsersManage();

        $validated = $this->validate([
            'name' => $this->nameRules(),
            'email' => $this->emailRules(),
            'role' => ['required', 'string', Rule::in($this->availableRoles())],
            'password' => $this->passwordRules(),
        ]);

        $service->createUser($validated);

        $this->showCreateModal = false;
        $this->resetForm();

        Flux::toast(variant: 'success', text: 'تم إنشاء حساب الموظف بنجاح.');
    }

    public function openEditModal(int $userId): void
    {
        $this->authorizeUsersManage();

        $user = User::query()->findOrFail($userId);

        $this->resetValidation();
        $this->editingUserId = $user->id;
        $this->name = $user->name;
        $this->email = $user->email;
        $this->role = $user->role ?? $this->defaultRole();
        $this->showEditModal = true;
    }

    public function updateUser(UserManagementService $service): void
    {
        $this->authorizeUsersManage();

        $target = User::query()->findOrFail($this->editingUserId);

        $validated = $this->validate([
            'name' => $this->nameRules(),
            'email' => $this->emailRules($target->id),
            'role' => ['required', 'string', Rule::in($this->availableRoles())],
        ]);

        $service->updateUser($target, $validated, $this->actor());

        $this->showEditModal = false;
        $this->resetForm();

        Flux::toast(variant: 'success', text: 'تم تحديث بيانات الموظف بنجاح.');
    }

    public function openPasswordModal(int $userId): void
    {
        $this->authorizeUsersManage();

        $user = User::query()->findOrFail($userId);

        $this->resetValidation();
        $this->passwordUserId = $user->id;
        $this->password = '';
        $this->password_confirmation = '';
        $this->showPasswordModal = true;
    }

    public function updatePassword(UserManagementService $service): void
    {
        $this->authorizeUsersManage();

        $target = User::query()->findOrFail($this->passwordUserId);

        $validated = $this->validate([
            'password' => $this->passwordRules(),
        ]);

        $service->resetPassword($target, $validated['password'], $this->actor());

        $this->showPasswordModal = false;
        $this->passwordUserId = null;
        $this->password = '';
        $this->password_confirmation = '';

        Flux::toast(variant: 'success', text: 'تم تحديث كلمة المرور بنجاح.');
    }

    public function toggleActive(int $userId, UserManagementService $service): void
    {
        $this->authorizeUsersManage();

        $target = User::query()->findOrFail($userId);

        try {
            $updated = $service->setActive($target, ! $target->is_active, $this->actor());

            Flux::toast(
                variant: 'success',
                text: $updated->is_active ? 'تم تفعيل الحساب بنجاح.' : 'تم تعطيل الحساب بنجاح.'
            );
        } catch (ValidationException $exception) {
            $message = collect($exception->errors())->flatten()->first() ?? 'تعذر تنفيذ العملية.';
            Flux::toast(variant: 'danger', text: $message);

            throw $exception;
        }
    }

    public function roleLabel(string $role): string
    {
        return match ($role) {
            'admin' => 'مدير النظام',
            'manager' => 'مدير',
            'warehouse' => 'أمين مخزن',
            'sales' => 'مبيعات',
            'viewer' => 'مشاهد',
            default => $role,
        };
    }

    public function render(): View
    {
        $this->authorizeUsersManage();

        $users = User::query()
            ->when(
                filled($this->search),
                function ($query): void {
                    $term = '%'.trim($this->search).'%';
                    $query->where(function ($subQuery) use ($term): void {
                        $subQuery->where('name', 'like', $term)
                            ->orWhere('email', 'like', $term)
                            ->orWhere('role', 'like', $term);
                    });
                }
            )
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.inventory.users.users-index', [
            'users' => $users,
            'roles' => $this->availableRoles(),
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function availableRoles(): array
    {
        return array_map(
            static fn (int|string $role): string => (string) $role,
            array_keys(config('inventory_permissions.roles', [])),
        );
    }

    private function defaultRole(): string
    {
        $roles = $this->availableRoles();

        return in_array('viewer', $roles, true) ? 'viewer' : ($roles[0] ?? 'viewer');
    }

    private function authorizeUsersManage(): void
    {
        abort_unless(
            Auth::user()?->hasInventoryPermission('users.manage'),
            403,
            'You do not have permission to manage users.'
        );
    }

    private function actor(): User
    {
        /** @var User $user */
        $user = Auth::user();

        return $user;
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->editingUserId = null;
        $this->passwordUserId = null;
        $this->name = '';
        $this->email = '';
        $this->role = $this->defaultRole();
        $this->password = '';
        $this->password_confirmation = '';
    }
}

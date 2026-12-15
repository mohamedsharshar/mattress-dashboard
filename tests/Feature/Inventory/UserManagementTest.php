<?php

namespace Tests\Feature\Inventory;

use App\Livewire\Inventory\Users\UsersIndex;
use App\Models\AuditLog;
use App\Models\User;
use App\Observers\AuditObserver;
use App\Services\Inventory\UserManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_access_users_management_and_sees_sidebar_link(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $this->actingAs($admin)
            ->get(route('manage.users'))
            ->assertOk()
            ->assertSee('المستخدمون والأدوار')
            ->assertSee(route('manage.users'));
    }

    public function test_non_admin_cannot_access_users_management_or_see_sidebar_link(): void
    {
        $manager = User::factory()->create([
            'role' => 'manager',
            'is_active' => true,
        ]);

        $this->actingAs($manager)
            ->get(route('manage.users'))
            ->assertForbidden();

        $this->actingAs($manager)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee(route('manage.users'));

        Livewire::actingAs($manager)
            ->test(UsersIndex::class)
            ->assertForbidden();
    }

    public function test_admin_can_create_user_and_assign_role_via_livewire(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('openCreateModal')
            ->set('name', 'موظف مبيعات')
            ->set('email', 'sales@example.com')
            ->set('role', 'sales')
            ->set('password', 'StrongPass#123')
            ->set('password_confirmation', 'StrongPass#123')
            ->call('createUser')
            ->assertHasNoErrors();

        $created = User::query()->where('email', 'sales@example.com')->first();
        $this->assertNotNull($created);
        $this->assertSame('sales', $created->role);
        $this->assertTrue($created->is_active);
        $this->assertTrue(Hash::check('StrongPass#123', $created->password));

        $audit = AuditLog::query()
            ->where('auditable_type', User::class)
            ->where('auditable_id', $created->id)
            ->where('event', 'created')
            ->first();

        $this->assertNotNull($audit);
        $this->assertSame('sales', $audit->new_values['role'] ?? null);
        $this->assertArrayNotHasKey('password', $audit->new_values ?? []);
        $this->assertArrayNotHasKey('remember_token', $audit->new_values ?? []);
    }

    public function test_duplicate_email_and_invalid_role_and_weak_password_are_rejected(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $existing = User::factory()->create([
            'email' => 'existing@example.com',
            'role' => 'viewer',
        ]);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->set('name', 'Duplicate')
            ->set('email', $existing->email)
            ->set('role', 'not_a_role')
            ->set('password', '123')
            ->set('password_confirmation', 'mismatch')
            ->call('createUser')
            ->assertHasErrors(['email', 'role', 'password']);
    }

    public function test_admin_can_edit_user_name_email_and_role_via_livewire(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $employee = User::factory()->create([
            'name' => 'Old Name',
            'email' => 'old@example.com',
            'role' => 'viewer',
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('openEditModal', $employee->id)
            ->set('name', 'New Name')
            ->set('email', 'new@example.com')
            ->set('role', 'warehouse')
            ->call('updateUser')
            ->assertHasNoErrors();

        $employee->refresh();
        $this->assertSame('New Name', $employee->name);
        $this->assertSame('new@example.com', $employee->email);
        $this->assertSame('warehouse', $employee->role);
    }

    public function test_admin_cannot_deactivate_or_demote_last_active_admin_or_self_deactivate(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        // Cannot self-deactivate via Livewire
        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('toggleActive', $admin->id)
            ->assertHasErrors(['user']);

        $this->assertTrue($admin->fresh()->is_active);

        // Cannot demote last active admin via Livewire
        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('openEditModal', $admin->id)
            ->set('role', 'manager')
            ->call('updateUser')
            ->assertHasErrors(['role']);

        $this->assertSame('admin', $admin->fresh()->role);

        // Even with another active admin, self-deactivation is still forbidden
        $secondAdmin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('toggleActive', $admin->id)
            ->assertHasErrors(['user']);

        // But admin CAN deactivate and demote the second admin when another active admin exists
        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('toggleActive', $secondAdmin->id)
            ->assertHasNoErrors();

        $this->assertFalse($secondAdmin->fresh()->is_active);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('toggleActive', $secondAdmin->id)
            ->assertHasNoErrors();

        $this->assertTrue($secondAdmin->fresh()->is_active);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('openEditModal', $secondAdmin->id)
            ->set('role', 'manager')
            ->call('updateUser')
            ->assertHasNoErrors();

        $this->assertSame('manager', $secondAdmin->fresh()->role);
    }

    public function test_deactivating_user_ends_sessions_and_rotates_remember_token_without_leaking_to_audit_logs(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $employee = User::factory()->create([
            'role' => 'sales',
            'is_active' => true,
            'remember_token' => 'old-remember-token',
        ]);

        DB::table('sessions')->insert([
            'id' => 'emp-session-1',
            'user_id' => $employee->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('toggleActive', $employee->id)
            ->assertHasNoErrors();

        $employee->refresh();
        $this->assertFalse($employee->is_active);
        $this->assertNotSame('old-remember-token', $employee->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $employee->id]);

        $audit = AuditLog::query()
            ->where('auditable_type', User::class)
            ->where('auditable_id', $employee->id)
            ->where('event', 'updated')
            ->latest('id')
            ->first();

        $this->assertNotNull($audit);
        $this->assertArrayNotHasKey('remember_token', $audit->old_values ?? []);
        $this->assertArrayNotHasKey('remember_token', $audit->new_values ?? []);
    }

    public function test_resetting_another_users_password_ends_sessions_rotates_token_and_does_not_leak_to_audit_logs(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
        ]);

        $employee = User::factory()->create([
            'role' => 'sales',
            'is_active' => true,
            'remember_token' => 'old-token-2',
        ]);

        DB::table('sessions')->insert([
            'id' => 'emp-session-2',
            'user_id' => $employee->id,
            'ip_address' => '127.0.0.1',
            'user_agent' => 'PHPUnit',
            'payload' => base64_encode('test'),
            'last_activity' => time(),
        ]);

        $beforeAuditCount = AuditLog::query()
            ->where('auditable_type', User::class)
            ->where('auditable_id', $employee->id)
            ->where('event', 'updated')
            ->count();

        Livewire::actingAs($admin)
            ->test(UsersIndex::class)
            ->call('openPasswordModal', $employee->id)
            ->set('password', 'NewStrongPass#456')
            ->set('password_confirmation', 'NewStrongPass#456')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $employee->refresh();
        $this->assertTrue(Hash::check('NewStrongPass#456', $employee->password));
        $this->assertNotSame('old-token-2', $employee->remember_token);
        $this->assertDatabaseMissing('sessions', ['user_id' => $employee->id]);

        $afterAuditCount = AuditLog::query()
            ->where('auditable_type', User::class)
            ->where('auditable_id', $employee->id)
            ->where('event', 'updated')
            ->count();

        $this->assertSame($beforeAuditCount, $afterAuditCount);
    }

    public function test_admin_changing_own_password_keeps_current_session_and_rotates_token(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'is_active' => true,
            'remember_token' => 'admin-old-token',
        ]);

        $this->actingAs($admin);
        Session::start();
        $currentSessionId = Session::getId();

        DB::table('sessions')->insert([
            [
                'id' => $currentSessionId,
                'user_id' => $admin->id,
                'ip_address' => '127.0.0.1',
                'user_agent' => 'PHPUnit',
                'payload' => base64_encode('current'),
                'last_activity' => time(),
            ],
            [
                'id' => 'admin-other-session',
                'user_id' => $admin->id,
                'ip_address' => '127.0.0.2',
                'user_agent' => 'PHPUnit',
                'payload' => base64_encode('other'),
                'last_activity' => time(),
            ],
        ]);

        Livewire::test(UsersIndex::class)
            ->call('openPasswordModal', $admin->id)
            ->set('password', 'AdminNewPass#789')
            ->set('password_confirmation', 'AdminNewPass#789')
            ->call('updatePassword')
            ->assertHasNoErrors();

        $admin->refresh();
        $this->assertTrue(Hash::check('AdminNewPass#789', $admin->password));
        $this->assertNotSame('admin-old-token', $admin->remember_token);
        $this->assertDatabaseHas('sessions', ['id' => $currentSessionId, 'user_id' => $admin->id]);
        $this->assertDatabaseMissing('sessions', ['id' => 'admin-other-session']);
        $this->assertTrue(auth()->check());
    }

    public function test_audit_observer_never_logs_sensitive_user_fields_on_create_update_or_delete(): void
    {
        $user = User::factory()->create([
            'name' => 'Audit Target',
            'email' => 'audit@example.com',
            'role' => 'viewer',
            'remember_token' => 'secret-token',
        ]);

        $user->update([
            'name' => 'Audit Target Updated',
            'password' => 'AnotherPass#123',
            'remember_token' => 'secret-token-2',
        ]);

        $user->delete();

        $logs = AuditLog::query()
            ->where('auditable_type', User::class)
            ->where('auditable_id', $user->id)
            ->get();

        $this->assertCount(3, $logs);

        $forbiddenKeys = [
            'password',
            'remember_token',
            'two_factor_secret',
            'two_factor_recovery_codes',
            'two_factor_confirmed_at',
        ];

        foreach ($logs as $log) {
            foreach ($forbiddenKeys as $key) {
                $this->assertArrayNotHasKey($key, $log->old_values ?? []);
                $this->assertArrayNotHasKey($key, $log->new_values ?? []);
            }
        }

        // Also verify AuditObserver strips two_factor_* attributes if present on a model.
        $synthetic = new User;
        $synthetic->setRawAttributes([
            'id' => 9999,
            'name' => 'TwoFactor User',
            'email' => '2fa@example.com',
            'password' => 'hashed',
            'remember_token' => 'token',
            'two_factor_secret' => '2fa-secret',
            'two_factor_recovery_codes' => '2fa-codes',
            'two_factor_confirmed_at' => '2026-01-01 00:00:00',
        ], true);

        $observer = new AuditObserver;
        $observer->created($synthetic);

        $synthetic->name = 'TwoFactor User Updated';
        $synthetic->two_factor_secret = '2fa-secret-new';
        $synthetic->syncChanges();
        $observer->updated($synthetic);
        $observer->deleted($synthetic);

        $syntheticLogs = AuditLog::query()
            ->where('auditable_type', User::class)
            ->where('auditable_id', 9999)
            ->get();

        $this->assertCount(3, $syntheticLogs);

        foreach ($syntheticLogs as $log) {
            foreach ($forbiddenKeys as $key) {
                $this->assertArrayNotHasKey($key, $log->old_values ?? []);
                $this->assertArrayNotHasKey($key, $log->new_values ?? []);
            }
        }
    }

    public function test_service_blocks_last_active_admin_deactivation_and_demotion_directly(): void
    {
        $service = app(UserManagementService::class);
        $onlyAdmin = User::factory()->create(['role' => 'admin', 'is_active' => true]);
        $otherActor = User::factory()->create(['role' => 'manager', 'is_active' => true]);

        try {
            $service->setActive($onlyAdmin, false, $otherActor);
            $this->fail('Expected ValidationException when deactivating last active admin.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('user', $exception->errors());
        }

        try {
            $service->updateUser($onlyAdmin, [
                'name' => $onlyAdmin->name,
                'email' => $onlyAdmin->email,
                'role' => 'sales',
            ], $otherActor);
            $this->fail('Expected ValidationException when demoting last active admin.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('role', $exception->errors());
        }
    }
}

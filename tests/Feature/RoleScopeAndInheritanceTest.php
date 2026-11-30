<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\AuditLog;
use App\Models\LoginHistory;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Tests\TestCase;

class RoleScopeAndInheritanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_child_role_inherits_permissions_and_can_exclude_an_inherited_permission(): void
    {
        $agency = Agency::create(['name' => 'آزمایشی', 'code' => 'TEST-A', 'status' => 'active']);
        $permission = Permission::create(['name' => 'مشاهده سفارش', 'slug' => 'orders.view', 'module' => 'orders', 'description' => 'مشاهده سفارش‌های محدوده مجاز']);
        $parent = Role::create(['agency_id' => $agency->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agency->id, 'name' => 'مدیر فروش', 'slug' => 'sales.manager', 'is_system' => false]);
        $child = Role::create(['agency_id' => $agency->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agency->id, 'parent_id' => $parent->id, 'name' => 'سرپرست فروش', 'slug' => 'sales.supervisor', 'is_system' => false]);
        $parent->permissions()->attach($permission->id);
        $user = User::create(['agency_id' => $agency->id, 'name' => 'Test', 'last_name' => 'User', 'employee_code' => 'TEST-00001', 'email' => 'inherit@example.com', 'password' => 'Password123!', 'user_type' => 'employee', 'status' => 'active']);
        $user->roles()->attach($child->id);

        $this->assertTrue($user->hasPermission('orders.view'));
        $child->deniedPermissions()->attach($permission->id);
        $this->assertFalse($user->fresh()->hasPermission('orders.view'));
    }

    public function test_user_cannot_be_assigned_a_role_from_another_agency(): void
    {
        $agencyOne = Agency::create(['name' => 'نمایندگی یک', 'code' => 'AG-ONE', 'status' => 'active']);
        $agencyTwo = Agency::create(['name' => 'نمایندگی دو', 'code' => 'AG-TWO', 'status' => 'active']);
        $create = Permission::create(['name' => 'ایجاد کاربر', 'slug' => 'users.create', 'module' => 'users', 'description' => 'ایجاد کاربر در محدوده مجاز']);
        $manageRoles = Permission::create(['name' => 'مدیریت نقش کاربران', 'slug' => 'users.manage_roles', 'module' => 'users', 'description' => 'تخصیص نقش در محدوده مجاز']);
        $foreignRole = Role::create(['agency_id' => $agencyTwo->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agencyTwo->id, 'name' => 'نقش خارجی', 'slug' => 'foreign.role', 'is_system' => false]);
        $actorRole = Role::create(['agency_id' => $agencyOne->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agencyOne->id, 'name' => 'مدیر نمایندگی', 'slug' => 'agency.manager.test', 'is_system' => false]);
        $actorRole->permissions()->attach([$create->id, $manageRoles->id]);
        $actor = User::create(['agency_id' => $agencyOne->id, 'name' => 'Agency', 'last_name' => 'Manager', 'employee_code' => 'AG-00001', 'email' => 'manager-one@example.com', 'password' => 'Password123!', 'user_type' => 'employee', 'status' => 'active']);
        $actor->roles()->attach($actorRole->id);

        $response = $this->actingAs($actor)->post(route('users.store'), [
            'name' => 'New', 'last_name' => 'Person', 'email' => 'new-person@example.com',
            'employee_code_prefix' => 'HY', 'employee_code_token' => Crypt::encryptString('12345'),
            'phone' => '', 'status' => 'active', 'agency_id' => $agencyTwo->id,
            'role_ids' => [$foreignRole->id], 'password' => 'Password123!', 'password_confirmation' => 'Password123!',
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseMissing('users', ['email' => 'new-person@example.com']);
    }


    public function test_role_cannot_inherit_from_a_parent_in_another_agency(): void
    {
        $agencyOne = Agency::create(['name' => 'نمایندگی یک', 'code' => 'AG-P1', 'status' => 'active']);
        $agencyTwo = Agency::create(['name' => 'نمایندگی دو', 'code' => 'AG-P2', 'status' => 'active']);
        $createRole = Permission::create(['name' => 'ایجاد نقش', 'slug' => 'roles.create', 'module' => 'roles', 'description' => 'ایجاد نقش در محدوده مجاز']);
        $parent = Role::create(['agency_id' => $agencyTwo->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agencyTwo->id, 'name' => 'والد نمایندگی دوم', 'slug' => 'parent.other', 'is_system' => false]);
        $actorRole = Role::create(['agency_id' => $agencyOne->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agencyOne->id, 'name' => 'مدیر نقش', 'slug' => 'role.creator', 'is_system' => false]);
        $actorRole->permissions()->attach($createRole->id);
        $actor = User::create(['agency_id' => $agencyOne->id, 'name' => 'Agency', 'last_name' => 'RoleAdmin', 'employee_code' => 'AG-00003', 'email' => 'role-admin@example.com', 'password' => 'Password123!', 'user_type' => 'employee', 'status' => 'active']);
        $actor->roles()->attach($actorRole->id);

        $response = $this->actingAs($actor)->post(route('roles.store'), [
            'name' => 'نقش نامعتبر', 'slug' => 'invalid.child', 'description' => '',
            'parent_id' => $parent->id, 'permission_ids' => [], 'denied_permission_ids' => [],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseMissing('roles', ['slug' => 'invalid.child', 'agency_id' => $agencyOne->id]);
    }



    public function test_actor_cannot_create_a_child_that_inherits_permissions_they_do_not_hold(): void
    {
        $agency = Agency::create(['name' => 'نمایندگی', 'code' => 'AG-PRIV', 'status' => 'active']);
        $createRole = Permission::create(['name' => 'ایجاد نقش', 'slug' => 'roles.create', 'module' => 'roles', 'description' => 'ایجاد نقش در محدوده مجاز']);
        $higherPermission = Permission::create(['name' => 'مشاهده همه کاربران', 'slug' => 'users.view_all', 'module' => 'users', 'description' => 'مشاهده کاربران خارج از محدوده معمول']);
        $parent = Role::create(['agency_id' => $agency->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agency->id, 'name' => 'والد گسترده', 'slug' => 'parent.wide', 'is_system' => false]);
        $parent->permissions()->attach($higherPermission->id);
        $actorRole = Role::create(['agency_id' => $agency->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agency->id, 'name' => 'ایجادکننده نقش', 'slug' => 'role.creator.limited', 'is_system' => false]);
        $actorRole->permissions()->attach($createRole->id);
        $actor = User::create(['agency_id' => $agency->id, 'name' => 'Limited', 'last_name' => 'Creator', 'employee_code' => 'AG-00006', 'email' => 'limited-role-creator@example.com', 'password' => 'Password123!', 'user_type' => 'employee', 'status' => 'active']);
        $actor->roles()->attach($actorRole->id);

        $response = $this->actingAs($actor)->post(route('roles.store'), [
            'name' => 'زیرنقش غیرمجاز', 'slug' => 'child.escalation', 'parent_id' => $parent->id,
            'permission_ids' => [], 'denied_permission_ids' => [],
        ]);

        $response->assertStatus(422);
        $this->assertDatabaseMissing('roles', ['slug' => 'child.escalation', 'agency_id' => $agency->id]);
    }

    public function test_agency_audit_and_login_history_are_scoped_to_the_same_agency(): void
    {
        $agencyOne = Agency::create(['name' => 'نمایندگی یک', 'code' => 'AG-LOG1', 'status' => 'active']);
        $agencyTwo = Agency::create(['name' => 'نمایندگی دو', 'code' => 'AG-LOG2', 'status' => 'active']);
        $auditPermission = Permission::create(['name' => 'مشاهده ممیزی', 'slug' => 'audit.view', 'module' => 'audit', 'description' => 'مشاهده رخدادهای همان محدوده']);
        $loginPermission = Permission::create(['name' => 'مشاهده ورود', 'slug' => 'login_history.view', 'module' => 'login_history', 'description' => 'مشاهده ورودهای همان محدوده']);
        $role = Role::create(['agency_id' => $agencyOne->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agencyOne->id, 'name' => 'ممیز', 'slug' => 'auditor.local', 'is_system' => false]);
        $role->permissions()->attach([$auditPermission->id, $loginPermission->id]);
        $actor = User::create(['agency_id' => $agencyOne->id, 'name' => 'Audit', 'last_name' => 'Viewer', 'employee_code' => 'AG-00004', 'email' => 'audit-viewer@example.com', 'password' => 'Password123!', 'user_type' => 'employee', 'status' => 'active']);
        $otherUser = User::create(['agency_id' => $agencyTwo->id, 'name' => 'Other', 'last_name' => 'Agency', 'employee_code' => 'AG-00005', 'email' => 'other-agency@example.com', 'password' => 'Password123!', 'user_type' => 'employee', 'status' => 'active']);
        $actor->roles()->attach($role->id);
        $ownAudit = AuditLog::create(['actor_id' => $actor->id, 'agency_id' => $agencyOne->id, 'action' => 'test.own', 'subject_type' => 'user', 'subject_id' => $actor->id, 'description' => 'رویداد نمایندگی خود', 'created_at' => now()]);
        AuditLog::create(['actor_id' => $otherUser->id, 'agency_id' => $agencyTwo->id, 'action' => 'test.other', 'subject_type' => 'user', 'subject_id' => $otherUser->id, 'description' => 'رویداد نمایندگی دیگر', 'created_at' => now()]);
        $ownLogin = LoginHistory::create(['user_id' => $actor->id, 'email' => $actor->email, 'status' => 'success', 'ip_address' => '127.0.0.1', 'attempted_at' => now()]);
        LoginHistory::create(['user_id' => $otherUser->id, 'email' => $otherUser->email, 'status' => 'success', 'ip_address' => '127.0.0.2', 'attempted_at' => now()]);

        $this->actingAs($actor)->get(route('audit-logs.index'))->assertInertia(fn ($page) => $page->component('AuditLogs/Index', false)->has('logs.data', 1)->where('logs.data.0.id', $ownAudit->id));
        $this->actingAs($actor)->get(route('login-history.index'))->assertInertia(fn ($page) => $page->component('LoginHistory/Index', false)->has('history.data', 1)->where('history.data.0.id', $ownLogin->id));
    }

    public function test_agency_role_page_does_not_expose_other_agency_roles(): void
    {
        $agencyOne = Agency::create(['name' => 'نمایندگی یک', 'code' => 'AG-1', 'status' => 'active']);
        $agencyTwo = Agency::create(['name' => 'نمایندگی دو', 'code' => 'AG-2', 'status' => 'active']);
        $view = Permission::create(['name' => 'مشاهده نقش', 'slug' => 'roles.view', 'module' => 'roles', 'description' => 'مشاهده نقش‌های محدوده خود']);
        $actorRole = Role::create(['agency_id' => $agencyOne->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agencyOne->id, 'name' => 'مدیر', 'slug' => 'manager', 'is_system' => false]);
        $otherRole = Role::create(['agency_id' => $agencyTwo->id, 'scope' => 'agency', 'scope_key' => 'agency:'.$agencyTwo->id, 'name' => 'نقش محرمانه', 'slug' => 'secret.role', 'is_system' => false]);
        $actorRole->permissions()->attach($view->id);
        $actor = User::create(['agency_id' => $agencyOne->id, 'name' => 'Agency', 'last_name' => 'Viewer', 'employee_code' => 'AG-00002', 'email' => 'viewer@example.com', 'password' => 'Password123!', 'user_type' => 'employee', 'status' => 'active']);
        $actor->roles()->attach($actorRole->id);

        $response = $this->actingAs($actor)->get(route('roles.index'));
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page->component('Roles/Index', false)
            ->has('roles', 1)
            ->where('roles.0.id', $actorRole->id));
    }
}

<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UserStoreRequest;
use App\Http\Requests\Users\UserUpdateRequest;
use App\Models\Role;
use App\Models\Permission;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class UserCrudController extends Controller
{
    public function create(): InertiaResponse
    {
        $actor = request()->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.create'), Response::HTTP_FORBIDDEN);
        abort_unless($actor->user_type === 'admin' || $actor->agency_id !== null || $this->canManageRoles($actor), Response::HTTP_FORBIDDEN, 'برای ایجاد کاربر در این محدوده، امکان تخصیص نقش لازم است.');
        $canManageRoles = $this->canManageRoles($actor);
        $employeeCodeNumber = $this->newEmployeeCodeNumber();

        return Inertia::render('Users/Form', [
            'mode' => 'create', 'user' => null,
            'employeeCodeNumber' => $employeeCodeNumber,
            'employeeCodeToken' => Crypt::encryptString($employeeCodeNumber),
            'roles' => $canManageRoles ? $this->roleOptions($actor) : [],
            'canManageRoles' => $canManageRoles,
            'canManageDirectPermissions' => $this->canManageDirectPermissions($actor),
            'permissions' => $this->canManageDirectPermissions($actor) ? $this->permissionOptions($actor) : [],
            'canEditUser' => true,
            'canActivate' => $this->canActivate($actor),
            'canResetPassword' => $this->canResetPassword($actor),
        ]);
    }

    public function store(UserStoreRequest $request)
    {
        $actor = $request->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.create'), Response::HTTP_FORBIDDEN);
        abort_unless($actor->user_type === 'admin' || $actor->agency_id !== null || $this->canManageRoles($actor), Response::HTTP_FORBIDDEN, 'برای ایجاد کاربر در این محدوده، امکان تخصیص نقش لازم است.');
        $data = $request->validated();
        $employeeCodePrefix = strtoupper($data['employee_code_prefix']);
        try { $employeeCodeNumber = Crypt::decryptString($data['employee_code_token']); } catch (DecryptException) { throw ValidationException::withMessages(['employee_code_prefix' => 'کد پرسنلی معتبر نیست؛ صفحه را تازه‌سازی کنید.']); }
        abort_unless(preg_match('/^\\d{5}$/', $employeeCodeNumber), Response::HTTP_UNPROCESSABLE_ENTITY, 'بخش عددی کد پرسنلی معتبر نیست.');
        $employeeCode = $employeeCodePrefix.'-'.$employeeCodeNumber;
        if (User::withTrashed()->where('employee_code', $employeeCode)->exists()) throw ValidationException::withMessages(['employee_code_prefix' => 'این کد پرسنلی قبلاً ثبت شده است.']);
        $roleIds = $this->canManageRoles($actor) ? ($data['role_ids'] ?? []) : [];
        $permissionIds = $this->canManageDirectPermissions($actor) ? ($data['permission_ids'] ?? []) : [];
        unset($data['role_ids'], $data['permission_ids'], $data['employee_code_prefix'], $data['employee_code_token']);
        $data['employee_code'] = $employeeCode;
        $this->validateRoleScope($actor, $roleIds);
        $this->validateDirectPermissionScope($actor, $permissionIds);

        $data['agency_id'] = $actor->user_type === 'admin' ? null : $actor->agency_id;
        $data['manager_id'] = null; // reporting/authority comes from role assignments, not a manually selected person
        $data['user_type'] = 'employee'; // retained for compatibility; actual authorization is role-based
        $data['employee_code'] = $employeeCode;
        $data['password'] = Hash::make($data['password']);
        $data['status'] = $this->canActivate($actor) ? $data['status'] : 'active';

        $createdUser = DB::transaction(function () use ($data, $roleIds, $permissionIds, $actor) {
            $user = User::create($data);
            if ($this->canManageRoles($actor)) $user->roles()->sync($roleIds);
            if ($this->canManageDirectPermissions($actor)) $user->permissions()->sync($permissionIds);
            return $user;
        });
        AuditLogger::record($actor, 'user.created', 'user', $createdUser->id, 'کاربر جدید ایجاد شد.', null, ['name' => $createdUser->name, 'last_name' => $createdUser->last_name, 'email' => $createdUser->email, 'employee_code' => $createdUser->employee_code, 'role_ids' => $roleIds, 'permission_ids' => $permissionIds]);

        return redirect()->route('users.index')->with('success', 'کاربر جدید با موفقیت ایجاد شد.');
    }

    public function edit(User $user): InertiaResponse
    {
        $actor = request()->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.edit') || $this->canManageRoles($actor) || $this->canManageDirectPermissions($actor), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);
        $canManageRoles = $this->canManageRoles($actor);
        $employeeCodeParts = explode('-', (string) $user->employee_code, 2);
        $hasCodeSuffix = count($employeeCodeParts) === 2 && $employeeCodeParts[1] !== '';
        $employeeCodeNumber = $hasCodeSuffix ? $employeeCodeParts[1] : $this->newEmployeeCodeNumber();

        return Inertia::render('Users/Form', [
            'mode' => 'edit',
            'employeeCodeNumber' => $employeeCodeNumber,
            'employeeCodeToken' => $hasCodeSuffix ? null : Crypt::encryptString($employeeCodeNumber),
            'user' => $user->only('id', 'name', 'last_name', 'email', 'employee_code', 'phone', 'status'),
            'roles' => $canManageRoles ? $this->roleOptions($actor) : [],
            'selectedRoleIds' => $canManageRoles ? $user->roles()->pluck('roles.id')->all() : [],
            'canManageRoles' => $canManageRoles,
            'canManageDirectPermissions' => $this->canManageDirectPermissions($actor),
            'permissions' => $this->canManageDirectPermissions($actor) ? $this->permissionOptions($actor) : [],
            'selectedPermissionIds' => $this->canManageDirectPermissions($actor) ? $user->permissions()->pluck('permissions.id')->all() : [],
            'canEditUser' => $actor->user_type === 'admin' || $actor->hasPermission('users.edit'),
            'canActivate' => $this->canActivate($actor),
            'canResetPassword' => $this->canResetPassword($actor),
        ]);
    }

    public function update(UserUpdateRequest $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.edit') || $this->canManageRoles($actor) || $this->canManageDirectPermissions($actor), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);

        $oldValues = $user->only('name', 'last_name', 'email', 'employee_code', 'phone', 'status');
        $oldValues['role_ids'] = $user->roles()->pluck('roles.id')->all();
        $oldValues['permission_ids'] = $user->permissions()->pluck('permissions.id')->all();
        $data = $request->validated();
        $roleIds = $this->canManageRoles($actor) ? ($data['role_ids'] ?? []) : null;
        $permissionIds = $this->canManageDirectPermissions($actor) ? ($data['permission_ids'] ?? []) : null;
        unset($data['role_ids'], $data['permission_ids'], $data['employee_code'], $data['user_type'], $data['manager_id'], $data['employee_code_prefix'], $data['employee_code_token']);
        if ($actor->user_type === 'admin' || $actor->hasPermission('users.edit')) {
            $prefix = strtoupper((string) $request->validated('employee_code_prefix', explode('-', (string) $user->employee_code, 2)[0]));
            $suffix = explode('-', (string) $user->employee_code, 2)[1] ?? '';
            if ($suffix === '') {
                try { $suffix = Crypt::decryptString((string) $request->input('employee_code_token')); } catch (DecryptException) { throw ValidationException::withMessages(['employee_code_prefix' => 'کد پرسنلی معتبر نیست؛ صفحه را تازه‌سازی کنید.']); }
                abort_unless(preg_match('/^\\d{5}$/', $suffix), Response::HTTP_UNPROCESSABLE_ENTITY, 'بخش عددی کد پرسنلی معتبر نیست.');
            }
            $newCode = $prefix.'-'.$suffix;
            if (User::withTrashed()->where('employee_code', $newCode)->where('id', '!=', $user->id)->exists()) throw ValidationException::withMessages(['employee_code_prefix' => 'این کد پرسنلی قبلاً ثبت شده است.']);
            $data['employee_code'] = $newCode;
        }
        $this->validateRoleScope($actor, $roleIds ?? []);
        $this->validateDirectPermissionScope($actor, $permissionIds ?? []);
        if (! $this->canActivate($actor)) unset($data['status']);
        if ($actor->user_type !== 'admin' && ! $actor->hasPermission('users.edit')) {
            $data = [];
        }
        if (! $this->canResetPassword($actor) || empty($data['password'])) unset($data['password']);
        else $data['password'] = Hash::make($data['password']);

        DB::transaction(function () use ($user, $data, $roleIds, $permissionIds) {
            $user->fill($data)->save();
            if ($roleIds !== null) $user->roles()->sync($roleIds);
            if ($permissionIds !== null) $user->permissions()->sync($permissionIds);
        });
        $updatedUser = $user->fresh();
        $newValues = $updatedUser->only('name', 'last_name', 'email', 'employee_code', 'phone', 'status');
        $newValues['role_ids'] = $updatedUser->roles()->pluck('roles.id')->all();
        $newValues['permission_ids'] = $updatedUser->permissions()->pluck('permissions.id')->all();
        AuditLogger::record($actor, 'user.updated', 'user', $user->id, 'اطلاعات یا دسترسی‌های کاربر ویرایش شد.', $oldValues, $newValues);

        return redirect()->route('users.index')->with('success', 'تغییرات کاربر با موفقیت ذخیره شد.');
    }

    public function destroy(User $user)
    {
        $actor = request()->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.delete'), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);
        abort_if($actor->id === $user->id, Response::HTTP_FORBIDDEN, 'حساب خودتان قابل حذف نیست.');
        abort_if($user->user_type === 'admin', Response::HTTP_FORBIDDEN, 'حساب مدیر ارشد قابل حذف نیست.');

        $oldValues = $user->only('name', 'last_name', 'email', 'employee_code', 'status');
        $user->delete();
        AuditLogger::record($actor, 'user.deleted', 'user', $user->id, 'کاربر حذف نرم شد.', $oldValues, null);

        return redirect()->route('users.index')->with('success', 'کاربر با موفقیت حذف شد.');
    }

    private function newEmployeeCodeNumber(): string
    {
        do { $number = str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT); }
        while (User::withTrashed()->where('employee_code', 'like', '%-'.$number)->exists());
        return $number;
    }

    private function canManageDirectPermissions(User $actor): bool
    {
        return $actor->user_type === 'admin' || $actor->hasPermission('users.manage_permissions');
    }

    private function permissionOptions(User $actor)
    {
        $query = Permission::query()->orderBy('module')->orderBy('name');
        if ($actor->user_type !== 'admin') {
            $allowed = $this->effectivePermissionSlugs($actor);
            $query->whereIn('slug', $allowed);
        }
        return $query->get(['id', 'name', 'slug', 'module', 'description']);
    }

    private function validateDirectPermissionScope(User $actor, array $permissionIds): void
    {
        if ($actor->user_type === 'admin' || ! $permissionIds) return;
        $allowed = $this->effectivePermissionSlugs($actor);
        $selected = Permission::query()->whereIn('id', $permissionIds)->pluck('slug');
        abort_unless($selected->count() === count(array_unique($permissionIds)) && $selected->every(fn ($slug) => $allowed->contains($slug)), Response::HTTP_UNPROCESSABLE_ENTITY, 'نمی‌توانید مجوزی بالاتر از سطح دسترسی خود به کاربر بدهید.');
    }

    private function canManageRoles(User $actor): bool
    {
        return $actor->user_type === 'admin' || $actor->hasPermission('users.manage_roles');
    }

    private function roleOptions(User $actor)
    {
        $query = Role::query()->with('permissions:id,slug')->select('id', 'name', 'slug', 'agency_id');
        if ($actor->user_type === 'admin') {
            return $query->orderBy('name')->get()->map(fn (Role $role) => [
                'id' => $role->id, 'name' => $role->name, 'slug' => $role->slug,
            ]);
        }
        $query->where(fn ($scope) => $scope->whereNull('agency_id')->orWhere('agency_id', $actor->agency_id));
        $allowed = $this->effectivePermissionSlugs($actor);

        return $query->orderBy('name')->get()->filter(
            fn (Role $role) => $role->permissions->every(fn ($permission) => $allowed->contains($permission->slug))
        )->values()->map(fn (Role $role) => [
            'id' => $role->id, 'name' => $role->name, 'slug' => $role->slug,
        ]);
    }

    private function validateRoleScope(User $actor, array $roleIds): void
    {
        if (! $roleIds) return;
        $query = Role::query()->with('permissions:id,slug')->whereIn('id', $roleIds);
        if ($actor->user_type !== 'admin') {
            $query->where(fn ($scope) => $scope->whereNull('agency_id')->orWhere('agency_id', $actor->agency_id));
            $allowed = $this->effectivePermissionSlugs($actor);
            $roles = $query->get();
            $safe = $roles->count() === count(array_unique($roleIds))
                && $roles->every(fn (Role $role) => $role->permissions->every(fn ($permission) => $allowed->contains($permission->slug)));
            abort_unless($safe, Response::HTTP_UNPROCESSABLE_ENTITY, 'نقش انتخاب‌شده دارای دسترسی بالاتر از سطح مجاز شماست.');
            return;
        }
        abort_unless($query->count() === count(array_unique($roleIds)), Response::HTTP_UNPROCESSABLE_ENTITY, 'یک یا چند نقش انتخاب‌شده معتبر نیست.');
    }

    private function effectivePermissionSlugs(User $actor)
    {
        $direct = $actor->permissions()->pluck('slug');
        $fromRoles = $actor->roles()->with('permissions')->get()->pluck('permissions')->flatten()->pluck('slug');
        return $direct->merge($fromRoles)->unique()->values();
    }

    private function canActivate(User $actor): bool
    {
        return $actor->user_type === 'admin' || $actor->hasPermission('users.activate');
    }

    private function canResetPassword(User $actor): bool
    {
        return $actor->user_type === 'admin' || $actor->hasPermission('users.reset_password');
    }

    private function assertInScope(User $actor, User $target): void
    {
        if ($actor->user_type === 'admin') return;
        if ($actor->agency_id !== null) {
            abort_unless($target->agency_id === $actor->agency_id, Response::HTTP_NOT_FOUND);
            return;
        }
        $roleIds = $actor->roles()->pluck('roles.id');
        abort_unless($target->id === $actor->id || $target->roles()->whereIn('roles.id', $roleIds)->exists(), Response::HTTP_NOT_FOUND);
    }
}

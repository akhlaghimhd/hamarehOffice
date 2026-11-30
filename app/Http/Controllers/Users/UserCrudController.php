<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UserStoreRequest;
use App\Http\Requests\Users\UserUpdateRequest;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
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

        return Inertia::render('Users/Form', [
            'mode' => 'create', 'user' => null,
            'roles' => $canManageRoles ? $this->roleOptions($actor) : [],
            'canManageRoles' => $canManageRoles,
            'canEditUser' => $actor->user_type === 'admin' || $actor->hasPermission('users.edit'),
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
        $roleIds = $this->canManageRoles($actor) ? ($data['role_ids'] ?? []) : [];
        unset($data['role_ids']);
        $this->validateRoleScope($actor, $roleIds);

        $data['agency_id'] = $actor->user_type === 'admin' ? null : $actor->agency_id;
        $data['manager_id'] = null; // reporting/authority comes from role assignments, not a manually selected person
        $data['user_type'] = 'employee'; // retained for compatibility; actual authorization is role-based
        $data['employee_code'] = $this->generateEmployeeCode();
        $data['password'] = Hash::make($data['password']);
        $data['status'] = $this->canActivate($actor) ? $data['status'] : 'active';

        DB::transaction(function () use ($data, $roleIds, $actor) {
            $user = User::create($data);
            if ($this->canManageRoles($actor)) $user->roles()->sync($roleIds);
        });

        return redirect()->route('users.index')->with('success', 'کاربر جدید با موفقیت ایجاد شد.');
    }

    public function edit(User $user): InertiaResponse
    {
        $actor = request()->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.edit') || $this->canManageRoles($actor), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);
        $canManageRoles = $this->canManageRoles($actor);

        return Inertia::render('Users/Form', [
            'mode' => 'edit',
            'user' => $user->only('id', 'name', 'last_name', 'email', 'employee_code', 'phone', 'status'),
            'roles' => $canManageRoles ? $this->roleOptions($actor) : [],
            'selectedRoleIds' => $canManageRoles ? $user->roles()->pluck('roles.id')->all() : [],
            'canManageRoles' => $canManageRoles,
            'canEditUser' => $actor->user_type === 'admin' || $actor->hasPermission('users.edit'),
            'canActivate' => $this->canActivate($actor),
            'canResetPassword' => $this->canResetPassword($actor),
        ]);
    }

    public function update(UserUpdateRequest $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.edit') || $this->canManageRoles($actor), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);

        $data = $request->validated();
        $roleIds = $this->canManageRoles($actor) ? ($data['role_ids'] ?? []) : null;
        unset($data['role_ids'], $data['employee_code'], $data['user_type'], $data['manager_id']);
        $this->validateRoleScope($actor, $roleIds ?? []);
        if (! $this->canActivate($actor)) unset($data['status']);
        if ($actor->user_type !== 'admin' && ! $actor->hasPermission('users.edit')) {
            $data = [];
        }
        if (! $this->canResetPassword($actor) || empty($data['password'])) unset($data['password']);
        else $data['password'] = Hash::make($data['password']);

        DB::transaction(function () use ($user, $data, $roleIds) {
            $user->fill($data)->save();
            if ($roleIds !== null) $user->roles()->sync($roleIds);
        });

        return redirect()->route('users.index')->with('success', 'تغییرات کاربر با موفقیت ذخیره شد.');
    }

    public function destroy(User $user)
    {
        $actor = request()->user();
        abort_unless($actor->user_type === 'admin' || $actor->hasPermission('users.delete'), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);
        abort_if($actor->id === $user->id, Response::HTTP_FORBIDDEN, 'حساب خودتان قابل حذف نیست.');
        abort_if($user->user_type === 'admin', Response::HTTP_FORBIDDEN, 'حساب مدیر ارشد قابل حذف نیست.');

        $user->delete();

        return redirect()->route('users.index')->with('success', 'کاربر با موفقیت حذف شد.');
    }

    private function generateEmployeeCode(): string
    {
        do {
            $code = 'HY-'.strtoupper(substr(str_replace('-', '', (string) Str::uuid()), 0, 8));
        } while (User::withTrashed()->where('employee_code', $code)->exists());

        return $code;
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

<?php

namespace App\Http\Controllers\Roles;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class RoleManagementController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $actor->hasPermission('roles.view'), Response::HTTP_FORBIDDEN);
        $rolesQuery = Role::query()->with(['permissions:id,name,slug,module']);
        if (! $isAdmin) $rolesQuery->where(fn ($scope) => $scope->whereNull('agency_id')->orWhere('agency_id', $actor->agency_id));

        $permissions = Permission::query()->orderBy('module')->orderBy('name')->get(['id', 'name', 'slug', 'module', 'description']);
        return Inertia::render('Roles/Index', [
            'roles' => $rolesQuery->withCount('users')->orderBy('name')->get(),
            'permissions' => $permissions,
            'canCreate' => $isAdmin || $actor->hasPermission('roles.create'),
            'canEdit' => $isAdmin || $actor->hasPermission('roles.edit'),
            'canDelete' => $isAdmin || $actor->hasPermission('roles.delete'),
            'canManagePermissions' => $isAdmin || $actor->hasPermission('permissions.manage'),
            'canEditSystemRoles' => $isAdmin,
        ]);
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $actor->hasPermission('roles.create'), Response::HTTP_FORBIDDEN);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9][a-z0-9._-]*$/', Rule::unique('roles', 'slug')->where('agency_id', $isAdmin ? null : $actor->agency_id)],
            'description' => ['nullable', 'string', 'max:500'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
        ], [
            'name.required' => 'نام نقش را وارد کنید.',
            'slug.required' => 'شناسه نقش را وارد کنید.',
            'slug.regex' => 'شناسه نقش فقط می‌تواند شامل حروف انگلیسی کوچک، عدد، نقطه، خط تیره و زیرخط باشد.',
            'slug.unique' => 'این شناسه نقش قبلاً ثبت شده است.',
        ]);
        $permissionIds = $isAdmin || $actor->hasPermission('permissions.manage') ? ($data['permission_ids'] ?? []) : [];
        unset($data['permission_ids']);
        if (! $isAdmin && $actor->hasPermission('permissions.manage')) $this->validatePermissionScope($actor, $permissionIds);
        $data['agency_id'] = $isAdmin ? null : $actor->agency_id;
        $role = Role::create($data);
        if ($isAdmin || $actor->hasPermission('permissions.manage')) $role->permissions()->sync($permissionIds);
        AuditLogger::record($actor, 'role.created', 'role', $role->id, 'نقش جدید ایجاد شد.', null, ['name' => $role->name, 'slug' => $role->slug, 'permission_ids' => $permissionIds]);

        return back()->with('success', 'نقش جدید با موفقیت ایجاد شد.');
    }

    public function update(Request $request, Role $role)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $actor->hasPermission('roles.edit'), Response::HTTP_FORBIDDEN);
        $this->assertRoleScope($actor, $role);
        abort_if($role->is_system && ! $isAdmin, Response::HTTP_FORBIDDEN, 'نقش سیستمی فقط توسط مدیر ارشد قابل تغییر است.');

        $oldValues = $role->only('name', 'slug', 'description');
        $oldValues['permission_ids'] = $role->permissions()->pluck('permissions.id')->all();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9][a-z0-9._-]*$/', Rule::unique('roles', 'slug')->where('agency_id', $role->agency_id)->ignore($role->id)],
            'description' => ['nullable', 'string', 'max:500'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
        ], [
            'name.required' => 'نام نقش را وارد کنید.',
            'slug.required' => 'شناسه نقش را وارد کنید.',
            'slug.regex' => 'شناسه نقش فقط می‌تواند شامل حروف انگلیسی کوچک، عدد، نقطه، خط تیره و زیرخط باشد.',
            'slug.unique' => 'این شناسه نقش قبلاً ثبت شده است.',
        ]);
        $permissionIds = $isAdmin || $actor->hasPermission('permissions.manage') ? ($data['permission_ids'] ?? []) : null;
        unset($data['permission_ids']);
        if (! $isAdmin && $permissionIds !== null) $this->validatePermissionScope($actor, $permissionIds);
        $role->fill($data)->save();
        if ($permissionIds !== null) $role->permissions()->sync($permissionIds);
        $newValues = $role->fresh()->only('name', 'slug', 'description');
        $newValues['permission_ids'] = $role->permissions()->pluck('permissions.id')->all();
        AuditLogger::record($actor, 'role.updated', 'role', $role->id, 'نقش یا مجوزهای آن ویرایش شد.', $oldValues, $newValues);

        return back()->with('success', 'تغییرات نقش با موفقیت ذخیره شد.');
    }

    public function destroy(Request $request, Role $role)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $actor->hasPermission('roles.delete'), Response::HTTP_FORBIDDEN);
        $this->assertRoleScope($actor, $role);
        abort_if($role->is_system, Response::HTTP_FORBIDDEN, 'حذف نقش سیستمی مجاز نیست.');
        $oldValues = $role->only('name', 'slug', 'description');
        $role->delete();
        AuditLogger::record($actor, 'role.deleted', 'role', $role->id, 'نقش حذف شد.', $oldValues, null);

        return back()->with('success', 'نقش با موفقیت حذف شد.');
    }

    private function validatePermissionScope($actor, array $permissionIds): void
    {
        if (! $permissionIds) return;
        $allowed = $actor->permissions()->pluck('slug')
            ->merge($actor->roles()->with('permissions')->get()->pluck('permissions')->flatten()->pluck('slug'))
            ->unique();
        $selected = Permission::query()->whereIn('id', $permissionIds)->pluck('slug');
        abort_unless($selected->count() === count(array_unique($permissionIds)) && $selected->every(fn ($slug) => $allowed->contains($slug)), Response::HTTP_UNPROCESSABLE_ENTITY, 'نمی‌توانید مجوزی بالاتر از سطح دسترسی خود به نقش بدهید.');
    }

    private function assertRoleScope($actor, Role $role): void
    {
        if ($actor->user_type === 'admin') return;
        abort_unless($role->agency_id === null || $role->agency_id === $actor->agency_id, Response::HTTP_NOT_FOUND);
    }
}

<?php

namespace App\Http\Controllers\Roles;

use App\Http\Controllers\Controller;
use App\Models\Agency;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\PermissionScope;
use App\Support\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response as InertiaResponse;

class RoleManagementController extends Controller
{
    public function index(Request $request): InertiaResponse
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $this->hasOrganizationScope($actor, 'roles.view'), Response::HTTP_FORBIDDEN);

        $query = Role::query()->with(['permissions:id,name,slug,module', 'deniedPermissions:id,name,slug,module', 'parent:id,name,scope,agency_id']);
        if (! $isAdmin) {
            if ($actor->agency_id !== null) {
                $query->where('scope', 'agency')->where('agency_id', $actor->agency_id);
            } else {
                $agencyIds = Agency::query()->where('company_id', $actor->companyId())->pluck('id');
                $query->where(fn ($scope) => $scope
                    ->where(fn ($company) => $company->where('scope', 'company')->whereNull('agency_id'))
                    ->orWhere(fn ($agency) => $agency->where('scope', 'agency')->whereIn('agency_id', $agencyIds)));
            }
        }
        $roles = $query->withCount('users')->orderBy('scope')->orderBy('name')->get()
            ->map(fn (Role $role) => [
                'id' => $role->id, 'name' => $role->name, 'slug' => $role->slug,
                'description' => $role->description, 'is_system' => $role->is_system,
                'scope' => $role->scope, 'scope_key' => $role->scope_key, 'agency_id' => $role->agency_id,
                'parent_id' => $role->parent_id, 'parent' => $role->parent,
                'users_count' => $role->users_count,
                'direct_permission_ids' => $role->permissions->pluck('id')->all(),
                'denied_permission_ids' => $role->deniedPermissions->pluck('id')->all(),
                'effective_permission_ids' => $role->effectivePermissionIds(),
                'permission_scopes' => $role->permissions()->pluck('permission_role.scope', 'permissions.id'),
                'effective_permission_scopes' => $role->effectivePermissionScopes(),
                'permissions' => $role->permissions,
                'denied_permissions' => $role->deniedPermissions,
            ]);

        $permissionQuery = Permission::query()->orderBy('module')->orderBy('name');
        if (! $isAdmin) $permissionQuery->whereIn('id', $this->allowedPermissionIds($actor));

        return Inertia::render('Roles/Index', [
            'roles' => $roles,
            'savedRoleId' => fn () => session('saved_role_id'),
            'permissions' => $permissionQuery->get(['id', 'name', 'slug', 'module', 'description', 'admin_description']),
            'restrictedPermissionIds' => Permission::query()->whereIn('slug', $this->restrictedAgencyPermissionSlugs())->pluck('id')->all(),
            'agencies' => $isAdmin ? Agency::query()->orderBy('name')->get(['id', 'name', 'code']) : ($actor->agency_id ? Agency::query()->whereKey($actor->agency_id)->get(['id', 'name', 'code']) : Agency::query()->where('company_id', $actor->companyId())->orderBy('name')->get(['id', 'name', 'code'])),
            'canCreate' => $isAdmin || $this->hasOrganizationScope($actor, 'roles.create'),
            'canEdit' => $isAdmin || $this->hasOrganizationScope($actor, 'roles.edit'),
            'canDelete' => $isAdmin || $this->hasOrganizationScope($actor, 'roles.delete'),
            'canManagePermissions' => $isAdmin || $this->hasOrganizationScope($actor, 'permissions.manage'),
            'canEditSystemRoles' => $isAdmin,
            'isSystemAdmin' => $isAdmin,
            'canChooseAgencyScope' => $isAdmin || ($actor->agency_id === null && $actor->permissionScope('roles.create') === 'company'),
            'actorAgencyId' => $actor->agency_id,
        ]);
    }

    public function createForm(Request $request): InertiaResponse
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        $canManageCompany = $actor->agency_id === null && $actor->permissionScope('roles.create') === 'company';
        abort_unless($isAdmin || $actor->permissionScope('roles.create') !== null, Response::HTTP_FORBIDDEN);

        return Inertia::render('Roles/Form', $this->formPageProps($request, null));
    }

    public function editForm(Request $request, Role $role): InertiaResponse
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        $canEdit = $isAdmin || $this->hasOrganizationScope($actor, 'roles.edit');
        $canManagePermissions = $isAdmin || $this->canManagePermissions($actor);
        abort_unless($canEdit || $canManagePermissions, Response::HTTP_FORBIDDEN);
        $this->assertRoleScope($actor, $role);
        abort_if($role->is_system && ! $isAdmin && ! $canManagePermissions, Response::HTTP_FORBIDDEN, 'نقش سیستمی فقط توسط مدیر ارشد یا مدیر مجوزها قابل مدیریت است.');

        return Inertia::render('Roles/Form', $this->formPageProps($request, $role));
    }

    private function formPageProps(Request $request, ?Role $role): array
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        $query = Role::query()->with('parent:id,name')->withCount('users')->orderBy('name');
        if (! $isAdmin) {
            if ($actor->agency_id !== null) {
                $query->where('scope', 'agency')->where('agency_id', $actor->agency_id);
            } else {
                $agencyIds = Agency::query()->where('company_id', $actor->companyId())->pluck('id');
                $query->where(fn ($scope) => $scope
                    ->where(fn ($company) => $company->where('scope', 'company')->whereNull('agency_id'))
                    ->orWhere(fn ($agency) => $agency->where('scope', 'agency')->whereIn('agency_id', $agencyIds)));
            }
        }

        $roles = $query->get()->map(fn (Role $item) => [
            'id' => $item->id,
            'name' => $item->name,
            'slug' => $item->slug,
            'description' => $item->description,
            'is_system' => $item->is_system,
            'scope' => $item->scope,
            'scope_key' => $item->scope_key,
            'agency_id' => $item->agency_id,
            'parent_id' => $item->parent_id,
            'parent' => $item->parent ? ['id' => $item->parent->id, 'name' => $item->parent->name] : null,
            'users_count' => $item->users_count,
            'direct_permission_ids' => $item->permissions()->pluck('permissions.id')->all(),
            'denied_permission_ids' => $item->deniedPermissions()->pluck('permissions.id')->all(),
            'effective_permission_ids' => $item->effectivePermissionIds(),
            'permission_scopes' => $item->permissions()->pluck('permission_role.scope', 'permissions.id'),
            'effective_permission_scopes' => $item->effectivePermissionScopes(),
        ]);

        $permissionQuery = Permission::query()->orderBy('module')->orderBy('name');
        if (! $isAdmin) $permissionQuery->whereIn('id', $this->allowedPermissionIds($actor));

        $roleData = null;
        if ($role) {
            $role->load('parent:id,name');
            $roleData = [
                'id' => $role->id,
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'scope' => $role->scope,
                'scope_key' => $role->scope_key,
                'agency_id' => $role->agency_id,
                'parent_id' => $role->parent_id,
                'parent' => $role->parent ? ['id' => $role->parent->id, 'name' => $role->parent->name] : null,
                'users_count' => $role->users()->count(),
                'direct_permission_ids' => $role->permissions()->pluck('permissions.id')->all(),
                'denied_permission_ids' => $role->deniedPermissions()->pluck('permissions.id')->all(),
                'effective_permission_ids' => $role->effectivePermissionIds(),
                'permission_scopes' => $role->permissions()->pluck('permission_role.scope', 'permissions.id'),
                'effective_permission_scopes' => $role->effectivePermissionScopes(),
            ];
        }

        return [
            'role' => $roleData,
            'roles' => $roles,
            'permissions' => $permissionQuery->get(['id', 'name', 'slug', 'module', 'description', 'admin_description']),
            'agencies' => $isAdmin ? Agency::query()->where('status', 'active')->orderBy('name')->get(['id', 'name', 'code']) : ($actor->agency_id ? Agency::query()->whereKey($actor->agency_id)->get(['id', 'name', 'code']) : Agency::query()->where('company_id', $actor->companyId())->where('status', 'active')->orderBy('name')->get(['id', 'name', 'code'])),
            'canEdit' => $isAdmin || $this->hasOrganizationScope($actor, 'roles.edit'),
            'canManagePermissions' => $isAdmin || $this->canManagePermissions($actor),
            'canEditSystemRoles' => $isAdmin,
            'isSystemAdmin' => $isAdmin,
            'canChooseAgencyScope' => $isAdmin || ($actor->agency_id === null && $actor->permissionScope('roles.create') === 'company'),
            'actorAgencyId' => $actor->agency_id,
        ];
    }

    public function store(Request $request)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        $canManageCompany = $actor->agency_id === null && $actor->permissionScope('roles.create') === 'company';
        abort_unless($isAdmin || $actor->permissionScope('roles.create') !== null, Response::HTTP_FORBIDDEN);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9][a-z0-9._-]*$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'scope' => ['sometimes', Rule::in(($isAdmin || $canManageCompany) ? ['company', 'agency'] : [$actor->agency_id ? 'agency' : 'company'])],
            'agency_id' => ['nullable', 'uuid', Rule::exists('agencies', 'id')->where('status', 'active')],
            'parent_id' => ['nullable', 'uuid', 'exists:roles,id'],
            'clone_from_id' => ['nullable', 'uuid', 'exists:roles,id'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
            'permission_scopes' => ['sometimes', 'array'],
            'permission_scopes.*' => [Rule::in(PermissionScope::ALL)],
            'denied_permission_ids' => ['sometimes', 'array'],
            'denied_permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
        ], [
            'name.required' => 'نام نقش را وارد کنید.',
            'slug.required' => 'شناسه نقش را وارد کنید.',
            'slug.regex' => 'شناسه نقش فقط می‌تواند شامل حروف انگلیسی کوچک، عدد، نقطه، خط تیره و زیرخط باشد.',
        ]);

        $scope = ($isAdmin || $canManageCompany) ? ($data['scope'] ?? 'company') : ($actor->agency_id ? 'agency' : 'company');
        $agencyId = $scope === 'agency' ? (($isAdmin || $canManageCompany) ? ($data['agency_id'] ?? null) : $actor->agency_id) : null;
        abort_if($scope === 'agency' && ! $agencyId, Response::HTTP_UNPROCESSABLE_ENTITY, 'برای نقش نمایندگی باید نمایندگی مشخص شود.');
        if ($canManageCompany && $scope === 'agency') abort_unless(Agency::query()->whereKey($agencyId)->where('company_id', $actor->companyId())->exists(), Response::HTTP_UNPROCESSABLE_ENTITY, 'نمایندگی انتخاب‌شده متعلق به شرکت شما نیست.');
        abort_if($scope !== 'agency' && ! empty($data['agency_id']), Response::HTTP_UNPROCESSABLE_ENTITY, 'نقش شرکت نباید به یک نمایندگی متصل باشد.');
        $scopeKey = Role::scopeKey($scope, $agencyId);

        $this->validateUniqueSlug($scopeKey, $data['slug']);
        $parent = ! empty($data['parent_id']) ? Role::findOrFail($data['parent_id']) : null;
        $this->assertParentScope($parent, $scope, $agencyId, $scopeKey);
        if (! $isAdmin && $parent) $this->validatePermissionScope($actor, $parent->effectivePermissionIds());

        $source = ! empty($data['clone_from_id']) ? Role::findOrFail($data['clone_from_id']) : null;
        $this->assertCloneSourceScope($actor, $source, $scope, $agencyId, $scopeKey);

        $permissionIds = $data['permission_ids'] ?? ($source ? $source->permissions()->pluck('permissions.id')->all() : []);
        $deniedIds = $data['denied_permission_ids'] ?? ($source ? $source->deniedPermissions()->pluck('permissions.id')->all() : []);
        $permissionScopes = $data['permission_scopes'] ?? ($source ? $source->permissions()->pluck('permission_role.scope', 'permissions.id')->all() : []);
        $this->validatePermissionScopes($actor, $isAdmin, $scope, $permissionIds, $permissionScopes);
        $this->assertScopePermissionPolicy($scope, array_merge($permissionIds, $parent?->effectivePermissionIds() ?? []));
        if (! $isAdmin && $this->canManagePermissions($actor)) $this->validatePermissionScope($actor, array_merge($permissionIds, $deniedIds));
        if ($parent) $this->validateDeniedIdsAgainstParent($parent, $deniedIds);

        $role = DB::transaction(function () use ($actor, $isAdmin, $data, $scope, $scopeKey, $agencyId, $parent, $permissionIds, $deniedIds, $permissionScopes) {
            $created = Role::create([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'scope' => $scope,
                'scope_key' => $scopeKey,
                'agency_id' => $agencyId,
                'parent_id' => $parent?->id,
                'is_system' => false,
            ]);

            if ($isAdmin || $this->canManagePermissions($actor)) {
                $created->permissions()->sync($this->permissionSyncData($permissionIds, $scope, $permissionScopes));
                $created->deniedPermissions()->sync($deniedIds);
            }

            AuditLogger::record($actor, 'role.created', 'role', $created->id, 'نقش جدید ایجاد شد.', null, [
                'name' => $created->name,
                'slug' => $created->slug,
                'scope_key' => $scopeKey,
                'parent_id' => $created->parent_id,
                'permission_ids' => $permissionIds,
                'permission_scopes' => $permissionScopes,
                'denied_permission_ids' => $deniedIds,
            ]);

            return $created->fresh();
        });

        $persisted = $role ? Role::query()->whereKey($role->id)->first() : null;
        abort_unless(
            $persisted
                && $persisted->name === $data['name']
                && $persisted->slug === $data['slug']
                && $persisted->scope_key === $scopeKey
                && $persisted->parent_id === ($parent?->id),
            Response::HTTP_INTERNAL_SERVER_ERROR,
            'نقش در پایگاه داده ذخیره شد اما بررسی نهایی اطلاعات آن موفق نبود.'
        );

        return redirect()->route('roles.index')
            ->with('success', 'نقش «'.$role->name.'» ذخیره و تأیید شد.')
            ->with('saved_role_id', $role->id);
    }

    public function updatePermissions(Request $request, Role $role)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $this->canManagePermissions($actor), Response::HTTP_FORBIDDEN);
        $this->assertRoleScope($actor, $role);

        $data = $request->validate([
            'permission_ids' => ['present', 'array'],
            'permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
            'permission_scopes' => ['sometimes', 'array'],
            'permission_scopes.*' => [Rule::in(PermissionScope::ALL)],
            'denied_permission_ids' => ['present', 'array'],
            'denied_permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
        ], [
            'permission_ids.present' => 'فهرست مجوزهای مستقیم ارسال نشده است.',
            'denied_permission_ids.present' => 'فهرست مجوزهای مستثنا ارسال نشده است.',
        ]);

        $permissionIds = $data['permission_ids'];
        $deniedIds = $data['denied_permission_ids'];
        $permissionScopes = $data['permission_scopes'] ?? $role->permissions()->pluck('permission_role.scope', 'permissions.id')->all();
        $this->validatePermissionScopes($actor, $isAdmin, $role->scope, $permissionIds, $permissionScopes);
        if (! $isAdmin) $this->validatePermissionScope($actor, array_merge($permissionIds, $deniedIds));

        $parent = $role->parent;
        $this->assertScopePermissionPolicy($role->scope, array_merge($permissionIds, $parent?->effectivePermissionIds() ?? []));
        if ($parent) $this->validateDeniedIdsAgainstParent($parent, $deniedIds);
        else abort_if(count($deniedIds) > 0, Response::HTTP_UNPROCESSABLE_ENTITY, 'نقش بدون والد نمی‌تواند مجوز ارثی را مستثنا کند.');

        $old = [
            'permission_ids' => $role->permissions()->pluck('permissions.id')->all(),
            'permission_scopes' => $role->permissions()->pluck('permission_role.scope', 'permissions.id'),
            'denied_permission_ids' => $role->deniedPermissions()->pluck('permissions.id')->all(),
        ];

        DB::transaction(function () use ($role, $actor, $permissionIds, $deniedIds, $permissionScopes, $old) {
            $role->permissions()->sync($this->permissionSyncData($permissionIds, $role->scope, $permissionScopes));
            $role->deniedPermissions()->sync($deniedIds);

            AuditLogger::record($actor, 'role.permissions_updated', 'role', $role->id, 'مجوزهای نقش به‌روزرسانی شد.', $old, [
                'permission_ids' => $permissionIds,
                'permission_scopes' => $permissionScopes,
                'denied_permission_ids' => $deniedIds,
            ]);
        });

        $savedPermissions = $role->permissions()->pluck('permissions.id')->all();
        $savedDenied = $role->deniedPermissions()->pluck('permissions.id')->all();
        sort($permissionIds);
        sort($deniedIds);
        sort($savedPermissions);
        sort($savedDenied);
        abort_unless($savedPermissions === $permissionIds && $savedDenied === $deniedIds, Response::HTTP_INTERNAL_SERVER_ERROR, 'مجوزها در پایگاه داده ذخیره و تأیید نشدند.');

        return redirect()->route('roles.edit.form', ['role' => $role->id])
            ->with('success', 'مجوزهای نقش ذخیره و تأیید شد.');
    }

    public function update(Request $request, Role $role)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $this->hasOrganizationScope($actor, 'roles.edit'), Response::HTTP_FORBIDDEN);
        $this->assertRoleScope($actor, $role);
        abort_if($role->is_system && ! $isAdmin, Response::HTTP_FORBIDDEN, 'نقش سیستمی فقط توسط مدیر ارشد قابل تغییر است.');

        $old = ['name' => $role->name, 'slug' => $role->slug, 'description' => $role->description, 'parent_id' => $role->parent_id, 'permission_ids' => $role->permissions()->pluck('permissions.id')->all(), 'permission_scopes' => $role->permissions()->pluck('permission_role.scope', 'permissions.id'), 'denied_permission_ids' => $role->deniedPermissions()->pluck('permissions.id')->all()];
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9][a-z0-9._-]*$/'],
            'description' => ['nullable', 'string', 'max:500'],
            'parent_id' => ['nullable', 'uuid', 'exists:roles,id'],
            'permission_ids' => ['sometimes', 'array'],
            'permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
            'permission_scopes' => ['sometimes', 'array'],
            'permission_scopes.*' => [Rule::in(PermissionScope::ALL)],
            'denied_permission_ids' => ['sometimes', 'array'],
            'denied_permission_ids.*' => ['uuid', 'distinct', 'exists:permissions,id'],
        ]);
        $this->validateUniqueSlug($role->scope_key, $data['slug'], $role->id);
        $parent = ! empty($data['parent_id']) ? Role::findOrFail($data['parent_id']) : null;
        $this->assertParentScope($parent, $role->scope, $role->agency_id, $role->scope_key);
        if (! $isAdmin && $parent) $this->validatePermissionScope($actor, $parent->effectivePermissionIds());
        abort_if($parent && $parent->id === $role->id, Response::HTTP_UNPROCESSABLE_ENTITY, 'یک نقش نمی‌تواند والد خودش باشد.');
        if ($parent) abort_if(in_array($role->id, $this->ancestorIds($parent), true), Response::HTTP_UNPROCESSABLE_ENTITY, 'این انتخاب باعث ایجاد چرخه در سلسله‌مراتب نقش‌ها می‌شود.');

        $permissionIds = $data['permission_ids'] ?? $role->permissions()->pluck('permissions.id')->all();
        $deniedIds = $data['denied_permission_ids'] ?? $role->deniedPermissions()->pluck('permissions.id')->all();
        $permissionScopes = $data['permission_scopes'] ?? $role->permissions()->pluck('permission_role.scope', 'permissions.id')->all();
        $this->validatePermissionScopes($actor, $isAdmin, $role->scope, $permissionIds, $permissionScopes);
        $this->assertScopePermissionPolicy($role->scope, array_merge($permissionIds, $parent?->effectivePermissionIds() ?? []));
        if (! $isAdmin && $this->canManagePermissions($actor)) $this->validatePermissionScope($actor, array_merge($permissionIds, $deniedIds));
        if ($parent) $this->validateDeniedIdsAgainstParent($parent, $deniedIds);
        else abort_if(count($deniedIds) > 0, Response::HTTP_UNPROCESSABLE_ENTITY, 'نقش بدون والد نمی‌تواند مجوز ارثی را مستثنا کند.');

        $role = DB::transaction(function () use ($role, $data, $parent, $isAdmin, $actor, $permissionIds, $deniedIds, $permissionScopes, $old) {
            $role->fill([
                'name' => $data['name'],
                'slug' => $data['slug'],
                'description' => $data['description'] ?? null,
                'parent_id' => $parent?->id,
            ])->save();

            if ($isAdmin || $this->canManagePermissions($actor)) {
                $role->permissions()->sync($this->permissionSyncData($permissionIds, $role->scope, $permissionScopes));
                $role->deniedPermissions()->sync($deniedIds);
            }

            $role->refresh();
            $new = [
                'name' => $role->name,
                'slug' => $role->slug,
                'description' => $role->description,
                'parent_id' => $role->parent_id,
                'permission_ids' => $permissionIds,
                'permission_scopes' => $permissionScopes,
                'denied_permission_ids' => $deniedIds,
            ];
            AuditLogger::record($actor, 'role.updated', 'role', $role->id, 'نقش، والد یا مجوزهای آن ویرایش شد.', $old, $new);

            return $role;
        });

        abort_unless(
            Role::query()->whereKey($role->id)
                ->where('name', $data['name'])
                ->where('slug', $data['slug'])
                ->where('parent_id', $parent?->id)
                ->where('scope_key', $role->scope_key)
                ->exists(),
            Response::HTTP_INTERNAL_SERVER_ERROR,
            'تغییرات نقش در پایگاه داده تأیید نشد.'
        );

        return redirect()->route('roles.index')
            ->with('success', 'تغییرات نقش «'.$role->name.'» ذخیره و تأیید شد.')
            ->with('saved_role_id', $role->id);
    }

    public function destroy(Request $request, Role $role)
    {
        $actor = $request->user();
        $isAdmin = $actor->user_type === 'admin';
        abort_unless($isAdmin || $this->hasOrganizationScope($actor, 'roles.delete'), Response::HTTP_FORBIDDEN);
        $this->assertRoleScope($actor, $role);
        abort_if($role->is_system, Response::HTTP_FORBIDDEN, 'حذف نقش سیستمی مجاز نیست.');
        abort_if($role->children()->exists(), Response::HTTP_CONFLICT, 'ابتدا نقش‌های زیرمجموعه را به والد دیگری منتقل کنید یا حذف کنید.');
        $old = $role->only('name', 'slug', 'scope', 'scope_key', 'agency_id', 'parent_id');
        $role->delete();
        AuditLogger::record($actor, 'role.deleted', 'role', $role->id, 'نقش حذف شد.', $old, null);
        return back()->with('success', 'نقش با موفقیت حذف شد.');
    }

    private function permissionSyncData(array $permissionIds, string $roleScope, array $permissionScopes = []): array
    {
        $defaultScope = $roleScope === 'company' ? PermissionScope::COMPANY : PermissionScope::AGENCY;

        return collect($permissionIds)->unique()->mapWithKeys(
            fn (string $permissionId) => [$permissionId => ['scope' => $permissionScopes[$permissionId] ?? $defaultScope]]
        )->all();
    }

    private function validatePermissionScopes($actor, bool $isAdmin, string $roleScope, array $permissionIds, array $permissionScopes): void
    {
        $extraIds = array_diff(array_keys($permissionScopes), $permissionIds);
        abort_if($extraIds, Response::HTTP_UNPROCESSABLE_ENTITY, 'برای مجوزی که انتخاب نشده، Scope ارسال شده است.');

        $roleCeiling = PermissionScope::maximumForRole($roleScope);
        $permissions = Permission::query()->whereIn('id', $permissionIds)->get(['id', 'slug'])->keyBy('id');
        $defaultScope = $roleScope === 'company' ? PermissionScope::COMPANY : PermissionScope::AGENCY;

        foreach ($permissionIds as $permissionId) {
            $scope = $permissionScopes[$permissionId] ?? $defaultScope;
            abort_unless(in_array($scope, PermissionScope::ALL, true), Response::HTTP_UNPROCESSABLE_ENTITY, 'Scope مجوز معتبر نیست.');
            abort_if(PermissionScope::rank($scope) > PermissionScope::rank($roleCeiling), Response::HTTP_UNPROCESSABLE_ENTITY, 'Scope مجوز از محدوده نقش گسترده‌تر است.');

            if (! $isAdmin) {
                $permission = $permissions->get($permissionId);
                $actorScope = $permission ? $actor->permissionScope($permission->slug) : null;
                abort_unless($actorScope && PermissionScope::rank($scope) <= PermissionScope::rank($actorScope), Response::HTTP_UNPROCESSABLE_ENTITY, 'نمی‌توانید Scope مجوز را گسترده‌تر از دسترسی خود تعیین کنید.');
            }
        }
    }

    private function hasOrganizationScope(User $actor, string $permission): bool
    {
        if ($actor->user_type === 'admin') return true;
        $scope = $actor->permissionScope($permission);
        return $actor->agency_id !== null
            ? $scope === 'agency'
            : $scope === 'company';
    }

    private function canManagePermissions($actor): bool
    {
        return $actor->user_type === 'admin' || $this->hasOrganizationScope($actor, 'permissions.manage');
    }

    private function validateUniqueSlug(string $scopeKey, string $slug, ?string $ignoreId = null): void
    {
        $query = Role::withTrashed()->where('scope_key', $scopeKey)->where('slug', $slug);
        if ($ignoreId) $query->where('id', '!=', $ignoreId);
        if ($query->exists()) {
            throw ValidationException::withMessages([
                'slug' => 'این شناسه در همین محدوده نقش‌ها قبلاً استفاده شده است. یک شناسهٔ دیگر وارد کنید.',
            ]);
        }
    }

    private function assertRoleScope($actor, Role $role): void
    {
        if ($actor->user_type === 'admin') return;
        if ($actor->agency_id !== null) {
            abort_unless($role->scope === 'agency' && (string) $role->agency_id === (string) $actor->agency_id, Response::HTTP_NOT_FOUND);
            return;
        }

        $companyId = $actor->companyId();
        $inCompany = $role->scope === 'company' && $role->agency_id === null;
        $inOwnedAgency = $role->scope === 'agency' && $role->agency_id !== null
            && Agency::query()->whereKey($role->agency_id)->where('company_id', $companyId)->exists();
        abort_unless($inCompany || $inOwnedAgency, Response::HTTP_NOT_FOUND);
    }

    private function assertParentScope(?Role $parent, string $scope, ?string $agencyId, string $scopeKey): void
    {
        if (! $parent) return;
        abort_unless($parent->scope === $scope && $parent->scope_key === $scopeKey && $parent->agency_id === $agencyId, Response::HTTP_UNPROCESSABLE_ENTITY, 'نقش والد باید در همان محدوده شرکت یا همان نمایندگی باشد.');
    }

    private function assertCloneSourceScope($actor, ?Role $source, string $scope, ?string $agencyId, string $scopeKey): void
    {
        if (! $source) return;
        $allowed = $source->scope_key === $scopeKey;
        abort_unless($allowed, Response::HTTP_UNPROCESSABLE_ENTITY, 'کپی نقش فقط از همان محدوده سازمانی مجاز است.');
    }

    private function ancestorIds(Role $role): array
    {
        $ids = []; $seen = [];
        while ($role && ! isset($seen[$role->id])) {
            $seen[$role->id] = true; $ids[] = $role->id;
            $role = $role->parent;
        }
        return $ids;
    }

    private function validateDeniedIdsAgainstParent(Role $parent, array $deniedIds): void
    {
        $effective = $parent->effectivePermissionIds();
        abort_unless(collect($deniedIds)->every(fn ($id) => in_array($id, $effective, true)), Response::HTTP_UNPROCESSABLE_ENTITY, 'فقط مجوزهای ارث‌رسیده از والد قابل استثنا هستند.');
    }

    private function allowedPermissionIds($actor): array
    {
        $direct = $actor->permissions()->pluck('permissions.id')->all();
        $inherited = $actor->roles()->get()->flatMap(fn (Role $role) => $role->effectivePermissionIds())->all();
        return array_values(array_unique(array_merge($direct, $inherited)));
    }

    /**
     * Agency roles and agency templates must never receive system-wide control permissions.
     * This policy is enforced server-side for create, update, permission sync and inheritance.
     */
    private function restrictedAgencyPermissionSlugs(): array
    {
        return [
            'permissions.manage',
            'users.view_all',
            'users.manage_permissions',
            'agencies.view',
            'agencies.create',
            'agencies.edit',
            'agencies.delete',
            'audit.view',
            'login_history.view',
            'hierarchy.manage',
        ];
    }

    private function assertScopePermissionPolicy(string $scope, array $permissionIds): void
    {
        if ($scope !== 'agency' || ! $permissionIds) {
            return;
        }

        $restrictedSlugs = $this->restrictedAgencyPermissionSlugs();

        $restricted = Permission::query()
            ->whereIn('id', array_unique($permissionIds))
            ->whereIn('slug', $restrictedSlugs)
            ->pluck('slug')
            ->unique()
            ->values()
            ->all();

        abort_if(
            $restricted,
            Response::HTTP_UNPROCESSABLE_ENTITY,
            'این نقش در محدوده نمایندگی است و نمی‌تواند مجوزهای سراسری و حساس سامانه را دریافت کند: '.implode('، ', $restricted)
        );
    }

    private function validatePermissionScope($actor, array $permissionIds): void
    {
        if (! $permissionIds) return;
        $allowed = $actor->permissions()->pluck('slug')
            ->merge($actor->roles()->get()->flatMap(fn (Role $role) => Permission::whereIn('id', $role->effectivePermissionIds())->pluck('slug')))
            ->unique();
        $selected = Permission::query()->whereIn('id', $permissionIds)->pluck('slug');
        abort_unless($selected->count() === count(array_unique($permissionIds)) && $selected->every(fn ($slug) => $allowed->contains($slug)), Response::HTTP_UNPROCESSABLE_ENTITY, 'نمی‌توانید مجوزی بالاتر از سطح دسترسی خود به نقش بدهید.');
    }
}

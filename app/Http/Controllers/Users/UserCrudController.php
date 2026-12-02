<?php

namespace App\Http\Controllers\Users;

use App\Http\Controllers\Controller;
use App\Http\Requests\Users\UserStoreRequest;
use App\Http\Requests\Users\UserUpdateRequest;
use App\Models\Role;
use App\Models\Agency;
use App\Models\Permission;
use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Log;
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
        abort_unless($this->canCreateUsers($actor), Response::HTTP_FORBIDDEN);
        abort_unless($actor->user_type === 'admin' || $actor->agency_id !== null || $this->canManageRoles($actor), Response::HTTP_FORBIDDEN, 'برای ایجاد کاربر در این محدوده، امکان تخصیص نقش لازم است.');
        $canManageRoles = $this->canManageRoles($actor);
        $employeeCodeNumber = $this->newEmployeeCodeNumber();

        return Inertia::render('Users/Form', [
            'mode' => 'create', 'user' => null,
            'employeeCodeNumber' => $employeeCodeNumber,
            'employeeCodeToken' => Crypt::encryptString($employeeCodeNumber),
            'roles' => $canManageRoles ? $this->roleOptions($actor) : [],
            'agencies' => $this->agencyOptions($actor),
            'canAssignAgency' => $this->canAssignAgency($actor),
            'actorAgencyId' => $actor->agency_id,
            'canManageRoles' => $canManageRoles,
            'canEditUser' => true,
            'canActivate' => $this->canActivate($actor),
            'canResetPassword' => $this->canResetPassword($actor),
        ]);
    }

    public function store(UserStoreRequest $request)
    {
        $actor = $request->user();
        abort_unless($actor->user_type === 'admin' || $actor->permissionScope('users.create') !== null, Response::HTTP_FORBIDDEN);
        abort_unless($actor->user_type === 'admin' || $actor->agency_id !== null || $this->canManageRoles($actor), Response::HTTP_FORBIDDEN, 'برای ایجاد کاربر در این محدوده، امکان تخصیص نقش لازم است.');
        $data = $request->validated();
        $employeeCodePrefix = strtoupper($data['employee_code_prefix']);
        try { $employeeCodeNumber = Crypt::decryptString($data['employee_code_token']); } catch (DecryptException) { throw ValidationException::withMessages(['employee_code_prefix' => 'کد پرسنلی معتبر نیست؛ صفحه را تازه‌سازی کنید.']); }
        abort_unless(preg_match('/^\\d{5}$/', $employeeCodeNumber), Response::HTTP_UNPROCESSABLE_ENTITY, 'بخش عددی کد پرسنلی معتبر نیست.');
        $employeeCode = $employeeCodePrefix.'-'.$employeeCodeNumber;
        if (User::withTrashed()->where('employee_code', $employeeCode)->exists()) throw ValidationException::withMessages(['employee_code_prefix' => 'این کد پرسنلی قبلاً ثبت شده است.']);
        $roleIds = $this->canManageRoles($actor) ? ($data['role_ids'] ?? []) : [];
        $targetAgencyId = $this->canAssignAgency($actor) ? ($data['agency_id'] ?? null) : $actor->agency_id;
        unset($data['role_ids'], $data['permission_ids'], $data['employee_code_prefix'], $data['employee_code_token'], $data['password'], $data['password_confirmation']);
        $data['employee_code'] = $employeeCode;
        $this->validateTargetAgencyScope($actor, $targetAgencyId);
        $this->validateRoleScope($actor, $roleIds, $targetAgencyId);

        $data['agency_id'] = $targetAgencyId;
        $data['manager_id'] = null; // reporting/authority comes from role assignments, not a manually selected person
        $data['user_type'] = 'employee'; // retained for compatibility; actual authorization is role-based
        $data['employee_code'] = $employeeCode;
        // Until activation, keep an unguessable password that is never emailed.
        $data['password'] = Hash::make(Str::random(64));
        $data['email_verified_at'] = null;
        $data['status'] = $this->canActivate($actor) ? $data['status'] : 'inactive';

        $createdUser = DB::transaction(function () use ($data, $roleIds, $actor) {
            $user = User::create($data);
            $user->forceFill(['must_change_password' => true])->save();
            if ($this->canManageRoles($actor)) $user->roles()->sync($roleIds);
            return $user;
        });
        $mailFailed = false;
        try {
            $createdUser->sendEmailVerificationNotification();
        } catch (\Throwable $exception) {
            $mailFailed = true;
            Log::warning('User activation email could not be sent.', ['user_id' => $createdUser->id, 'exception' => $exception->getMessage()]);
        }
        AuditLogger::record($actor, 'user.created', 'user', $createdUser->id, 'کاربر جدید ایجاد شد.', null, ['name' => $createdUser->name, 'last_name' => $createdUser->last_name, 'email' => $createdUser->email, 'employee_code' => $createdUser->employee_code, 'agency_id' => $createdUser->agency_id, 'role_ids' => $roleIds]);

        $mailNotice = $mailFailed
            ? 'ارسال یکی از ایمیل‌ها ناموفق بود؛ تنظیمات SMTP و گزارش Laravel را بررسی کنید.'
            : (app()->environment('local') ? 'لینک فعال‌سازی در صندوق آزمایشی Mailpit قابل مشاهده است.' : 'ایمیل فعال‌سازی و تعیین رمز ارسال شد.');
        return redirect()->route('users.index')
            ->with('success', 'کاربر ایجاد شد؛ وضعیت ارسال ایمیل در پیام زیر آمده است.')
            ->with('mail_notice', $mailNotice);
    }

    public function edit(User $user): InertiaResponse
    {
        $actor = request()->user();
        abort_unless($actor->user_type === 'admin' || $actor->canManageUserWithPermission('users.edit', $user) || $actor->canManageUserWithPermission('users.manage_roles', $user), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);
        $canManageRoles = $this->canManageRoles($actor);
        $employeeCodeParts = explode('-', (string) $user->employee_code, 2);
        $hasCodeSuffix = count($employeeCodeParts) === 2 && $employeeCodeParts[1] !== '';
        $employeeCodeNumber = $hasCodeSuffix ? $employeeCodeParts[1] : $this->newEmployeeCodeNumber();

        return Inertia::render('Users/Form', [
            'mode' => 'edit',
            'employeeCodeNumber' => $employeeCodeNumber,
            'employeeCodeToken' => $hasCodeSuffix ? null : Crypt::encryptString($employeeCodeNumber),
            'user' => $user->only('id', 'public_id', 'agency_id', 'name', 'last_name', 'email', 'employee_code', 'phone', 'status'),
            'roles' => $canManageRoles ? $this->roleOptions($actor) : [],
            'agencies' => $this->agencyOptions($actor),
            'actorAgencyId' => $actor->agency_id,
            'canAssignAgency' => $this->canAssignAgency($actor),
            'selectedRoleIds' => $canManageRoles ? $user->roles()->pluck('roles.id')->all() : [],
            'canManageRoles' => $canManageRoles,
            'canEditUser' => $actor->user_type === 'admin' || $actor->canManageUserWithPermission('users.edit', $user),
            'canActivate' => $this->canActivate($actor),
            'canResetPassword' => $this->canResetPassword($actor),
        ]);
    }

    public function update(UserUpdateRequest $request, User $user)
    {
        $actor = $request->user();
        abort_unless($actor->user_type === 'admin' || $actor->canManageUserWithPermission('users.edit', $user) || $actor->canManageUserWithPermission('users.manage_roles', $user), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);

        $oldValues = $user->only('name', 'last_name', 'email', 'employee_code', 'phone', 'status');
        $oldValues['agency_id'] = $user->agency_id;
        $oldValues['role_ids'] = $user->roles()->pluck('roles.id')->all();
        $data = $request->validated();
        $roleIds = $this->canManageRoles($actor) ? ($data['role_ids'] ?? []) : null;
        $targetAgencyId = $actor->user_type === 'admin' ? ($data['agency_id'] ?? $user->agency_id) : ($actor->agency_id !== null ? $actor->agency_id : ($this->canAssignAgency($actor) ? ($data['agency_id'] ?? $user->agency_id) : $user->agency_id));
        unset($data['role_ids'], $data['permission_ids'], $data['employee_code'], $data['user_type'], $data['manager_id'], $data['employee_code_prefix'], $data['employee_code_token']);
        if ($actor->user_type === 'admin' || $this->canAssignAgency($actor)) $data['agency_id'] = $targetAgencyId; else unset($data['agency_id']);
        if ($actor->user_type === 'admin' || $actor->canManageUserWithPermission('users.edit', $user)) {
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
        $this->validateTargetAgencyScope($actor, $targetAgencyId);
        $this->validateRoleScope($actor, $roleIds ?? [], $targetAgencyId);
        if (! $this->canActivate($actor) || ! $actor->canManageUserWithPermission('users.activate', $user)) unset($data['status']);
        if ($actor->user_type !== 'admin' && ! $actor->canManageUserWithPermission('users.edit', $user)) {
            $data = [];
        }
        if (! $this->canResetPassword($actor) || ! $actor->canManageUserWithPermission('users.reset_password', $user) || empty($data['password'])) unset($data['password']);
        else $data['password'] = Hash::make($data['password']);

        DB::transaction(function () use ($user, $data, $roleIds) {
            $user->fill($data)->save();
            if ($roleIds !== null) $user->roles()->sync($roleIds);
        });
        $updatedUser = $user->fresh();
        $newValues = $updatedUser->only('name', 'last_name', 'email', 'employee_code', 'phone', 'status');
        $newValues['agency_id'] = $updatedUser->agency_id;
        $newValues['role_ids'] = $updatedUser->roles()->pluck('roles.id')->all();
        AuditLogger::record($actor, 'user.updated', 'user', $user->id, 'اطلاعات یا دسترسی‌های کاربر ویرایش شد.', $oldValues, $newValues);

        return redirect()->route('users.index')->with('success', 'تغییرات کاربر با موفقیت ذخیره شد.');
    }

    public function destroy(User $user)
    {
        $actor = request()->user();
        abort_unless($actor->user_type === 'admin' || $actor->canManageUserWithPermission('users.delete', $user), Response::HTTP_FORBIDDEN);
        $this->assertInScope($actor, $user);
        abort_if($actor->id === $user->id, Response::HTTP_FORBIDDEN, 'حساب خودتان قابل حذف نیست.');
        abort_if($user->user_type === 'admin', Response::HTTP_FORBIDDEN, 'حساب مدیر ارشد قابل حذف نیست.');

        $oldValues = $user->only('name', 'last_name', 'email', 'employee_code', 'status');
        $user->delete();
        AuditLogger::record($actor, 'user.deleted', 'user', $user->id, 'کاربر حذف نرم شد.', $oldValues, null);

        return redirect()->route('users.index')->with('success', 'کاربر با موفقیت حذف شد.');
    }

    private function canCreateUsers(User $actor): bool
    {
        if ($actor->user_type === 'admin') return true;
        return in_array($actor->permissionScope('users.create'), ['agency', 'company'], true);
    }

    private function canAssignAgency(User $actor): bool
    {
        if ($actor->user_type === 'admin') return true;
        return $actor->agency_id === null
            && $actor->permissionScopeForAny(['users.create', 'users.edit', 'users.manage_roles']) === 'company';
    }

    private function agencyOptions(User $actor)
    {
        if ($actor->user_type === 'admin') {
            return Agency::query()->whereIn('status', ['draft', 'active'])->orderBy('name')->get(['id', 'name', 'code']);
        }
        if (! $this->canAssignAgency($actor)) return [];
        return Agency::query()->where('company_id', $actor->companyId())->whereIn('status', ['draft', 'active'])
            ->orderBy('name')->get(['id', 'name', 'code']);
    }

    private function validateTargetAgencyScope(User $actor, ?string $targetAgencyId): void
    {
        if ($actor->user_type === 'admin') return;
        if ($actor->agency_id !== null) {
            abort_unless((string) $targetAgencyId === (string) $actor->agency_id, Response::HTTP_UNPROCESSABLE_ENTITY, 'کاربر باید در همان نمایندگی ایجاد یا نگهداری شود.');
            return;
        }
        abort_unless($targetAgencyId === null || Agency::query()->whereKey($targetAgencyId)->where('company_id', $actor->companyId())->exists(), Response::HTTP_UNPROCESSABLE_ENTITY, 'نمایندگی انتخاب‌شده متعلق به شرکت شما نیست.');
    }

    private function newEmployeeCodeNumber(): string
    {
        do { $number = str_pad((string) random_int(1, 99999), 5, '0', STR_PAD_LEFT); }
        while (User::withTrashed()->where('employee_code', 'like', '%-'.$number)->exists());
        return $number;
    }

    private function canManageRoles(User $actor): bool
    {
        return $actor->user_type === 'admin' || $actor->permissionScope('users.manage_roles') !== null;
    }

    private function roleOptions(User $actor)
    {
        $query = Role::query()->whereIn('scope', ['company', 'agency'])->with(['permissions:id,slug', 'parent']);
        if ($actor->user_type === 'admin') {
            $roles = $query->orderBy('name')->get();
        } else {
            if ($actor->agency_id !== null) {
                $query->where('scope', 'agency')->where('agency_id', $actor->agency_id);
            } else {
                $agencyIds = Agency::query()->where('company_id', $actor->companyId())->pluck('id');
                $query->where(fn ($scope) => $scope->where(fn ($company) => $company->where('scope', 'company')->whereNull('agency_id'))
                    ->orWhere(fn ($agency) => $agency->where('scope', 'agency')->whereIn('agency_id', $agencyIds)));
            }
            $allowedIds = Permission::query()->whereIn('slug', $this->effectivePermissionSlugs($actor))->pluck('id')->all();
            $roles = $query->orderBy('name')->get()->filter(fn (Role $role) => collect($role->effectivePermissionIds())->every(fn ($id) => in_array($id, $allowedIds, true)))->values();
        }

        return $roles->map(fn (Role $role) => [
            'id' => $role->id, 'name' => $role->name, 'slug' => $role->slug,
            'scope' => $role->scope, 'scope_key' => $role->scope_key, 'agency_id' => $role->agency_id,
            'effective_permission_ids' => $role->effectivePermissionIds(),
        ]);
    }

    private function validateRoleScope(User $actor, array $roleIds, ?string $targetAgencyId): void
    {
        if (! $roleIds) return;
        $query = Role::query()->whereIn('id', $roleIds)->whereIn('scope', ['company', 'agency']);
        if ($targetAgencyId === null) $query->where('scope', 'company')->whereNull('agency_id');
        else $query->where('scope', 'agency')->where('agency_id', $targetAgencyId);

        $roles = $query->get();
        abort_unless($roles->count() === count(array_unique($roleIds)), Response::HTTP_UNPROCESSABLE_ENTITY, 'نقش‌ها باید فقط از شرکت یا همان نمایندگی کاربر انتخاب شوند.');

        if ($actor->user_type !== 'admin') {
            if ($actor->agency_id !== null) {
                abort_unless($targetAgencyId === $actor->agency_id, Response::HTTP_UNPROCESSABLE_ENTITY, 'تخصیص کاربر خارج از نمایندگی خودتان مجاز نیست.');
            } else {
                abort_unless($targetAgencyId === null || Agency::query()->whereKey($targetAgencyId)->where('company_id', $actor->companyId())->exists(), Response::HTTP_UNPROCESSABLE_ENTITY, 'نمایندگی انتخاب‌شده متعلق به شرکت شما نیست.');
            }
            $allowedIds = Permission::query()->whereIn('slug', $this->effectivePermissionSlugs($actor))->pluck('id')->all();
            $safe = $roles->every(fn (Role $role) => collect($role->effectivePermissionIds())->every(fn ($id) => in_array($id, $allowedIds, true)));
            abort_unless($safe, Response::HTTP_UNPROCESSABLE_ENTITY, 'نقش انتخاب‌شده دارای دسترسی بالاتر از سطح مجاز شماست.');
        }
    }

    private function effectivePermissionSlugs(User $actor)
    {
        $direct = $actor->permissions()->pluck('slug');
        $rolePermissionIds = $actor->roles()->get()->flatMap(fn (Role $role) => $role->effectivePermissionIds())->unique()->values();
        $fromRoles = Permission::query()->whereIn('id', $rolePermissionIds)->pluck('slug');
        return $direct->merge($fromRoles)->unique()->values();
    }

    private function canActivate(User $actor): bool
    {
        return $actor->user_type === 'admin' || $actor->permissionScope('users.activate') !== null;
    }

    private function canResetPassword(User $actor): bool
    {
        return $actor->user_type === 'admin' || $actor->permissionScope('users.reset_password') !== null;
    }

    private function assertInScope(User $actor, User $target): void
    {
        if ($actor->user_type === 'admin') return;
        $maximumScope = $actor->agency_id !== null ? 'agency' : 'company';
        abort_unless($actor->userIsWithinScope($target, $maximumScope), Response::HTTP_NOT_FOUND);
    }
}

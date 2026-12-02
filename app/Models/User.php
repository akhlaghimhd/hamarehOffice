<?php

namespace App\Models;

use App\Notifications\AccountActivationNotification;
use App\Support\PermissionScope;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

class User extends Authenticatable implements MustVerifyEmailContract
{
    use HasFactory, HasUuids, Notifiable, SoftDeletes, MustVerifyEmailTrait;

    protected $fillable = [
        'agency_id', 'manager_id', 'name', 'last_name', 'employee_code',
        'phone', 'avatar_path', 'user_type', 'status', 'email', 'password',
    ];

    protected $hidden = ['password', 'remember_token'];

    protected static function booted(): void
    {
        static::creating(function (self $user) {
            if (! $user->public_id) $user->public_id = Str::random(16);
        });
        static::created(fn (self $user) => $user->syncPrimaryMembership());
        static::updated(function (self $user) {
            if ($user->wasChanged('agency_id')) $user->syncPrimaryMembership();
        });
    }

    private function syncPrimaryMembership(): void
    {
        $defaultCompany = Company::query()->where('code', 'HAMAREH')->first();
        if (! $defaultCompany) return;

        $agency = $this->agency_id ? Agency::query()->find($this->agency_id) : null;
        $companyId = $agency?->company_id ?? $defaultCompany->id;
        $current = Membership::query()->where('user_id', $this->id)->where('status', 'active')->where('is_primary', true)->first();

        if ($current && (string) $current->company_id === (string) $companyId && (string) $current->agency_id === (string) ($agency?->id)) return;
        if ($current) $current->forceFill(['status' => 'inactive', 'ended_at' => now()])->save();

        Membership::query()->create([
            'user_id' => $this->id,
            'company_id' => $companyId,
            'agency_id' => $agency?->id,
            'is_primary' => true,
            'status' => 'active',
            'started_at' => now(),
        ]);
    }

    public function sendEmailVerificationNotification(): void
    {
        $this->notify(new AccountActivationNotification());
    }

    public function getRouteKeyName(): string
    {
        return 'public_id';
    }

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'must_change_password' => 'boolean',
            'password' => 'hashed',
        ];
    }

    public function manager(): BelongsTo
    {
        return $this->belongsTo(self::class, 'manager_id');
    }

    public function subordinates(): HasMany
    {
        return $this->hasMany(self::class, 'manager_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(Membership::class);
    }

    public function activeMembership(): HasOne
    {
        return $this->hasOne(Membership::class)->where('status', 'active')->where('is_primary', true);
    }

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class)->withTimestamps();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class)->withTimestamps();
    }

    public function hasPermission(string $permission): bool
    {
        $permissionRecord = Permission::query()->where('slug', $permission)->first();
        if (! $permissionRecord || ! $this->permissionModuleEnabled($permissionRecord->module, $permissionRecord->slug)) return false;
        if ($this->permissions()->where('permissions.id', $permissionRecord->id)->exists()) return true;

        return $this->roles()->get()->contains(fn (Role $role) => in_array($permissionRecord->id, $role->effectivePermissionIds(), true));
    }

    public function permissionScope(string $permission): ?string
    {
        if ($this->user_type === 'admin') return PermissionScope::SYSTEM;

        $permissionRecord = Permission::query()->where('slug', $permission)->first();
        if (! $permissionRecord || ! $this->permissionModuleEnabled($permissionRecord->module, $permissionRecord->slug)) return null;
        $permissionId = $permissionRecord->id;

        $scopes = [];
        // Legacy direct grants are temporarily constrained to the user's own organization.
        if ($this->permissions()->where('permissions.id', $permissionId)->exists()) {
            $scopes[] = PermissionScope::SELF;
        }

        foreach ($this->roles()->get() as $role) {
            $scope = $role->effectivePermissionScope($permissionId);
            if ($scope) $scopes[] = $scope;
        }

        if (! $scopes) return null;
        $widest = collect($scopes)->sortBy(fn (string $scope) => PermissionScope::rank($scope))->last();

        // Organization membership is an absolute ceiling, regardless of role grants.
        $ceiling = $this->agency_id ? PermissionScope::AGENCY : PermissionScope::COMPANY;
        return PermissionScope::rank($widest) <= PermissionScope::rank($ceiling) ? $widest : $ceiling;
    }

    private function permissionModuleEnabled(string $permissionModule, string $permissionSlug): bool
    {
        if ($this->agency_id === null) return true;

        $moduleSlug = match ($permissionModule) {
            'customers', 'quotations', 'orders', 'invoices', 'sales' => 'sales',
            'opportunities', 'activities', 'marketing' => 'marketing',
            'warehouses', 'inventory' => 'inventory',
            'production' => 'production',
            'procurement' => 'procurement',
            'quality' => 'quality',
            'finance' => 'finance',
            'products' => 'products',
            'documents' => 'documents',
            'tasks' => 'tasks',
            default => null,
        };

        if ($moduleSlug === null) return true;
        $agency = Agency::query()->find($this->agency_id);
        if ($agency === null || ! $agency->enabledModules()->where('platform_modules.slug', $moduleSlug)->exists()) return false;
        $entitlement = AgencyModuleEntitlement::query()->where('agency_id', $agency->id)
            ->whereHas('module', fn (Builder $query) => $query->where('slug', $moduleSlug))
            ->where('is_entitled', true)
            ->where(fn (Builder $date) => $date->whereNull('starts_at')->orWhereDate('starts_at', '<=', now()->toDateString()))
            ->where(fn (Builder $date) => $date->whereNull('ends_at')->orWhereDate('ends_at', '>=', now()->toDateString()))
            ->first();
        if ($entitlement === null) return false;
        $allowedCapabilities = $entitlement->capabilities ?? [];
        return $allowedCapabilities === null || in_array($permissionSlug, $allowedCapabilities, true);
    }

    public function permissionScopeForAny(array $permissions): ?string
    {
        $scopes = collect($permissions)->map(fn (string $permission) => $this->permissionScope($permission))->filter()->values();
        return $scopes->sortBy(fn (string $scope) => PermissionScope::rank($scope))->last();
    }

    public function canManageUserWithPermission(string $permission, User $target): bool
    {
        if ($this->user_type === 'admin') return true;
        $scope = $this->permissionScope($permission);
        return $scope !== null && $this->userIsWithinScope($target, $scope);
    }

    public function userIsWithinScope(User $target, string $scope): bool
    {
        if ($this->user_type === 'admin') return true;

        return match ($scope) {
            PermissionScope::SELF => (string) $target->id === (string) $this->id,
            PermissionScope::UNIT => $this->unitMembershipId() !== null
                && (string) $target->activeMembership?->organizational_unit_id === (string) $this->unitMembershipId(),
            PermissionScope::AGENCY => $this->agency_id !== null
                ? (string) $target->agency_id === (string) $this->agency_id
                : (string) $target->id === (string) $this->id,
            PermissionScope::COMPANY => $this->agency_id === null
                && (string) $this->companyId() === (string) $target->companyId(),
            default => false,
        };
    }

    public function applyUserScope(Builder $query, string $scope): Builder
    {
        if ($this->user_type === 'admin' || $scope === PermissionScope::SYSTEM) return $query;

        return match ($scope) {
            PermissionScope::SELF => $query->where('users.id', $this->id),
            PermissionScope::UNIT => $query->whereHas('activeMembership', fn (Builder $membership) => $membership->where('organizational_unit_id', $this->unitMembershipId())),
            PermissionScope::AGENCY => $this->agency_id !== null
                ? $query->where('users.agency_id', $this->agency_id)
                : $query->where('users.id', $this->id),
            PermissionScope::COMPANY => $this->agency_id !== null
                ? $query->where('users.agency_id', $this->agency_id)
                : $query->where(function (Builder $companyQuery) {
                    $companyQuery->whereHas('activeMembership', fn (Builder $membership) => $membership->where('company_id', $this->companyId()))
                        ->orWhere(function (Builder $legacy) {
                            $legacy->whereNull('users.agency_id')->whereDoesntHave('activeMembership');
                        });
                }),
            default => $query->whereRaw('1 = 0'),
        };
    }

    private function unitMembershipId(): ?string
    {
        return $this->activeMembership?->organizational_unit_id;
    }

    public function companyId(): ?string
    {
        $membershipCompany = $this->activeMembership?->company_id;
        if ($membershipCompany) return $membershipCompany;

        if ($this->agency_id) return Agency::query()->whereKey($this->agency_id)->value('company_id');
        return Company::query()->where('code', 'HAMAREH')->value('id');
    }
}

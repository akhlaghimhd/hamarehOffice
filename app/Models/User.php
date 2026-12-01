<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Contracts\Auth\MustVerifyEmail as MustVerifyEmailContract;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Support\Str;
use App\Notifications\AccountActivationNotification;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use App\Models\Agency;
use App\Models\Company;
use App\Models\Membership;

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
            if (! $user->public_id) {
                $user->public_id = Str::random(16);
            }
        });
        static::created(fn (self $user) => $user->syncPrimaryMembership());
        static::updated(function (self $user) {
            if ($user->wasChanged('agency_id')) $user->syncPrimaryMembership();
        });
    }

    private function syncPrimaryMembership(): void
    {
        $company = Company::query()->where('code', 'HAMAREH')->first();
        if (! $company) return;

        $agency = $this->agency_id ? Agency::query()->find($this->agency_id) : null;
        $companyId = $agency?->company_id ?? $company->id;
        $current = Membership::query()->where('user_id', $this->id)->where('status', 'active')->where('is_primary', true)->first();

        if ($current && $current->company_id === $companyId && $current->agency_id === $agency?->id) return;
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

    public function subordinates()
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
        if ($this->permissions()->where('slug', $permission)->exists()) return true;
        $permissionId = Permission::query()->where('slug', $permission)->value('id');
        if (! $permissionId) return false;

        return $this->roles()->get()->contains(fn (Role $role) => in_array($permissionId, $role->effectivePermissionIds(), true));
    }
}

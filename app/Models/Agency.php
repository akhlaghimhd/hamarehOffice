<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Builder;

class Agency extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'company_id', 'name', 'code', 'status', 'legal_name', 'contact_name',
        'phone', 'email', 'address', 'region', 'territory', 'activity_domains', 'manager_user_id',
    ];

    protected function casts(): array
    {
        return ['territory' => 'array', 'activity_domains' => 'array'];
    }

    public function company(): BelongsTo { return $this->belongsTo(Company::class); }
    public function manager(): BelongsTo { return $this->belongsTo(User::class, 'manager_user_id'); }
    public function users(): HasMany { return $this->hasMany(User::class, 'agency_id'); }
    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(PlatformModule::class, 'agency_modules', 'agency_id', 'module_id')
            ->withPivot('is_enabled')->withTimestamps();
    }
    public function enabledModules(): BelongsToMany
    {
        $query = $this->modules()->wherePivot('is_enabled', true)->where('platform_modules.is_active', true);
        if ($this->status !== 'active') return $query->whereRaw('1 = 0');
        return $query->whereHas('agencyEntitlements', fn (Builder $query) => $query->where('agency_module_entitlements.agency_id', $this->id)
                ->where('is_entitled', true)
                ->where(fn (Builder $date) => $date->whereNull('starts_at')->orWhereDate('starts_at', '<=', now()->toDateString()))
                ->where(fn (Builder $date) => $date->whereNull('ends_at')->orWhereDate('ends_at', '>=', now()->toDateString())));
    }
    public function entitlements(): HasMany { return $this->hasMany(AgencyModuleEntitlement::class); }
    public function roles(): HasMany { return $this->hasMany(Role::class); }
    public function contracts(): HasMany { return $this->hasMany(AgencyContract::class)->latest('version'); }
    public function currentContract(): HasMany
    {
        return $this->hasMany(AgencyContract::class)->where('status', 'active')->latest('version');
    }
    public function financialEntries(): HasMany { return $this->hasMany(AgencyFinancialEntry::class); }
    public function activities(): HasMany { return $this->hasMany(AgencyActivityRecord::class); }
    public function referrals(): HasMany { return $this->hasMany(AgencyReferral::class); }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Agency extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = ['company_id', 'name', 'code', 'status'];

    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(PlatformModule::class, 'agency_modules', 'agency_id', 'module_id')
            ->withPivot('is_enabled')->withTimestamps();
    }

    public function enabledModules(): BelongsToMany
    {
        return $this->modules()->wherePivot('is_enabled', true)->where('platform_modules.is_active', true);
    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }
}

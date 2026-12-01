<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Agency extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = ['company_id', 'name', 'code', 'status'];\n\n    public function company(): BelongsTo\n    {\n        return $this->belongsTo(Company::class);\n    }\n\n    public function modules(): BelongsToMany\n    {\n        return $this->belongsToMany(PlatformModule::class, 'agency_modules')\n            ->withPivot('is_enabled')->withTimestamps();\n    }\n\n    public function enabledModules(): BelongsToMany\n    {\n        return $this->modules()->wherePivot('is_enabled', true)->where('platform_modules.is_active', true);\n    }

    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlatformModule extends Model
{
    use HasUuids;

    protected $fillable = ['slug', 'name', 'description', 'is_core', 'is_active', 'sort_order', 'dependencies'];

    protected function casts(): array
    {
        return ['is_core' => 'boolean', 'is_active' => 'boolean', 'dependencies' => 'array'];
    }

    public function agencyEntitlements(): HasMany { return $this->hasMany(AgencyModuleEntitlement::class, 'module_id'); }

    public function agencies(): BelongsToMany
    {
        return $this->belongsToMany(Agency::class, 'agency_modules', 'module_id', 'agency_id')
            ->withPivot('is_enabled')->withTimestamps();
    }
}

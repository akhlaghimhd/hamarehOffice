<?php

namespace App\Models;

use App\Support\PermissionScope;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Role extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = ['agency_id', 'scope', 'scope_key', 'parent_id', 'name', 'slug', 'description', 'is_system'];

    protected function casts(): array
    {
        return ['is_system' => 'boolean'];
    }

    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class)->withPivot('scope')->withTimestamps();
    }

    public function deniedPermissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class, 'role_permission_denials')->withTimestamps();
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('name');
    }

    public function effectivePermissionIds(array $visited = []): array
    {
        if (isset($visited[$this->id])) return [];
        $visited[$this->id] = true;

        $inherited = $this->parent ? $this->parent->effectivePermissionIds($visited) : [];
        $granted = $this->permissions()->pluck('permissions.id')->all();
        $denied = $this->deniedPermissions()->pluck('permissions.id')->all();

        return array_values(array_diff(array_unique(array_merge($inherited, $granted)), $denied));
    }

    public function effectivePermissionScope(string $permissionId, array $visited = []): ?string
    {
        if (isset($visited[$this->id])) return null;
        $visited[$this->id] = true;

        if ($this->deniedPermissions()->where('permissions.id', $permissionId)->exists()) return null;

        $direct = $this->permissions()->where('permissions.id', $permissionId)->value('permission_role.scope');
        $inherited = $this->parent?->effectivePermissionScope($permissionId, $visited);
        $scope = $direct ?: $inherited;
        if (! $scope) return null;

        // A child role can narrow an inherited permission, never broaden it.
        if ($direct && $inherited) {
            $scope = PermissionScope::rank($direct) <= PermissionScope::rank($inherited) ? $direct : $inherited;
        }

        $ceiling = PermissionScope::maximumForRole($this->scope, $this->agency_id);
        return PermissionScope::rank($scope) <= PermissionScope::rank($ceiling) ? $scope : $ceiling;
    }

    public function effectivePermissionScopes(): array
    {
        $result = [];
        foreach ($this->effectivePermissionIds() as $permissionId) {
            $scope = $this->effectivePermissionScope($permissionId);
            if ($scope) $result[$permissionId] = $scope;
        }
        return $result;
    }

    public static function scopeKey(string $scope, ?string $agencyId = null): string
    {
        return match ($scope) {
            'agency' => 'agency:'.($agencyId ?? ''),
            'agency_template' => 'agency-template',
            default => 'company',
        };
    }
}

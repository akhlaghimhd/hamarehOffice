<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencyModuleEntitlement extends Model
{
    use HasUuids;

    protected $fillable = ['agency_id', 'module_id', 'contract_id', 'is_entitled', 'capabilities', 'limits', 'starts_at', 'ends_at'];

    protected function casts(): array
    {
        return ['is_entitled' => 'boolean', 'capabilities' => 'array', 'limits' => 'array', 'starts_at' => 'date', 'ends_at' => 'date'];
    }

    public function agency(): BelongsTo { return $this->belongsTo(Agency::class); }
    public function module(): BelongsTo { return $this->belongsTo(PlatformModule::class, 'module_id'); }
    public function contract(): BelongsTo { return $this->belongsTo(AgencyContract::class, 'contract_id'); }
}
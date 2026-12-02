<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencyActivityRecord extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'agency_id', 'recorded_by', 'activity_type', 'title', 'description',
        'occurred_at', 'status', 'reference', 'related_type', 'related_id',
    ];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function agency(): BelongsTo { return $this->belongsTo(Agency::class); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
}

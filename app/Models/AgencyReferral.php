<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencyReferral extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'agency_id', 'direction', 'submitted_by', 'assigned_to', 'responded_by', 'referral_type', 'title',
        'description', 'status', 'priority', 'due_at', 'company_response', 'agency_response', 'responded_at',
        'shared_data', 'attachments', 'closed_at',
    ];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'responded_at' => 'datetime', 'closed_at' => 'datetime', 'shared_data' => 'array', 'attachments' => 'array'];
    }

    public function agency(): BelongsTo { return $this->belongsTo(Agency::class); }
    public function submitter(): BelongsTo { return $this->belongsTo(User::class, 'submitted_by'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }
    public function responder(): BelongsTo { return $this->belongsTo(User::class, 'responded_by'); }
}
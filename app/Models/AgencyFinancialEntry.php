<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencyFinancialEntry extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'agency_id', 'contract_id', 'recorded_by', 'entry_type', 'direction',
        'amount', 'currency', 'occurred_at', 'reference', 'description',
        'status', 'related_type', 'related_id', 'reversal_of_id',
    ];

    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'occurred_at' => 'date'];
    }

    public function agency(): BelongsTo { return $this->belongsTo(Agency::class); }
    public function contract(): BelongsTo { return $this->belongsTo(AgencyContract::class, 'contract_id'); }
    public function recorder(): BelongsTo { return $this->belongsTo(User::class, 'recorded_by'); }
    public function reversalOf(): BelongsTo { return $this->belongsTo(self::class, 'reversal_of_id'); }
}
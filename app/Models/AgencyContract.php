<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AgencyContract extends Model
{
    use HasUuids, SoftDeletes;

    protected $fillable = [
        'agency_id', 'contract_number', 'version', 'cooperation_model', 'status',
        'starts_at', 'ends_at', 'signed_at', 'commission_rate', 'fixed_fee',
        'reseller_margin_rate', 'settlement_period_days', 'credit_unlimited',
        'credit_limit', 'order_limit_unlimited', 'order_limit_amount',
        'order_limit_quantity', 'discount_limit_percent', 'territory_exclusive',
        'territory', 'activity_domains', 'contract_file_path', 'terms', 'notes', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date', 'ends_at' => 'date', 'signed_at' => 'date',
            'commission_rate' => 'decimal:4', 'fixed_fee' => 'decimal:2',
            'reseller_margin_rate' => 'decimal:4', 'credit_limit' => 'decimal:2',
            'order_limit_amount' => 'decimal:2', 'discount_limit_percent' => 'decimal:4',
            'credit_unlimited' => 'boolean', 'order_limit_unlimited' => 'boolean',
            'territory_exclusive' => 'boolean', 'territory' => 'array', 'activity_domains' => 'array',
        ];
    }

    public function agency(): BelongsTo { return $this->belongsTo(Agency::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
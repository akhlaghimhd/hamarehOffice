<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LoginHistory extends Model
{
    use HasUuids;

    public $timestamps = false;

    protected $fillable = ['user_id', 'email', 'status', 'session_hash', 'ip_address', 'user_agent', 'attempted_at', 'logged_out_at'];

    protected function casts(): array
    {
        return ['attempted_at' => 'datetime', 'logged_out_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

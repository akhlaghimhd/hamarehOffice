<?php

namespace App\Support;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AuditLogger
{
    public static function record(?User $actor, string $action, string $subjectType, ?string $subjectId, string $description, ?array $oldValues = null, ?array $newValues = null): void
    {
        $request = app(Request::class);
        $safe = static function (?array $values): ?array {
            if ($values === null) return null;
            foreach (['password', 'password_confirmation', 'employee_code_token', 'remember_token', '_token'] as $sensitive) {
                unset($values[$sensitive]);
            }
            return $values;
        };

        $agencyId = $actor?->agency_id;
        if ($actor?->user_type === 'admin' && $subjectId) {
            $agencyId = match ($subjectType) {
                'user' => DB::table('users')->where('id', $subjectId)->value('agency_id'),
                'role' => DB::table('roles')->where('id', $subjectId)->value('agency_id'),
                'agency' => $subjectId,
                default => null,
            };
        }

        AuditLog::create([
            'actor_id' => $actor?->id,
            'agency_id' => $agencyId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'description' => $description,
            'old_values' => $safe($oldValues),
            'new_values' => $safe($newValues),
            'ip_address' => $request->ip(),
            'user_agent' => mb_substr((string) $request->userAgent(), 0, 2000),
            'created_at' => now(),
        ]);
    }
}

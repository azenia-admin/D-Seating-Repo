<?php

namespace App\Services;

use App\Models\AuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    /**
     * @param array<string, mixed>|null $old
     * @param array<string, mixed>|null $new
     */
    public function log(?string $eventId, string $eventName, string $auditableType, string $auditableId, ?array $old, ?array $new, ?Request $request = null): void
    {
        try {
            $auditableType = class_exists($auditableType) ? $auditableType : trim($auditableType);
            AuditLog::create([
                'user_id' => Auth::id(),
                'event_id' => $eventId,
                'auditable_type' => $auditableType,
                'auditable_id' => $auditableId,
                'event_name' => $eventName,
                'old_values' => $old,
                'new_values' => $new,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent(),
                'created_at' => Carbon::now(),
            ]);
        } catch (\Throwable $e) {
            // Best-effort: never break the business action due to audit logging.
            report($e);
        }
    }
}


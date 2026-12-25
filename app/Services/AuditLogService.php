<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditLogService
{
    /**
     * Record a sensitive or noteworthy activity in the audit trail.
     *
     * @param  array<string, mixed>  $properties
     */
    public function record(
        string $action,
        ?Model $subject,
        string $description,
        array $properties = [],
        ?int $userId = null,
    ): ActivityLog {
        return ActivityLog::create([
            'user_id' => $userId ?? Auth::id(),
            'action' => $action,
            'subject_type' => $subject ? $subject->getMorphClass() : null,
            'subject_id' => $subject?->getKey(),
            'description' => $description,
            'properties' => ! empty($properties) ? $properties : null,
            'ip_address' => request()?->ip(),
        ]);
    }
}

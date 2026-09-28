<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;

class AuditLogger
{
    public static function log(
        string $action,
        ?Model $subject = null,
        ?Project $project = null,
        ?array $changes = null,
        ?User $user = null,
        ?string $deviceId = null,
    ): AuditLog {
        $user ??= auth()->user();
        $project ??= $subject instanceof Project ? $subject : null;

        return AuditLog::create([
            'user_id' => $user?->id,
            'project_id' => $project?->id ?? ($subject?->project_id ?? null),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'changes' => $changes,
            'ip' => app()->runningInConsole() ? null : request()->ip(),
            'device_id' => $deviceId,
        ]);
    }
}

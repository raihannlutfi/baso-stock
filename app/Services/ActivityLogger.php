<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use App\Support\BranchContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class ActivityLogger
{
    /**
     * @param  array<string, mixed>|null  $properties  nilai lama/baru; jangan pernah menyertakan password
     */
    public static function record(
        string $action,
        string $description,
        ?Model $subject = null,
        ?array $properties = null,
        ?int $branchId = null,
        ?User $actor = null,
    ): ActivityLog {
        $actor ??= Auth::user();

        return ActivityLog::create([
            'user_id' => $actor?->id,
            'branch_id' => $branchId ?? $actor?->branch_id ?? ($actor ? BranchContext::currentId($actor) : null),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'description' => mb_substr($description, 0, 255),
            'properties' => $properties,
            'ip_address' => request()?->ip(),
        ]);
    }
}

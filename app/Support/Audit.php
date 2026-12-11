<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

class Audit
{
    // Record who did what to which record.
    public static function log(string $action, ?Model $subject = null, array|string|null $details = null): void
    {
        AuditLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'details' => is_array($details) ? json_encode($details) : $details,
        ]);
    }
}

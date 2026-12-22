<?php

namespace App\Support;

use App\Models\AdminAuditLog;
use App\Models\AdminUser;
use Illuminate\Database\Eloquent\Model;

/**
 * Record of admin changes and exports: who, what, when.
 * Summaries name records by reference or title, never by guest details.
 */
class Audit
{
    public static function record(string $action, ?Model $subject = null, ?string $summary = null): void
    {
        $request = request();
        $admin = $request->attributes->get('adminUser')
            ?? (auth()->id() ? AdminUser::where('user_id', auth()->id())->first() : null);

        AdminAuditLog::create([
            'admin_user_id' => $admin?->id,
            'admin_email' => $admin?->email,
            'action' => $action,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'summary' => $summary !== null ? mb_substr($summary, 0, 500) : null,
            'ip' => $request->ip(),
        ]);
    }
}

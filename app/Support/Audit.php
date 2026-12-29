<?php

namespace App\Support;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

class Audit
{
    // Nunca vão para o log
    private const SECRET = ['password', 'remember_token', 'updated_at', 'created_at'];

    public static function log(string $event, ?Model $subject = null, ?int $companyId = null, array $changes = [], ?int $userId = null): void
    {
        AuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'company_id' => $companyId,
            'event' => $event,
            'subject_type' => $subject ? class_basename($subject) : null,
            'subject_id' => $subject?->getKey(),
            'changes' => Arr::except($changes, self::SECRET) ?: null,
            'ip' => request()->ip(),
            'user_agent' => mb_substr((string) request()->userAgent(), 0, 255) ?: null,
        ]);
    }
}

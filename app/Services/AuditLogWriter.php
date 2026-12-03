<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class AuditLogWriter
{
    private const GENESIS_HASH = '0000000000000000000000000000000000000000000000000000000000000000';

    public function record(
        User $actor,
        string $action,
        Model $subject,
        ?array $oldValues,
        ?array $newValues,
    ): AuditLog {
        return DB::transaction(function () use ($actor, $action, $subject, $oldValues, $newValues): AuditLog {
            $head = DB::table('audit_log_heads')->where('id', 1)->lockForUpdate()->first();

            if ($head === null) {
                throw new RuntimeException('The audit log chain head is missing.');
            }

            $appKey = config('app.key');

            if (! is_string($appKey) || $appKey === '') {
                throw new RuntimeException('The application key is required to hash audit request metadata.');
            }

            $occurredAt = now('UTC')->format('Y-m-d H:i:s');
            $ipAddress = request()->ip();
            $companyId = $subject->getAttribute('company_id') ?: $actor->company_id;
            $entry = new AuditLog([
                'company_id' => $companyId,
                'occurred_at' => $occurredAt,
                'actor_id' => $actor->getKey(),
                'actor_role' => $actor->getRoleNames()->sort()->implode(','),
                'user_agent' => substr((string) request()->userAgent(), 0, 512) ?: null,
                'action' => $action,
                'subject_type' => $subject->getMorphClass(),
                'subject_id' => (string) $subject->getRouteKey(),
                'old_values' => $oldValues,
                'new_values' => $newValues,
                'ip_hash' => is_string($ipAddress) && $ipAddress !== ''
                    ? hash_hmac('sha256', $ipAddress, $appKey)
                    : null,
                'previous_hash' => $head->last_hash ?: self::GENESIS_HASH,
            ]);

            $entry->row_hash = $entry->calculatedRowHash();
            $entry->save();

            DB::table('audit_log_heads')->where('id', 1)->update([
                'last_log_id' => $entry->getKey(),
                'last_hash' => $entry->row_hash,
            ]);

            return $entry;
        });
    }
}

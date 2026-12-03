<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use LogicException;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'company_id',
        'occurred_at',
        'actor_id',
        'actor_role',
        'user_agent',
        'action',
        'subject_type',
        'subject_id',
        'old_values',
        'new_values',
        'ip_hash',
        'previous_hash',
        'row_hash',
    ];

    protected function casts(): array
    {
        return [
            'occurred_at' => 'immutable_datetime',
            'actor_id' => 'integer',
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function (): never {
            throw new LogicException('Audit log entries are append-only.');
        });

        static::deleting(function (): never {
            throw new LogicException('Audit log entries are append-only.');
        });
    }

    public function calculatedRowHash(): string
    {
        $occurredAt = $this->getRawOriginal('occurred_at') ?? $this->getAttributes()['occurred_at'];
        $timestamp = Carbon::parse((string) $occurredAt, 'UTC')->format('Y-m-d H:i:s');

        $payload = [
            'occurred_at' => $timestamp,
            'actor_id' => $this->actor_id === null ? null : (int) $this->actor_id,
            'actor_role' => $this->actor_role,
            'user_agent' => $this->user_agent,
            'action' => $this->action,
            'subject_type' => $this->subject_type,
            'subject_id' => $this->subject_id,
            'old_values' => $this->old_values,
            'new_values' => $this->new_values,
            'ip_hash' => $this->ip_hash,
            'previous_hash' => $this->previous_hash,
        ];

        if ($this->company_id !== null) {
            $payload['company_id'] = $this->company_id;
        }

        return hash('sha256', $this->previous_hash.self::canonicalJson($payload));
    }

    public static function canonicalJson(array $value): string
    {
        $normalize = static function (mixed $item) use (&$normalize): mixed {
            if (! is_array($item)) {
                return $item;
            }

            if (! array_is_list($item)) {
                ksort($item, SORT_STRING);
            }

            foreach ($item as $key => $nested) {
                $item[$key] = $normalize($nested);
            }

            return $item;
        };

        return json_encode(
            $normalize($value),
            JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );
    }
}

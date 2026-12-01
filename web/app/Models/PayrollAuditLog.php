<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use LogicException;

class PayrollAuditLog extends Model
{
    protected $primaryKey = 'event_id';

    public $incrementing = false;

    protected $keyType = 'string';

    public $timestamps = false;

    protected $fillable = [
        'event_id',
        'occurred_at',
        'actor_id',
        'actor_name',
        'actor_role',
        'action',
        'object_type',
        'object_id',
        'object_context',
        'before',
        'after',
        'result',
        'request_id',
    ];

    protected function casts(): array
    {
        return [
            'object_context' => 'array',
            'before' => 'array',
            'after' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::updating(static function (): never {
            throw new LogicException('Payroll audit records are append-only.');
        });

        static::deleting(static function (): never {
            throw new LogicException('Payroll audit records are append-only.');
        });
    }

    public function toResponseArray(): array
    {
        return [
            'eventId' => $this->event_id,
            'occurredAt' => $this->occurred_at,
            'actor' => [
                'id' => $this->actor_id,
                'name' => $this->actor_name,
                'role' => $this->actor_role,
            ],
            'action' => $this->action,
            'object' => [
                'type' => $this->object_type,
                'id' => $this->object_id,
                'context' => $this->object_context,
            ],
            'before' => $this->before,
            'after' => $this->after,
            'result' => $this->result,
            'requestId' => $this->request_id,
        ];
    }
}

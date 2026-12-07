<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use LogicException;

class PayrollDecision extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'payroll_period_id',
        'keputusan',
        'catatan',
        'actor_id',
        'actor_name',
        'actor_role',
        'request_id',
    ];

    protected static function booted(): void
    {
        static::creating(static function (PayrollDecision $decision): void {
            if (empty($decision->id)) {
                $decision->id = (string) Str::uuid();
            }
        });

        static::updating(static function (): never {
            throw new LogicException('Payroll decisions are append-only.');
        });

        static::deleting(static function (): never {
            throw new LogicException('Payroll decisions are append-only.');
        });
    }

    public function newEloquentBuilder($query): PayrollDecisionBuilder
    {
        return new PayrollDecisionBuilder($query);
    }

    public function payrollPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class);
    }

    public function toResponseArray(): array
    {
        return [
            'decisionId' => (string) $this->id,
            'periodeId' => (string) $this->payroll_period_id,
            'keputusan' => $this->keputusan,
            'catatan' => $this->catatan,
            'diputuskanOleh' => [
                'id' => $this->actor_id,
                'nama' => $this->actor_name,
                'peran' => $this->actor_role,
            ],
            'requestId' => $this->request_id,
            'diputuskanPada' => $this->created_at?->toIso8601String(),
        ];
    }
}

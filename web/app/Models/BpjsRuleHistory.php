<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use LogicException;

class BpjsRuleHistory extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'bpjs_rule_id',
        'tarif_karyawan_lama',
        'tarif_perusahaan_lama',
        'tarif_karyawan_baru',
        'tarif_perusahaan_baru',
        'diubah_oleh',
        'request_id',
    ];

    protected function casts(): array
    {
        return [
            'tarif_karyawan_lama' => 'decimal:2',
            'tarif_perusahaan_lama' => 'decimal:2',
            'tarif_karyawan_baru' => 'decimal:2',
            'tarif_perusahaan_baru' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (BpjsRuleHistory $history): void {
            if (empty($history->id)) {
                $history->id = (string) Str::uuid();
            }
        });

        static::updating(static function (): never {
            throw new LogicException('BPJS rule history records are append-only.');
        });

        static::deleting(static function (): never {
            throw new LogicException('BPJS rule history records are append-only.');
        });
    }

    public function newEloquentBuilder($query): BpjsRuleHistoryBuilder
    {
        return new BpjsRuleHistoryBuilder($query);
    }

    public function bpjsRule(): BelongsTo
    {
        return $this->belongsTo(BpjsRule::class);
    }
}

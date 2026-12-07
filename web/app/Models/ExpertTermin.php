<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class ExpertTermin extends Model
{
    protected $table = 'expert_termins';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'kode_termin',
        'payroll_period_id',
        'expert_id',
        'nama_tenaga_ahli',
        'peran',
        'nomor_kontrak',
        'project_id',
        'nama_proyek',
        'nama_termin',
        'deliverable',
        'nominal',
        'tanggal_jatuh_tempo',
        'tanggal_bayar',
        'status',
        'catatan_verifikasi',
        'verified_by',
        'verified_at',
        'paid_by',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal' => 'decimal:2',
            'tanggal_jatuh_tempo' => 'date:Y-m-d',
            'tanggal_bayar' => 'date:Y-m-d',
            'verified_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function payrollPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class);
    }

    protected static function booted(): void
    {
        static::creating(function (ExpertTermin $termin): void {
            if (empty($termin->id)) {
                $termin->id = (string) Str::uuid();
            }
        });
    }
}

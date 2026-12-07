<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class BpjsRule extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'kode_program',
        'nama_program',
        'tarif_karyawan',
        'tarif_perusahaan',
    ];

    protected function casts(): array
    {
        return [
            'tarif_karyawan' => 'decimal:2',
            'tarif_perusahaan' => 'decimal:2',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (BpjsRule $rule): void {
            if (empty($rule->id)) {
                $rule->id = (string) Str::uuid();
            }
        });
    }

    public function histories(): HasMany
    {
        return $this->hasMany(BpjsRuleHistory::class);
    }

    public function toResponseArray(): array
    {
        return [
            'id' => (string) $this->id,
            'kodeProgram' => $this->kode_program,
            'namaProgram' => $this->nama_program,
            'tarifKaryawan' => (float) $this->tarif_karyawan,
            'tarifPerusahaan' => (float) $this->tarif_perusahaan,
        ];
    }
}

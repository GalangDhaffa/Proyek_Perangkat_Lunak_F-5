<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class PayrollSlipVersion extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'payroll_slip_id',
        'version',
        'status',
        'snapshot_json',
        'alasan_koreksi',
    ];

    protected function casts(): array
    {
        return [
            'version' => 'integer',
            'snapshot_json' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (PayrollSlipVersion $version): void {
            if (empty($version->id)) {
                $version->id = (string) Str::uuid();
            }
        });
    }

    public function payrollSlip(): BelongsTo
    {
        return $this->belongsTo(PayrollSlip::class);
    }
}

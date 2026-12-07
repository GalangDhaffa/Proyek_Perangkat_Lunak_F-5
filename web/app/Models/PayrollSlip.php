<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class PayrollSlip extends Model
{
    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'payroll_period_id',
        'employee_id',
        'current_version',
    ];

    protected function casts(): array
    {
        return [
            'current_version' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(static function (PayrollSlip $slip): void {
            if (empty($slip->id)) {
                $slip->id = (string) Str::uuid();
            }
        });
    }

    public function payrollPeriod(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class);
    }

    public function versions(): HasMany
    {
        return $this->hasMany(PayrollSlipVersion::class);
    }
}

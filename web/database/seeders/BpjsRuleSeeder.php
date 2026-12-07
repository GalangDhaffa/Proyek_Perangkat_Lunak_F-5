<?php

namespace Database\Seeders;

use App\Models\BpjsRule;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class BpjsRuleSeeder extends Seeder
{
    public function run(): void
    {
        $rules = [
            [
                'kode_program' => 'BPJS_KESEHATAN',
                'nama_program' => 'BPJS Kesehatan',
                'tarif_karyawan' => '1.00',
                'tarif_perusahaan' => '4.00',
            ],
            [
                'kode_program' => 'JHT',
                'nama_program' => 'JHT',
                'tarif_karyawan' => '2.00',
                'tarif_perusahaan' => '3.70',
            ],
        ];

        foreach ($rules as $values) {
            $rule = BpjsRule::query()->firstOrNew([
                'kode_program' => $values['kode_program'],
            ]);

            if (! $rule->exists) {
                $rule->id = (string) Str::uuid();
            }

            $rule->fill($values)->save();
        }
    }
}

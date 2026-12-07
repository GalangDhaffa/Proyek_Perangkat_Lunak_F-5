<?php

namespace App\Services;

use App\Models\PayrollComponent;
use UnexpectedValueException;

class PayrollCalculationService
{
    public function calculate(PayrollComponent $component): array
    {
        $incomeComponents = 0;
        $deductionComponents = 0;

        foreach ($this->activeComponents($component) as $item) {
            $amount = $this->amountToCents($item['nominal']);

            if ($item['jenis'] === 'pendapatan') {
                $incomeComponents += $amount;
            } elseif ($item['jenis'] === 'potongan') {
                $deductionComponents += $amount;
            } else {
                throw new UnexpectedValueException('Stored payroll component has an unsupported type.');
            }
        }

        $baseSalary = $this->amountToCents($component->gaji_pokok);
        $bonus = $this->amountToCents($component->bonus);
        $employeeBpjs = $this->amountToCents($component->bpjs_karyawan);
        $employerBpjs = $this->amountToCents($component->bpjs_perusahaan);
        $income = $baseSalary + $incomeComponents + $bonus;
        $netSalary = $income - $deductionComponents - $employeeBpjs;

        return [
            'employeeId' => $component->employee_id,
            'versiKomponen' => $component->versi_komponen,
            'gajiPokok' => $this->centsToAmount($baseSalary),
            'bonus' => $this->centsToAmount($bonus),
            'bpjsKaryawan' => $this->centsToAmount($employeeBpjs),
            'bpjsPerusahaan' => $this->centsToAmount($employerBpjs),
            'komponenPendapatan' => $this->centsToAmount($incomeComponents),
            'komponenPotongan' => $this->centsToAmount($deductionComponents),
            'totalPendapatan' => $this->centsToAmount($income),
            'totalPotongan' => $this->centsToAmount($deductionComponents),
            'totalGajiBersih' => $this->centsToAmount($netSalary),
        ];
    }

    public function activeComponents(PayrollComponent $component): array
    {
        $components = $component->komponen;
        if (! is_array($components)) {
            throw new UnexpectedValueException('Stored payroll components are not a valid array.');
        }

        $activeComponents = [];
        foreach ($components as $item) {
            if (! is_array($item) || ! isset($item['nama'], $item['jenis'], $item['nominal'], $item['aktif'])) {
                throw new UnexpectedValueException('Stored payroll component is missing required fields.');
            }

            if ($item['aktif'] !== true && $item['aktif'] !== 1 && $item['aktif'] !== '1') {
                continue;
            }

            $activeComponents[] = [
                'nama' => (string) $item['nama'],
                'jenis' => (string) $item['jenis'],
                'nominal' => $this->centsToAmount($this->amountToCents($item['nominal'])),
                'aktif' => true,
            ];
        }

        return $activeComponents;
    }

    private function amountToCents(int|float|string $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function centsToAmount(int $amount): int|float
    {
        return $amount % 100 === 0 ? intdiv($amount, 100) : round($amount / 100, 2);
    }
}

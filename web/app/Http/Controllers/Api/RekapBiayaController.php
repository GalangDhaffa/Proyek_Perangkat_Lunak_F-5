<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExpertTermin;
use App\Models\PayrollComponent;
use App\Models\PayrollPeriod;
use App\Services\PayrollMockAuthenticator;
use App\Services\RekapBiayaFixtureService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;

class RekapBiayaController extends Controller
{
    public function __construct(
        private readonly RekapBiayaFixtureService $fixtureService,
        private readonly PayrollMockAuthenticator $authenticator,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, ['manajemen', 'petugas_keuangan', 'layanan_e2'], true)) {
            return $this->forbidden();
        }

        $periodeId = $this->extractPeriodoId($request);
        if ($periodeId === null || ! $this->fixtureService->isValidUuid($periodeId)) {
            return $this->invalidPeriodoId();
        }

        $dbPeriod = null;
        if (Schema::hasTable('payroll_periods')) {
            $normalizedId = strtolower($periodeId);
            $dbPeriod = PayrollPeriod::query()
                ->whereRaw('LOWER(id) = ?', [$normalizedId])
                ->orWhereRaw('LOWER(uuid) = ?', [$normalizedId])
                ->first();
        }

        $fixture = $this->fixtureService->getByPeriodoId($periodeId);
        $realData = $dbPeriod === null ? null : $this->databaseAggregation($dbPeriod);

        if ($dbPeriod !== null) {
            $metaId = (string) ($dbPeriod->uuid ?: $dbPeriod->id);
            $metaNama = $dbPeriod->nama_periode ?: PayrollPeriod::generateNamaPeriode($dbPeriod->tanggal_mulai);
            $metaMulai = $dbPeriod->tanggal_mulai?->format('Y-m-d');
            $metaAkhir = $dbPeriod->tanggal_akhir?->format('Y-m-d');
            $metaStatus = $dbPeriod->status ?: 'Draf';

            if ($realData !== null) {
                $payload = [
                    'periodeId' => $metaId,
                    'namaPeriode' => $metaNama,
                    'tanggalMulai' => $metaMulai,
                    'tanggalAkhir' => $metaAkhir,
                    'statusPeriode' => $metaStatus,
                    ...$realData,
                ];
            } elseif ($fixture !== null) {
                $payload = [
                    'periodeId' => $metaId,
                    'namaPeriode' => $metaNama,
                    'tanggalMulai' => $metaMulai,
                    'tanggalAkhir' => $metaAkhir,
                    'statusPeriode' => $metaStatus,
                    'adaData' => $fixture['adaData'],
                    'jumlahKaryawan' => $fixture['jumlahKaryawan'],
                    'totalPendapatan' => $fixture['totalPendapatan'],
                    'totalBonus' => $fixture['totalBonus'],
                    'totalPotongan' => $fixture['totalPotongan'],
                    'totalBpjsKaryawan' => $fixture['totalBpjsKaryawan'],
                    'totalGajiBersih' => $fixture['totalGajiBersih'],
                    'totalBpjsPerusahaan' => $fixture['totalBpjsPerusahaan'],
                    'totalTermin' => $fixture['totalTermin'],
                    'jumlahTermin' => $fixture['jumlahTermin'],
                    'totalBiaya' => null,
                    'diperbaruiPada' => $fixture['diperbaruiPada'],
                ];
            } else {
                $payload = [
                    'periodeId' => $metaId,
                    'namaPeriode' => $metaNama,
                    'tanggalMulai' => $metaMulai,
                    'tanggalAkhir' => $metaAkhir,
                    'statusPeriode' => $metaStatus,
                    'adaData' => false,
                    'jumlahKaryawan' => 0,
                    'totalPendapatan' => 0.0,
                    'totalBonus' => 0.0,
                    'totalPotongan' => 0.0,
                    'totalBpjsKaryawan' => 0.0,
                    'totalGajiBersih' => 0.0,
                    'totalBpjsPerusahaan' => 0.0,
                    'totalTermin' => 0.0,
                    'jumlahTermin' => 0,
                    'totalBiaya' => null,
                    'diperbaruiPada' => now()->timezone('+07:00')->toIso8601String(),
                ];
            }
        } elseif ($fixture !== null) {
            $payload = $fixture;
        } else {
            return $this->periodNotFound();
        }

        return response()->json($payload, 200);
    }

    private function databaseAggregation(PayrollPeriod $period): ?array
    {
        $components = Schema::hasTable('payroll_components')
            ? PayrollComponent::query()->where('payroll_period_id', $period->id)->get()
            : collect();
        $paidTermRows = Schema::hasTable('expert_termins')
            ? ExpertTermin::query()
                ->where('payroll_period_id', $period->id)
                ->where('status', 'Dibayar')
                ->get()
            : collect();

        if ($components->isEmpty() && $paidTermRows->isEmpty()) {
            return null;
        }

        $start = $period->tanggal_mulai?->format('Y-m-d');
        $end = $period->tanggal_akhir?->format('Y-m-d');
        $paidTermRows = $paidTermRows->filter(static function (ExpertTermin $termin) use ($start, $end): bool {
            if ($termin->tanggal_bayar === null) {
                return false;
            }

            $paidOn = $termin->tanggal_bayar->format('Y-m-d');

            return ($start === null || $paidOn >= $start)
                && ($end === null || $paidOn <= $end);
        });

        $grossCents = 0;
        $bonusCents = 0;
        $deductionCents = 0;
        $employeeBpjsCents = 0;
        $employerBpjsCents = 0;

        foreach ($components as $component) {
            $bonusCents += $this->toCents($component->bonus);
            $grossCents += $this->toCents($component->gaji_pokok) + $this->toCents($component->bonus);
            $employeeBpjsCents += $this->toCents($component->bpjs_karyawan);
            $employerBpjsCents += $this->toCents($component->bpjs_perusahaan);

            foreach ($component->komponen ?? [] as $item) {
                if (! ($item['aktif'] ?? false)) {
                    continue;
                }

                if (($item['jenis'] ?? null) === 'pendapatan') {
                    $grossCents += $this->toCents($item['nominal'] ?? 0);
                } elseif (($item['jenis'] ?? null) === 'potongan') {
                    $deductionCents += $this->toCents($item['nominal'] ?? 0);
                }
            }
        }

        $terminCents = $paidTermRows->sum(fn (ExpertTermin $termin): int => $this->toCents($termin->nominal));
        $employeeCount = $components->pluck('employee_id')->unique()->count();

        return [
            'adaData' => $components->isNotEmpty() || $paidTermRows->isNotEmpty(),
            'jumlahKaryawan' => $employeeCount,
            'totalPendapatan' => $grossCents / 100,
            'totalBonus' => $bonusCents / 100,
            'totalPotongan' => $deductionCents / 100,
            'totalBpjsKaryawan' => $employeeBpjsCents / 100,
            'totalGajiBersih' => ($grossCents - $deductionCents - $employeeBpjsCents) / 100,
            'totalBpjsPerusahaan' => $employerBpjsCents / 100,
            'totalTermin' => $terminCents / 100,
            'jumlahTermin' => $paidTermRows->count(),
            'totalBiaya' => null,
            'diperbaruiPada' => now()->timezone('+07:00')->toIso8601String(),
        ];
    }

    private function toCents(mixed $amount): int
    {
        return (int) round((float) $amount * 100);
    }

    private function extractPeriodoId(Request $request): ?string
    {
        $rawQuery = (string) $request->server->get('QUERY_STRING', '');
        if ($rawQuery === '') {
            return null;
        }

        preg_match_all('/(?:^|&)(?:periodeId=)([^&]*)/i', $rawQuery, $matches);
        $values = array_values(array_map(static fn ($item) => urldecode($item), $matches[1] ?? []));
        if (count($values) !== 1 || $values[0] === '' || trim($values[0]) === '') {
            return null;
        }

        return $values[0];
    }

    private function invalidPeriodoId(): JsonResponse
    {
        return response()->json([
            'code' => 'INVALID_PERIODE_ID',
            'message' => 'periodeId wajib diisi satu kali dengan format UUID yang benar.',
            'details' => [
                [
                    'field' => 'periodeId',
                    'message' => 'Gunakan satu UUID dalam format 8-4-4-4-12.',
                ],
            ],
        ], 400);
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'code' => 'FORBIDDEN',
            'message' => 'Pemanggil tidak memiliki izin membaca rekap biaya.',
            'details' => [],
        ], 403);
    }

    private function periodNotFound(): JsonResponse
    {
        return response()->json([
            'code' => 'PERIODE_NOT_FOUND',
            'message' => 'Periode payroll tidak ditemukan.',
            'details' => [
                [
                    'field' => 'periodeId',
                    'message' => 'UUID periode tidak dikenal.',
                ],
            ],
        ], 404);
    }
}

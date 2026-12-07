<?php

namespace Tests\Feature;

use App\Models\ExpertTermin;
use App\Models\PayrollComponent;
use App\Models\PayrollPeriod;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekapBiayaDatabaseAggregationTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODO_ID = '01a1193d-2500-7c88-854b-8bf03c711dde';

    protected function setUp(): void
    {
        parent::setUp();

        PayrollPeriod::create([
            'id' => self::PERIODO_ID,
            'uuid' => self::PERIODO_ID,
            'nama_periode' => 'Oktober 2026',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'tanggal_pembayaran' => '2026-11-01',
            'status' => 'Draf',
        ]);
    }

    public function test_rekap_sums_payroll_components_and_paid_termin_from_database(): void
    {
        PayrollComponent::query()->create([
            'payroll_period_id' => self::PERIODO_ID,
            'employee_id' => 'EMP-001',
            'gaji_pokok' => 1_000_000,
            'bonus' => 100_000,
            'bpjs_karyawan' => 10_000,
            'bpjs_perusahaan' => 20_000,
            'komponen' => [
                ['nama' => 'Tunjangan', 'jenis' => 'pendapatan', 'nominal' => 200_000, 'aktif' => true],
                ['nama' => 'Potongan', 'jenis' => 'potongan', 'nominal' => 50_000, 'aktif' => true],
                ['nama' => 'Tidak aktif', 'jenis' => 'pendapatan', 'nominal' => 500_000, 'aktif' => false],
            ],
        ]);

        ExpertTermin::query()->create([
            'kode_termin' => 'TRM-2026-201',
            'payroll_period_id' => self::PERIODO_ID,
            'expert_id' => 'EXP-001',
            'nama_tenaga_ahli' => 'Ahli Uji',
            'peran' => 'Konsultan',
            'nomor_kontrak' => 'KTR-001',
            'project_id' => 'PRJ-001',
            'nama_proyek' => 'Proyek Uji',
            'nama_termin' => 'Termin Satu',
            'deliverable' => 'Hasil pekerjaan',
            'nominal' => 600_000,
            'tanggal_jatuh_tempo' => '2026-10-20',
            'tanggal_bayar' => '2026-10-25',
            'status' => 'Dibayar',
        ]);

        $response = $this->withToken('mock-keuangan')
            ->getJson('/api/payroll/v1/rekap-biaya?periodeId='.self::PERIODO_ID);

        $response->assertOk()
            ->assertJsonPath('adaData', true)
            ->assertJsonPath('jumlahKaryawan', 1)
            ->assertJsonPath('totalPendapatan', 1_300_000)
            ->assertJsonPath('totalBonus', 100_000)
            ->assertJsonPath('totalPotongan', 50_000)
            ->assertJsonPath('totalBpjsKaryawan', 10_000)
            ->assertJsonPath('totalGajiBersih', 1_240_000)
            ->assertJsonPath('totalBpjsPerusahaan', 20_000)
            ->assertJsonPath('totalTermin', 600_000)
            ->assertJsonPath('jumlahTermin', 1)
            ->assertJsonPath('totalBiaya', null);
    }
}

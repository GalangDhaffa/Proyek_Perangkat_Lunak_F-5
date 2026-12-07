<?php

namespace Tests\Feature;

use App\Models\ExpertTermin;
use App\Models\PayrollPeriod;
use Database\Seeders\ExpertTerminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExpertTerminApiTest extends TestCase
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

    public function test_termin_lifecycle_records_verification_and_payment_audits_and_locks_paid_rows(): void
    {
        $created = $this->withToken('mock-payroll')
            ->postJson('/api/payroll/v1/termin', $this->terminInput())
            ->assertCreated()
            ->assertJsonPath('status', 'Draf')
            ->assertJsonPath('periodeId', self::PERIODO_ID);

        $terminId = $created->json('id');

        $this->withToken('mock-pm')
            ->postJson('/api/payroll/v1/termin/'.$terminId.'/verifikasi', [
                'keputusan' => 'Setuju',
                'catatan' => 'Deliverable telah diperiksa.',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'Disetujui PM')
            ->assertJsonPath('verifiedBy', 'test-pm-001');

        $this->withToken('mock-keuangan')
            ->postJson('/api/payroll/v1/termin/'.$terminId.'/bayar', [
                'tanggalBayar' => '2026-10-25',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'Dibayar')
            ->assertJsonPath('tanggalBayar', '2026-10-25')
            ->assertJsonPath('paidBy', 'test-finance-001');

        $this->withToken('mock-payroll')
            ->putJson('/api/payroll/v1/termin/'.$terminId, $this->terminInput())
            ->assertStatus(409)
            ->assertJsonPath('code', 'TERMIN_CONFLICT');

        $this->assertDatabaseCount('payroll_audit_logs', 2);
        $this->assertDatabaseHas('payroll_audit_logs', [
            'object_type' => 'ExpertTermin',
            'object_id' => $terminId,
            'action' => 'termin.diverifikasi',
        ]);
        $this->assertDatabaseHas('payroll_audit_logs', [
            'object_type' => 'ExpertTermin',
            'object_id' => $terminId,
            'action' => 'termin.dibayar',
        ]);
    }

    public function test_rejection_requires_a_note_and_only_draft_termin_can_be_deleted(): void
    {
        $created = $this->withToken('mock-payroll')
            ->postJson('/api/payroll/v1/termin', $this->terminInput())
            ->assertCreated();
        $terminId = $created->json('id');

        $this->withToken('mock-pm')
            ->postJson('/api/payroll/v1/termin/'.$terminId.'/verifikasi', ['keputusan' => 'Tolak'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR');

        $this->withToken('mock-pm')
            ->postJson('/api/payroll/v1/termin/'.$terminId.'/verifikasi', [
                'keputusan' => 'Tolak',
                'catatan' => 'Deliverable belum lengkap.',
            ])
            ->assertOk()
            ->assertJsonPath('status', 'Ditolak')
            ->assertJsonPath('catatanVerifikasi', 'Deliverable belum lengkap.');

        $this->withToken('mock-payroll')
            ->deleteJson('/api/payroll/v1/termin/'.$terminId)
            ->assertStatus(409);

        $draft = $this->withToken('mock-payroll')
            ->postJson('/api/payroll/v1/termin', $this->terminInput())
            ->assertCreated();
        $this->withToken('mock-payroll')
            ->deleteJson('/api/payroll/v1/termin/'.$draft->json('id'))
            ->assertOk();
    }

    public function test_expert_role_only_lists_its_own_termins(): void
    {
        ExpertTermin::query()->create([
            ...$this->databaseTerminValues('test-expert-001'),
            'kode_termin' => 'TRM-2026-101',
            'status' => 'Draf',
        ]);
        ExpertTermin::query()->create([
            ...$this->databaseTerminValues('another-expert'),
            'kode_termin' => 'TRM-2026-102',
            'status' => 'Draf',
        ]);

        $this->withToken('mock-tenaga-ahli')
            ->getJson('/api/payroll/v1/termin')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.expertId', 'test-expert-001');
    }

    public function test_seeder_creates_three_demo_termins_idempotently(): void
    {
        PayrollPeriod::create([
            'id' => '01a1193d-2500-7c04-854b-8bf03c711dde',
            'uuid' => '01a1193d-2500-7c04-854b-8bf03c711dde',
            'nama_periode' => 'Oktober 2026',
            'tanggal_mulai' => '2026-10-01',
            'tanggal_akhir' => '2026-10-31',
            'tanggal_pembayaran' => '2026-11-01',
            'status' => 'Draf',
        ]);

        $this->seed(ExpertTerminSeeder::class);
        $this->seed(ExpertTerminSeeder::class);

        $this->assertDatabaseCount('expert_termins', 3);
        $this->assertDatabaseHas('expert_termins', [
            'kode_termin' => 'TRM-2026-001',
            'status' => 'Dibayar',
            'tanggal_bayar' => '2026-10-25',
        ]);
        $this->assertDatabaseHas('expert_termins', [
            'kode_termin' => 'TRM-2026-003',
            'status' => 'Menunggu Verifikasi PM',
        ]);
    }

    private function terminInput(): array
    {
        return [
            'periodeId' => self::PERIODO_ID,
            'expertId' => 'EXP-001',
            'namaTenagaAhli' => 'Laras Anindita',
            'peran' => 'Konsultan',
            'nomorKontrak' => 'KTR-2026-001',
            'projectId' => 'PRJ-001',
            'namaProyek' => 'Proyek ERP',
            'namaTermin' => 'Termin pertama',
            'deliverable' => 'Dokumen hasil pekerjaan.',
            'nominal' => 1_000_000,
            'tanggalJatuhTempo' => '2026-10-20',
        ];
    }

    private function databaseTerminValues(string $expertId): array
    {
        return [
            'payroll_period_id' => self::PERIODO_ID,
            'expert_id' => $expertId,
            'nama_tenaga_ahli' => 'Tenaga Ahli Uji',
            'peran' => 'Konsultan',
            'nomor_kontrak' => 'KTR-TEST',
            'project_id' => 'PRJ-TEST',
            'nama_proyek' => 'Proyek Uji',
            'nama_termin' => 'Termin Uji',
            'deliverable' => 'Dokumen uji.',
            'nominal' => 100_000,
            'tanggal_jatuh_tempo' => '2026-10-20',
        ];
    }
}

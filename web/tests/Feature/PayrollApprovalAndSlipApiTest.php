<?php

namespace Tests\Feature;

use App\Models\PayrollComponent;
use App\Models\PayrollDecision;
use App\Models\PayrollPeriod;
use App\Models\PayrollSlip;
use App\Services\PayrollAuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class PayrollApprovalAndSlipApiTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODE_ID = '01a1193d-2500-7c88-854b-8bf03c711dde';

    public function test_calculation_requires_components_and_returns_server_calculated_totals(): void
    {
        $period = $this->createPeriod();

        $this->withToken('mock-payroll')
            ->postJson($this->periodPath($period, 'hitung'))
            ->assertConflict()
            ->assertJsonPath('code', 'PAYROLL_COMPONENTS_REQUIRED');

        $this->assertDatabaseHas('payroll_periods', [
            'id' => $period->id,
            'status' => 'Draf',
        ]);

        $this->createComponent($period);
        $this->withToken('mock-payroll')
            ->withHeader('X-Request-Id', 'calculation-001')
            ->postJson($this->periodPath($period, 'hitung'))
            ->assertOk()
            ->assertHeader('X-Request-Id', 'calculation-001')
            ->assertJsonPath('status', 'Dihitung')
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.totalPendapatan', 7_450_000)
            ->assertJsonPath('data.0.totalPotongan', 50_000)
            ->assertJsonPath('data.0.totalGajiBersih', 7_335_000);

        $this->assertDatabaseHas('payroll_periods', [
            'id' => $period->id,
            'status' => 'Dihitung',
        ]);
        $this->assertDatabaseHas('payroll_audit_logs', [
            'object_type' => 'PeriodePayroll',
            'object_id' => $period->id,
            'action' => 'payroll.dihitung',
            'request_id' => 'calculation-001',
        ]);

        $this->withToken('mock-payroll')
            ->postJson($this->periodPath($period, 'hitung'))
            ->assertOk()
            ->assertJsonPath('status', 'Dihitung');
    }

    public function test_only_calculated_period_can_be_submitted_and_approved(): void
    {
        $period = $this->createPeriod();
        $this->createComponent($period);

        $this->withToken('mock-payroll')
            ->postJson($this->periodPath($period, 'ajukan'))
            ->assertConflict()
            ->assertJsonPath('code', 'PAYROLL_STATUS_CONFLICT');

        $this->withToken('mock-payroll')
            ->postJson($this->periodPath($period, 'hitung'))
            ->assertOk();
        $this->withToken('mock-payroll')
            ->postJson($this->periodPath($period, 'ajukan'))
            ->assertOk()
            ->assertJsonPath('status', 'Menunggu Persetujuan');

        $this->withToken('mock-approver')
            ->postJson($this->periodPath($period, 'keputusan'), ['keputusan' => 'Setuju'])
            ->assertOk()
            ->assertJsonPath('keputusan', 'Setuju')
            ->assertJsonPath('diputuskanOleh.peran', 'approver_payroll');

        $this->assertDatabaseHas('payroll_periods', [
            'id' => $period->id,
            'status' => 'Disetujui',
        ]);
        $this->assertDatabaseHas('payroll_decisions', [
            'payroll_period_id' => $period->id,
            'keputusan' => 'Setuju',
            'actor_role' => 'approver_payroll',
        ]);
        $this->assertDatabaseHas('payroll_audit_logs', [
            'object_type' => 'PeriodePayroll',
            'object_id' => $period->id,
            'action' => 'payroll.keputusan_diberikan',
        ]);

        $this->withToken('mock-payroll')
            ->getJson($this->periodPath($period, 'keputusan'))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.keputusan', 'Setuju');
    }

    public function test_payroll_staff_cannot_decide_and_rejection_requires_a_note(): void
    {
        $period = $this->createPeriod('Menunggu Persetujuan');
        $this->createComponent($period);

        $this->withToken('mock-payroll')
            ->postJson($this->periodPath($period, 'keputusan'), ['keputusan' => 'Setuju'])
            ->assertForbidden();

        $this->withToken('mock-approver')
            ->postJson($this->periodPath($period, 'keputusan'), ['keputusan' => 'Tolak'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR');
        $this->assertDatabaseCount('payroll_decisions', 0);

        $this->withToken('mock-approver')
            ->postJson($this->periodPath($period, 'keputusan'), [
                'keputusan' => 'Tolak',
                'catatan' => 'Periksa kembali komponen potongan.',
            ])
            ->assertOk()
            ->assertJsonPath('keputusan', 'Tolak');

        $this->assertDatabaseHas('payroll_periods', [
            'id' => $period->id,
            'status' => 'Dihitung',
        ]);
    }

    public function test_admin_payroll_can_approve_a_submitted_period(): void
    {
        $period = $this->createPeriod('Menunggu Persetujuan');
        $this->createComponent($period);

        $this->withToken('mock-admin-payroll')
            ->postJson($this->periodPath($period, 'keputusan'), ['keputusan' => 'Setuju'])
            ->assertOk()
            ->assertJsonPath('keputusan', 'Setuju')
            ->assertJsonPath('diputuskanOleh.peran', 'admin_payroll');

        $this->assertDatabaseHas('payroll_periods', [
            'id' => $period->id,
            'status' => 'Disetujui',
        ]);
    }

    public function test_payroll_decisions_reject_model_and_bulk_mutations(): void
    {
        $period = $this->createPeriod('Menunggu Persetujuan');
        $this->createComponent($period);
        $this->withToken('mock-approver')
            ->postJson($this->periodPath($period, 'keputusan'), ['keputusan' => 'Setuju'])
            ->assertOk();
        $decision = PayrollDecision::query()->firstOrFail();

        try {
            $decision->update(['catatan' => 'Tidak boleh diubah']);
            $this->fail('Payroll decision updates must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Payroll decisions are append-only.', $exception->getMessage());
        }

        try {
            PayrollDecision::query()->whereKey($decision->id)->update([
                'catatan' => 'Tidak boleh diubah massal',
            ]);
            $this->fail('Bulk payroll decision updates must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Payroll decisions are append-only.', $exception->getMessage());
        }

        try {
            PayrollDecision::query()->whereKey($decision->id)->delete();
            $this->fail('Bulk payroll decision deletes must be rejected.');
        } catch (LogicException $exception) {
            $this->assertSame('Payroll decisions are append-only.', $exception->getMessage());
        }

        $this->assertDatabaseHas('payroll_decisions', ['id' => $decision->id]);
    }

    public function test_audit_failure_rolls_back_decision_and_period_status(): void
    {
        $period = $this->createPeriod('Menunggu Persetujuan');
        $this->createComponent($period);
        $this->mock(PayrollAuditLogger::class, function (MockInterface $mock): void {
            $mock->shouldReceive('record')
                ->once()
                ->andThrow(new RuntimeException('Controlled audit write failure.'));
        });

        $this->withToken('mock-approver')
            ->postJson($this->periodPath($period, 'keputusan'), ['keputusan' => 'Setuju'])
            ->assertInternalServerError()
            ->assertJsonPath('code', 'INTERNAL_SERVER_ERROR');

        $this->assertDatabaseHas('payroll_periods', [
            'id' => $period->id,
            'status' => 'Menunggu Persetujuan',
        ]);
        $this->assertDatabaseCount('payroll_decisions', 0);
        $this->assertDatabaseCount('payroll_audit_logs', 0);
    }

    public function test_approved_period_issues_slips_and_pdf_with_expected_content_type(): void
    {
        $period = $this->createPeriod('Disetujui');
        $this->createComponent($period, '01929b4a-5f10-7a22-9d44-3c8f1b2e7a92');

        $this->withToken('mock-admin-payroll')
            ->postJson($this->periodPath($period, 'slip/terbit'))
            ->assertCreated()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.versi', 1)
            ->assertJsonPath('data.0.status', 'Aktif')
            ->assertJsonPath('data.0.snapshot.totalGajiBersih', 7_335_000);

        $slip = PayrollSlip::query()->firstOrFail();
        $pdfResponse = $this->withToken('mock-karyawan')
            ->get('/api/payroll/v1/slip/'.$slip->id.'/pdf');

        $pdfResponse->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertSee('%PDF-1.4', false)
            ->assertSee('Gaji bersih', false)
            ->assertSee('Rp 7.335.000,00', false);

        $this->withToken('mock-admin-payroll')
            ->postJson($this->periodPath($period, 'slip/terbit'))
            ->assertConflict()
            ->assertJsonPath('code', 'SLIP_ALREADY_ISSUED');
    }

    public function test_slip_issue_is_rejected_before_period_approval(): void
    {
        $period = $this->createPeriod();
        $this->createComponent($period);

        $this->withToken('mock-admin-payroll')
            ->postJson($this->periodPath($period, 'slip/terbit'))
            ->assertConflict()
            ->assertJsonPath('code', 'PAYROLL_STATUS_CONFLICT');

        $this->assertDatabaseCount('payroll_slips', 0);
    }

    public function test_employee_slip_list_is_scoped_and_other_employee_detail_and_pdf_are_forbidden(): void
    {
        $period = $this->createPeriod('Disetujui');
        $this->createComponent($period, '01929b4a-5f10-7a22-9d44-3c8f1b2e7a92');
        $this->createComponent($period, 'EMP-002');

        $this->withToken('mock-admin-payroll')
            ->postJson($this->periodPath($period, 'slip/terbit'))
            ->assertCreated()
            ->assertJsonPath('total', 2);

        $ownSlip = PayrollSlip::query()->where('employee_id', '01929b4a-5f10-7a22-9d44-3c8f1b2e7a92')->firstOrFail();
        $otherSlip = PayrollSlip::query()->where('employee_id', 'EMP-002')->firstOrFail();

        $this->withToken('mock-karyawan')
            ->getJson('/api/payroll/v1/slip')
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.employeeId', '01929b4a-5f10-7a22-9d44-3c8f1b2e7a92');

        $this->withToken('mock-karyawan')
            ->getJson('/api/payroll/v1/slip/'.$ownSlip->id)
            ->assertOk();
        $this->withToken('mock-karyawan')
            ->getJson('/api/payroll/v1/slip/'.$otherSlip->id)
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');
        $this->withToken('mock-karyawan')
            ->get('/api/payroll/v1/slip/'.$otherSlip->id.'/pdf')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_correction_recalculates_saved_components_and_replaces_previous_version(): void
    {
        $period = $this->createPeriod('Disetujui');
        $component = $this->createComponent($period);
        $this->withToken('mock-admin-payroll')
            ->postJson($this->periodPath($period, 'slip/terbit'))
            ->assertCreated();
        $slip = PayrollSlip::query()->firstOrFail();

        $this->withToken('mock-admin-payroll')
            ->postJson('/api/payroll/v1/slip/'.$slip->id.'/koreksi', [])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR');
        $this->assertDatabaseCount('payroll_slip_versions', 1);

        $component->update(['gaji_pokok' => '7000000.00']);
        $this->withToken('mock-admin-payroll')
            ->postJson('/api/payroll/v1/slip/'.$slip->id.'/koreksi', [
                'alasanKoreksi' => 'Penyesuaian data gaji pokok.',
            ])
            ->assertOk()
            ->assertJsonPath('versi', 2)
            ->assertJsonPath('status', 'Aktif')
            ->assertJsonPath('alasanKoreksi', 'Penyesuaian data gaji pokok.')
            ->assertJsonPath('snapshot.totalGajiBersih', 7_835_000);

        $this->assertDatabaseHas('payroll_slip_versions', [
            'payroll_slip_id' => $slip->id,
            'version' => 1,
            'status' => 'Digantikan',
        ]);
        $this->assertDatabaseHas('payroll_slip_versions', [
            'payroll_slip_id' => $slip->id,
            'version' => 2,
            'status' => 'Aktif',
            'alasan_koreksi' => 'Penyesuaian data gaji pokok.',
        ]);
        $this->assertDatabaseHas('payroll_audit_logs', [
            'object_type' => 'PayrollSlip',
            'object_id' => $slip->id,
            'action' => 'payroll_slip.dikoreksi',
        ]);
    }

    private function createPeriod(string $status = 'Draf'): PayrollPeriod
    {
        return PayrollPeriod::query()->create([
            'id' => self::PERIODE_ID,
            'uuid' => self::PERIODE_ID,
            'nama_periode' => 'November 2026',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-30',
            'tanggal_pembayaran' => '2026-12-01',
            'status' => $status,
        ]);
    }

    private function createComponent(PayrollPeriod $period, string $employeeId = 'EMP-001'): PayrollComponent
    {
        return PayrollComponent::query()->create([
            'payroll_period_id' => $period->id,
            'employee_id' => $employeeId,
            'gaji_pokok' => '6500000.00',
            'bonus' => '750000.00',
            'bpjs_karyawan' => '65000.00',
            'bpjs_perusahaan' => '260000.00',
            'versi_komponen' => 1,
            'komponen' => [
                ['nama' => 'Tunjangan', 'jenis' => 'pendapatan', 'nominal' => 200000, 'aktif' => true],
                ['nama' => 'Potongan', 'jenis' => 'potongan', 'nominal' => 50000, 'aktif' => true],
                ['nama' => 'Nonaktif', 'jenis' => 'pendapatan', 'nominal' => 900000, 'aktif' => false],
            ],
        ]);
    }

    private function periodPath(PayrollPeriod $period, string $action): string
    {
        return '/api/payroll/v1/periode/'.$period->id.'/'.$action;
    }
}

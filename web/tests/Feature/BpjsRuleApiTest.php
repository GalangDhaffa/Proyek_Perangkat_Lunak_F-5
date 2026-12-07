<?php

namespace Tests\Feature;

use App\Models\BpjsRule;
use App\Models\BpjsRuleHistory;
use App\Services\PayrollAuditLogger;
use Database\Seeders\BpjsRuleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class BpjsRuleApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(BpjsRuleSeeder::class);
    }

    public function test_rule_list_and_history_are_readable_by_payroll_staff(): void
    {
        $this->withToken('mock-payroll')
            ->getJson('/api/payroll/v1/bpjs')
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('data.0.kodeProgram', 'BPJS_KESEHATAN')
            ->assertJsonPath('data.0.tarifKaryawan', 1)
            ->assertJsonPath('data.0.tarifPerusahaan', 4);

        $this->withToken('mock-payroll')
            ->getJson('/api/payroll/v1/bpjs/riwayat')
            ->assertOk()
            ->assertJsonPath('total', 0);
    }

    public function test_admin_update_records_history_and_audit_in_one_request(): void
    {
        $rule = BpjsRule::query()->where('kode_program', 'BPJS_KESEHATAN')->firstOrFail();

        $this->withToken('mock-admin-payroll')
            ->withHeader('X-Request-Id', 'bpjs-update-001')
            ->putJson('/api/payroll/v1/bpjs/'.$rule->id, [
                'tarifKaryawan' => 1.25,
                'tarifPerusahaan' => 4.25,
            ])
            ->assertOk()
            ->assertHeader('X-Request-Id', 'bpjs-update-001')
            ->assertJsonPath('tarifKaryawan', 1.25)
            ->assertJsonPath('tarifPerusahaan', 4.25);

        $this->assertDatabaseHas('bpjs_rule_histories', [
            'bpjs_rule_id' => $rule->id,
            'tarif_karyawan_lama' => '1.00',
            'tarif_perusahaan_lama' => '4.00',
            'tarif_karyawan_baru' => '1.25',
            'tarif_perusahaan_baru' => '4.25',
            'diubah_oleh' => 'test-payroll-admin-001',
            'request_id' => 'bpjs-update-001',
        ]);

        $this->assertDatabaseHas('payroll_audit_logs', [
            'object_type' => 'BpjsRule',
            'object_id' => $rule->id,
            'action' => 'bpjs_rule.diperbarui',
            'request_id' => 'bpjs-update-001',
        ]);
    }

    public function test_petugas_payroll_cannot_update_bpjs_rules(): void
    {
        $rule = BpjsRule::query()->where('kode_program', 'BPJS_KESEHATAN')->firstOrFail();

        $this->withToken('mock-payroll')
            ->putJson('/api/payroll/v1/bpjs/'.$rule->id, [
                'tarifKaryawan' => 1.5,
                'tarifPerusahaan' => 4.5,
            ])
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');

        $this->assertDatabaseCount('bpjs_rule_histories', 0);
        $this->assertDatabaseCount('payroll_audit_logs', 0);
    }

    public function test_update_rejects_rates_outside_zero_to_one_hundred_percent(): void
    {
        $rule = BpjsRule::query()->where('kode_program', 'BPJS_KESEHATAN')->firstOrFail();
        $invalidPayloads = [
            ['tarifKaryawan' => 100.01, 'tarifPerusahaan' => 4],
            ['tarifKaryawan' => 1, 'tarifPerusahaan' => -0.01],
        ];

        foreach ($invalidPayloads as $payload) {
            $this->withToken('mock-admin-payroll')
                ->putJson('/api/payroll/v1/bpjs/'.$rule->id, $payload)
                ->assertUnprocessable()
                ->assertJsonPath('code', 'VALIDATION_ERROR');
        }

        $this->assertDatabaseHas('bpjs_rules', [
            'id' => $rule->id,
            'tarif_karyawan' => '1.00',
            'tarif_perusahaan' => '4.00',
        ]);
        $this->assertDatabaseCount('bpjs_rule_histories', 0);
        $this->assertDatabaseCount('payroll_audit_logs', 0);
    }

    public function test_update_accepts_zero_and_one_hundred_percent(): void
    {
        $rule = BpjsRule::query()->where('kode_program', 'JHT')->firstOrFail();

        $this->withToken('mock-admin-payroll')
            ->putJson('/api/payroll/v1/bpjs/'.$rule->id, [
                'tarifKaryawan' => 0,
                'tarifPerusahaan' => 100,
            ])
            ->assertOk()
            ->assertJsonPath('tarifKaryawan', 0)
            ->assertJsonPath('tarifPerusahaan', 100);
    }

    public function test_audit_failure_rolls_back_rule_and_history_changes(): void
    {
        $rule = BpjsRule::query()->where('kode_program', 'JHT')->firstOrFail();
        $this->mock(PayrollAuditLogger::class, function (MockInterface $mock): void {
            $mock->shouldReceive('record')
                ->once()
                ->andThrow(new RuntimeException('Controlled audit write failure.'));
        });

        $this->withToken('mock-admin-payroll')
            ->putJson('/api/payroll/v1/bpjs/'.$rule->id, [
                'tarifKaryawan' => 2.5,
                'tarifPerusahaan' => 4,
            ])
            ->assertInternalServerError();

        $this->assertDatabaseHas('bpjs_rules', [
            'id' => $rule->id,
            'tarif_karyawan' => '2.00',
            'tarif_perusahaan' => '3.70',
        ]);
        $this->assertDatabaseCount('bpjs_rule_histories', 0);
        $this->assertDatabaseCount('payroll_audit_logs', 0);
    }

    public function test_history_model_rejects_updates(): void
    {
        $history = $this->createHistory();

        $this->expectException(\LogicException::class);
        $history->update(['tarif_karyawan_baru' => '3.00']);
    }

    public function test_history_model_rejects_deletes(): void
    {
        $history = $this->createHistory();

        $this->expectException(\LogicException::class);
        $history->delete();
    }

    public function test_history_query_rejects_bulk_updates_and_deletes(): void
    {
        $history = $this->createHistory();

        try {
            BpjsRuleHistory::query()->whereKey($history->id)->update([
                'tarif_karyawan_baru' => '3.00',
            ]);
            $this->fail('Bulk updates to history must be rejected.');
        } catch (\LogicException $exception) {
            $this->assertSame('BPJS rule history records are append-only.', $exception->getMessage());
        }

        try {
            BpjsRuleHistory::query()->whereKey($history->id)->delete();
            $this->fail('Bulk deletes of history must be rejected.');
        } catch (\LogicException $exception) {
            $this->assertSame('BPJS rule history records are append-only.', $exception->getMessage());
        }

        $this->assertDatabaseHas('bpjs_rule_histories', ['id' => $history->id]);
    }

    private function createHistory(): BpjsRuleHistory
    {
        $rule = BpjsRule::query()->where('kode_program', 'JHT')->firstOrFail();

        return BpjsRuleHistory::query()->create([
            'bpjs_rule_id' => $rule->id,
            'tarif_karyawan_lama' => '2.00',
            'tarif_perusahaan_lama' => '3.70',
            'tarif_karyawan_baru' => '2.50',
            'tarif_perusahaan_baru' => '4.00',
            'diubah_oleh' => 'test-payroll-admin-001',
            'request_id' => 'history-test',
        ]);
    }
}

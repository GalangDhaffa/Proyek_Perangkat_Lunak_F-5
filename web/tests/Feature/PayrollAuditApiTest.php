<?php

namespace Tests\Feature;

use App\Models\PayrollAuditLog;
use App\Models\PayrollComponent;
use App\Models\PayrollPeriod;
use App\Services\PayrollAuditLogger;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Mockery\MockInterface;
use RuntimeException;
use Tests\TestCase;

class PayrollAuditApiTest extends TestCase
{
    use RefreshDatabase;

    private const PERIODE_ID = '01a1193d-2500-7c88-854b-8bf03c711dde';

    protected function setUp(): void
    {
        parent::setUp();

        PayrollPeriod::create([
            'id' => self::PERIODE_ID,
            'uuid' => self::PERIODE_ID,
            'nama_periode' => 'November 2026',
            'tanggal_mulai' => '2026-11-01',
            'tanggal_akhir' => '2026-11-30',
            'tanggal_pembayaran' => '2026-12-01',
            'status' => 'Draf',
        ]);
    }

    public function test_period_date_change_is_audited_and_identical_retry_is_not_duplicated(): void
    {
        $requestId = 'period-change-001';
        $payload = ['tanggalMulai' => '2026-11-02'];

        $firstResponse = $this->withToken('mock-payroll')
            ->withHeader('X-Request-Id', $requestId)
            ->patchJson('/api/payroll/v1/periode/'.self::PERIODE_ID, $payload);

        $firstResponse->assertOk()
            ->assertHeader('X-Request-Id', $requestId)
            ->assertJsonPath('tanggalMulai', '2026-11-02');

        $this->withToken('mock-payroll')
            ->withHeader('X-Request-Id', $requestId)
            ->patchJson('/api/payroll/v1/periode/'.self::PERIODE_ID, $payload)
            ->assertOk()
            ->assertJsonPath('updatedAt', $firstResponse->json('updatedAt'));

        $this->assertDatabaseCount('payroll_audit_logs', 1);
        $auditResponse = $this->withToken('mock-admin-payroll')
            ->getJson('/api/payroll/v1/audit');

        $auditResponse->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.eventId', PayrollAuditLog::query()->value('event_id'))
            ->assertJsonPath('data.0.actor.id', 'test-payroll-officer-001')
            ->assertJsonPath('data.0.actor.name', 'Akun Uji Petugas Payroll')
            ->assertJsonPath('data.0.actor.role', 'petugas_payroll')
            ->assertJsonPath('data.0.action', 'periode.tanggal_diperbarui')
            ->assertJsonPath('data.0.object.type', 'PeriodePayroll')
            ->assertJsonPath('data.0.object.id', self::PERIODE_ID)
            ->assertJsonPath('data.0.before.tanggalMulai', '2026-11-01')
            ->assertJsonPath('data.0.after.tanggalMulai', '2026-11-02')
            ->assertJsonPath('data.0.result', 'success')
            ->assertJsonPath('data.0.requestId', $requestId);

        $occurredAt = $auditResponse->json('data.0.occurredAt');
        $this->assertMatchesRegularExpression('/(?:Z|[+-]\d{2}:\d{2})$/', $occurredAt);
        $serverTimezone = new \DateTimeZone(config('app.timezone'));
        $this->assertSame(
            (new \DateTimeImmutable('now', $serverTimezone))->getOffset(),
            (new \DateTimeImmutable($occurredAt))->getOffset(),
        );
    }

    public function test_server_generates_a_request_id_when_the_client_does_not_send_one(): void
    {
        $response = $this->withToken('mock-payroll')
            ->patchJson('/api/payroll/v1/periode/'.self::PERIODE_ID, [
                'tanggalPembayaran' => '2026-12-03',
            ]);

        $response->assertOk();
        $requestId = $response->headers->get('X-Request-Id');
        $this->assertIsString($requestId);
        $this->assertMatchesRegularExpression(
            '/^[0-9a-f]{8}-(?:[0-9a-f]{4}-){3}[0-9a-f]{12}$/i',
            $requestId,
        );
        $this->assertDatabaseHas('payroll_audit_logs', [
            'request_id' => $requestId,
        ]);
    }

    public function test_component_nominal_changes_are_audited_and_stay_persisted_across_requests(): void
    {
        $firstPayload = $this->componentPayload();
        $this->withToken('mock-payroll')
            ->withHeader('X-Request-Id', 'component-create-001')
            ->putJson('/api/payroll/v1/periode/'.self::PERIODE_ID.'/komponen', $firstPayload)
            ->assertOk();

        $updatedPayload = $firstPayload;
        $updatedPayload['gajiPokok'] = 7_000_000;
        $requestId = 'component-change-001';
        $response = $this->withToken('mock-payroll')
            ->withHeader('X-Request-Id', $requestId)
            ->putJson('/api/payroll/v1/periode/'.self::PERIODE_ID.'/komponen', $updatedPayload);

        $response->assertOk()
            ->assertHeader('X-Request-Id', $requestId)
            ->assertJsonPath('gajiPokok', 7_000_000);

        $this->withToken('mock-payroll')
            ->withHeader('X-Request-Id', $requestId)
            ->putJson('/api/payroll/v1/periode/'.self::PERIODE_ID.'/komponen', $updatedPayload)
            ->assertOk();

        $this->assertDatabaseCount('payroll_audit_logs', 2);
        $event = PayrollAuditLog::query()->where('request_id', $requestId)->firstOrFail();
        $this->assertSame('test-payroll-officer-001', $event->actor_id);
        $this->assertSame('petugas_payroll', $event->actor_role);
        $this->assertSame('komponen_gaji.diperbarui', $event->action);
        $this->assertSame('KomponenGaji', $event->object_type);
        $this->assertSame('6500000', (string) $event->before['gajiPokok']);
        $this->assertSame('7000000', (string) $event->after['gajiPokok']);
        $this->assertSame('success', $event->result);

        $readResponse = $this->withToken('mock-admin-payroll')
            ->getJson('/api/payroll/v1/audit');
        $readResponse->assertOk()
            ->assertJsonPath('total', 2);
        $this->assertContains($requestId, collect($readResponse->json('data'))->pluck('requestId')->all());
        $this->assertDatabaseHas('payroll_components', [
            'payroll_period_id' => self::PERIODE_ID,
            'employee_id' => 'EMP-001',
            'gaji_pokok' => '7000000.00',
        ]);
    }

    public function test_audit_read_requires_authentication_and_admin_role_and_records_are_immutable(): void
    {
        $this->withToken('mock-payroll')
            ->patchJson('/api/payroll/v1/periode/'.self::PERIODE_ID, [
                'tanggalPembayaran' => '2026-12-03',
            ])
            ->assertOk();

        $this->withHeader('Authorization', '')
            ->getJson('/api/payroll/v1/audit')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHORIZED');

        $this->withToken('mock-payroll')
            ->getJson('/api/payroll/v1/audit')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');

        $event = PayrollAuditLog::query()->firstOrFail();
        try {
            $event->update(['result' => 'tampered']);
            $this->fail('Audit model must reject updates.');
        } catch (\LogicException $exception) {
            $this->assertSame('Payroll audit records are append-only.', $exception->getMessage());
        }

        try {
            $event->delete();
            $this->fail('Audit model must reject deletions.');
        } catch (\LogicException $exception) {
            $this->assertSame('Payroll audit records are append-only.', $exception->getMessage());
        }

        $this->withToken('mock-admin-payroll')
            ->putJson('/api/payroll/v1/audit', [])
            ->assertMethodNotAllowed();
        $this->withToken('mock-admin-payroll')
            ->deleteJson('/api/payroll/v1/audit')
            ->assertMethodNotAllowed();
        $this->assertDatabaseCount('payroll_audit_logs', 1);
    }

    public function test_audit_reader_paginates_all_events_and_validates_page(): void
    {
        for ($index = 0; $index < 101; $index++) {
            PayrollAuditLog::query()->create([
                'event_id' => (string) Str::uuid(),
                'occurred_at' => '2026-12-01T00:00:00+00:00',
                'actor_id' => 'test-payroll-officer-001',
                'actor_name' => 'Akun Uji Petugas Payroll',
                'actor_role' => 'petugas_payroll',
                'action' => 'periode.tanggal_diperbarui',
                'object_type' => 'PeriodePayroll',
                'object_id' => self::PERIODE_ID,
                'object_context' => null,
                'before' => null,
                'after' => ['tanggalMulai' => '2026-11-02'],
                'result' => 'success',
                'request_id' => 'event-'.$index,
            ]);
        }

        $this->withToken('mock-admin-payroll')
            ->getJson('/api/payroll/v1/audit?page=1')
            ->assertOk()
            ->assertJsonPath('total', 101)
            ->assertJsonPath('limit', 100)
            ->assertJsonPath('page', 1)
            ->assertJsonPath('lastPage', 2)
            ->assertJsonCount(100, 'data')
            ->assertJsonPath('data.0.requestId', 'event-100');

        $this->withToken('mock-admin-payroll')
            ->getJson('/api/payroll/v1/audit?page=2')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.requestId', 'event-0');

        $this->withToken('mock-admin-payroll')
            ->getJson('/api/payroll/v1/audit?page=0')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonPath('details.0.field', 'page');
    }

    public function test_audit_write_failure_rolls_back_period_and_component_changes(): void
    {
        $payload = $this->componentPayload();
        PayrollComponent::create([
            'payroll_period_id' => self::PERIODE_ID,
            'employee_id' => $payload['employeeId'],
            'gaji_pokok' => $payload['gajiPokok'],
            'bonus' => $payload['bonus'],
            'bpjs_karyawan' => $payload['bpjsKaryawan'],
            'bpjs_perusahaan' => $payload['bpjsPerusahaan'],
            'versi_komponen' => $payload['versiKomponen'],
            'komponen' => $payload['komponen'],
        ]);
        $this->assertDatabaseCount('payroll_audit_logs', 0);

        $this->mock(PayrollAuditLogger::class, function (MockInterface $mock): void {
            $mock->shouldReceive('record')
                ->twice()
                ->andThrow(new RuntimeException('Controlled audit write failure.'));
        });

        $this->withToken('mock-payroll')
            ->patchJson('/api/payroll/v1/periode/'.self::PERIODE_ID, [
                'tanggalMulai' => '2026-11-02',
            ])
            ->assertInternalServerError()
            ->assertJsonPath('code', 'INTERNAL_SERVER_ERROR');

        $this->assertDatabaseHas('payroll_periods', [
            'id' => self::PERIODE_ID,
            'tanggal_mulai' => '2026-11-01',
        ]);

        $updatedPayload = $this->componentPayload();
        $updatedPayload['gajiPokok'] = 7_000_000;
        $this->withToken('mock-payroll')
            ->putJson('/api/payroll/v1/periode/'.self::PERIODE_ID.'/komponen', $updatedPayload)
            ->assertInternalServerError()
            ->assertJsonPath('code', 'INTERNAL_SERVER_ERROR');

        $this->assertDatabaseHas('payroll_components', [
            'payroll_period_id' => self::PERIODE_ID,
            'employee_id' => 'EMP-001',
            'gaji_pokok' => '6500000.00',
        ]);
        $this->assertDatabaseCount('payroll_audit_logs', 0);
    }

    public function test_audit_record_survives_database_connection_reopen(): void
    {
        $databasePath = tempnam(sys_get_temp_dir(), 'f5-audit-');
        if ($databasePath === false) {
            throw new RuntimeException('Unable to create the temporary audit database.');
        }

        $connectionName = 'audit_persistence_test';
        $previousDefault = DB::getDefaultConnection();

        config([
            'database.connections.'.$connectionName => [
                'driver' => 'sqlite',
                'database' => $databasePath,
                'prefix' => '',
                'foreign_key_constraints' => true,
                'busy_timeout' => null,
                'journal_mode' => null,
                'synchronous' => null,
                'transaction_mode' => 'DEFERRED',
            ],
            'database.default' => $connectionName,
        ]);
        DB::purge($connectionName);

        try {
            Artisan::call('migrate:fresh', [
                '--database' => $connectionName,
                '--force' => true,
            ]);

            PayrollPeriod::create([
                'id' => self::PERIODE_ID,
                'uuid' => self::PERIODE_ID,
                'nama_periode' => 'November 2026',
                'tanggal_mulai' => '2026-11-01',
                'tanggal_akhir' => '2026-11-30',
                'tanggal_pembayaran' => '2026-12-01',
                'status' => 'Draf',
            ]);

            $this->withToken('mock-payroll')
                ->patchJson('/api/payroll/v1/periode/'.self::PERIODE_ID, [
                    'tanggalMulai' => '2026-11-02',
                ])
                ->assertOk();

            $eventId = PayrollAuditLog::query()->value('event_id');
            DB::purge($connectionName);

            $this->withToken('mock-admin-payroll')
                ->getJson('/api/payroll/v1/audit')
                ->assertOk()
                ->assertJsonPath('data.0.eventId', $eventId);
        } finally {
            config(['database.default' => $previousDefault]);
            DB::purge($connectionName);

            if (is_file($databasePath)) {
                unlink($databasePath);
            }
        }
    }

    private function componentPayload(): array
    {
        return [
            'employeeId' => 'EMP-001',
            'gajiPokok' => 6_500_000,
            'bonus' => 500_000,
            'bpjsKaryawan' => 65_000,
            'bpjsPerusahaan' => 260_000,
            'versiKomponen' => 1,
            'komponen' => [
                [
                    'nama' => 'Tunjangan',
                    'jenis' => 'pendapatan',
                    'nominal' => 500_000,
                    'aktif' => true,
                ],
            ],
        ];
    }
}

<?php

namespace Tests\Feature;

use App\Services\F1AuthService;
use App\Services\PayrollActor;
use App\Services\PayrollMockAuthenticator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExternalDirectoryIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'services.f1.auth_mode' => 'mock',
            'services.f2.sdm_mode' => 'mock',
        ]);
        Http::preventStrayRequests();
    }

    public function test_live_f1_authentication_sends_bearer_and_maps_account_identity_and_role(): void
    {
        config([
            'services.f1.base_url' => 'http://f1.test',
            'services.f1.verify_path' => '/api/v1/auth/me',
        ]);
        Http::fake([
            'http://f1.test/api/v1/auth/me' => Http::response([
                'data' => $this->f1Identity('pEtUgAs_PaYroLl'),
            ]),
        ]);

        $request = Request::create('/api/payroll/v1/audit', 'GET', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer f1-access-token',
        ]);
        $actor = app(F1AuthService::class)->authenticate($request);

        $this->assertInstanceOf(PayrollActor::class, $actor);
        $this->assertSame('019a0001-0000-7000-8000-000000000001', $actor->id);
        $this->assertSame('EMP-001', $actor->employeeId);
        $this->assertSame('petugas_payroll', $actor->role);
        Http::assertSent(static fn (ClientRequest $sent): bool => $sent->method() === 'GET'
            && $sent->url() === 'http://f1.test/api/v1/auth/me'
            && $sent->hasHeader('Authorization', 'Bearer f1-access-token'));
    }

    public function test_live_authenticator_uses_f1_and_inactive_accounts_are_rejected(): void
    {
        config([
            'services.f1.auth_mode' => 'live',
            'services.f1.base_url' => 'http://f1.test',
        ]);
        Http::fake([
            'http://f1.test/api/v1/auth/me' => Http::sequence()
                ->push(['data' => $this->f1Identity('ADMIN')], 200)
                ->push(['data' => $this->f1Identity('ADMIN', 'NONAKTIF')], 200),
        ]);

        $this->withToken('f1-access-token')
            ->getJson('/api/payroll/v1/audit')
            ->assertOk()
            ->assertJsonPath('total', 0);

        $this->withToken('f1-access-token')
            ->getJson('/api/payroll/v1/audit')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHORIZED');
    }

    public function test_f1_role_mapping_covers_all_contract_codes(): void
    {
        config([
            'services.f1.base_url' => 'http://f1.test',
            'services.f1.verify_path' => '/api/v1/auth/me',
        ]);

        $roleMap = [
            'ADMIN' => 'admin_payroll',
            'AM' => 'petugas_payroll',
            'PETUGAS_PAYROLL' => 'petugas_payroll',
            'CEO' => 'approver_payroll',
            'COO' => 'approver_payroll',
            'CTO' => 'approver_payroll',
            'APPROVER_PAYROLL' => 'approver_payroll',
            'PM' => 'pm',
            'PETUGAS_KEUANGAN' => 'petugas_keuangan',
            'FINANCE' => 'petugas_keuangan',
            'MANAJEMEN' => 'manajemen',
            'LAYANAN_E2' => 'layanan_e2',
            'KARYAWAN' => 'karyawan',
            'TENAGA_AHLI' => 'tenaga_ahli',
        ];
        $sequence = Http::sequence();
        foreach (array_keys($roleMap) as $roleCode) {
            $sequence->push(['data' => $this->f1Identity($roleCode)], 200);
        }
        Http::fake(['http://f1.test/api/v1/auth/me' => $sequence]);

        foreach ($roleMap as $roleCode => $expectedRole) {
            $request = Request::create('/', 'GET', [], [], [], [
                'HTTP_AUTHORIZATION' => 'Bearer token-'.$roleCode,
            ]);
            $actor = app(F1AuthService::class)->authenticate($request);

            $this->assertInstanceOf(PayrollActor::class, $actor);
            $this->assertSame($expectedRole, $actor->role, $roleCode);
        }
    }

    public function test_hybrid_mode_accepts_known_mock_tokens_without_calling_f1(): void
    {
        config(['services.f1.auth_mode' => 'hybrid']);

        $this->withToken('mock-approver')
            ->getJson('/api/payroll/v1/referensi-sdm')
            ->assertOk()
            ->assertJsonPath('source', 'seed_mock');
        Http::assertNothingSent();

        $this->assertSame('pm', $this->authenticateWithF1('PM')->role);
    }

    public function test_mock_tokens_include_second_employee_identity(): void
    {
        $request = Request::create('/', 'GET', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer mock-karyawan-2',
        ]);
        $actor = app(PayrollMockAuthenticator::class)->authenticate($request);

        $this->assertInstanceOf(PayrollActor::class, $actor);
        $this->assertSame('test-employee-002', $actor->id);
        $this->assertSame('karyawan', $actor->role);
    }

    public function test_f2_mock_mode_returns_seed_mock_payload_and_restricts_access(): void
    {
        $this->withToken('mock-approver')
            ->getJson('/api/payroll/v1/referensi-sdm')
            ->assertOk()
            ->assertJsonPath('source', 'seed_mock')
            ->assertJsonPath('items.0.nomorPegawai', 'PEG-001')
            ->assertJsonPath('items.0.statusKerja', 'AKTIF');

        $this->withToken('mock-karyawan-2')
            ->getJson('/api/payroll/v1/referensi-sdm')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');
    }

    public function test_f2_live_mode_normalizes_data_and_items_response_shapes(): void
    {
        config([
            'services.f2.sdm_mode' => 'live',
            'services.f2.base_url' => 'http://f2.test',
            'services.f2.token' => 'f2-service-token',
        ]);
        Http::fake([
            'http://f2.test/api/v1/referensi/sdm' => Http::sequence()
                ->push(['data' => [$this->sdmRecord('EMP-001')]], 200)
                ->push(['items' => [$this->sdmRecord('EMP-002')]], 200),
        ]);

        $this->withToken('mock-payroll')
            ->getJson('/api/payroll/v1/referensi-sdm')
            ->assertOk()
            ->assertJsonPath('source', 'f2')
            ->assertJsonPath('items.0.employeeId', 'EMP-001')
            ->assertJsonPath('items.0.namaLengkap', 'Karyawan Uji');

        $this->withToken('mock-payroll')
            ->getJson('/api/payroll/v1/referensi-sdm')
            ->assertOk()
            ->assertJsonPath('source', 'f2')
            ->assertJsonPath('items.0.employeeId', 'EMP-002');

        Http::assertSent(static fn (ClientRequest $sent): bool => $sent->method() === 'GET'
            && $sent->url() === 'http://f2.test/api/v1/referensi/sdm'
            && $sent->hasHeader('Authorization', 'Bearer f2-service-token'));
    }

    public function test_f2_live_failure_returns_an_error_without_mock_fallback(): void
    {
        config([
            'services.f2.sdm_mode' => 'live',
            'services.f2.base_url' => 'http://f2.test',
        ]);
        Http::fake([
            'http://f2.test/api/v1/referensi/sdm' => Http::response(['message' => 'unavailable'], 503),
        ]);

        $this->withToken('mock-payroll')
            ->getJson('/api/payroll/v1/referensi-sdm')
            ->assertStatus(503)
            ->assertJsonPath('code', 'F2_SERVICE_UNAVAILABLE')
            ->assertJsonMissingPath('items');
    }

    public function test_f2_live_rejects_malformed_payload_with_bad_gateway(): void
    {
        config([
            'services.f2.sdm_mode' => 'live',
            'services.f2.base_url' => 'http://f2.test',
        ]);
        Http::fake([
            'http://f2.test/api/v1/referensi/sdm' => Http::response(['data' => [['employeeId' => 'EMP-001']]], 200),
        ]);

        $this->withToken('mock-payroll')
            ->getJson('/api/payroll/v1/referensi-sdm')
            ->assertStatus(502)
            ->assertJsonPath('code', 'F2_UPSTREAM_ERROR');
    }

    public function test_f2_live_connection_failure_returns_service_unavailable(): void
    {
        config([
            'services.f2.sdm_mode' => 'live',
            'services.f2.base_url' => 'http://f2.test',
        ]);
        Http::fake(static function (): never {
            throw new ConnectionException('Connection timed out.');
        });

        $this->withToken('mock-payroll')
            ->getJson('/api/payroll/v1/referensi-sdm')
            ->assertStatus(503)
            ->assertJsonPath('code', 'F2_SERVICE_UNAVAILABLE')
            ->assertJsonMissingPath('items');
    }

    private function authenticateWithF1(string $role): PayrollActor
    {
        config([
            'services.f1.base_url' => 'http://f1.test',
            'services.f1.verify_path' => '/api/v1/auth/me',
        ]);
        Http::fake([
            'http://f1.test/api/v1/auth/me' => Http::response(['data' => $this->f1Identity($role)]),
        ]);

        $request = Request::create('/', 'GET', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer external-token',
        ]);
        $actor = app(F1AuthService::class)->authenticate($request);
        $this->assertInstanceOf(PayrollActor::class, $actor);

        return $actor;
    }

    private function f1Identity(string $role, string $status = 'AKTIF'): array
    {
        return [
            'akunId' => '019a0001-0000-7000-8000-000000000001',
            'employeeId' => 'EMP-001',
            'nama' => 'Nama Pengguna F-1',
            'kodePeran' => $role,
            'jabatan' => 'Payroll Admin',
            'status' => $status,
        ];
    }

    private function sdmRecord(string $employeeId): array
    {
        return [
            'employeeId' => $employeeId,
            'nomorPegawai' => 'PEG-001',
            'namaLengkap' => 'Karyawan Uji',
            'jabatanId' => 'JAB-001',
            'namaJabatan' => 'Staf Operasional',
            'statusKerja' => 'AKTIF',
        ];
    }
}

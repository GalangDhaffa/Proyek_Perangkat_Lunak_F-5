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
            'services.f1.verify_path' => '/api/v1/auth/me',
            'services.f1.verify_method' => 'get',
            'services.f2.sdm_mode' => 'mock',
            'services.f2.sdm_path' => '/api/v1/referensi/sdm',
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

    public function test_services_config_has_expected_f1_and_f2_defaults(): void
    {
        $servicesConfig = require config_path('services.php');

        $this->assertSame('post', $servicesConfig['f1']['verify_method']);
        $this->assertSame('/api/v1/sdm', $servicesConfig['f2']['sdm_path']);
    }

    public function test_f1_v08_flat_response_uses_post_and_maps_roles_and_fallbacks(): void
    {
        config([
            'services.f1.auth_mode' => 'live',
            'services.f1.base_url' => 'http://f1.test',
            'services.f1.verify_path' => '/auth/verify-token',
            'services.f1.verify_method' => 'post',
        ]);

        Http::fake([
            'http://f1.test/auth/verify-token' => Http::sequence()
                ->push([
                    'valid' => true,
                    'accountId' => 'acc-v08-001',
                    'employeeId' => 'EMP-001',
                    'roleCode' => 'AM',
                    'status' => 'active',
                ], 200)
                ->push([
                    'valid' => true,
                    'accountId' => 'acc-v08-002',
                    'employeeId' => 'EMP-002',
                    'roleCode' => 'CFO',
                    'name' => 'Rina Keuangan',
                    'position' => 'Chief Financial Officer',
                    'status' => 'Aktif',
                ], 200)
                ->push([
                    'valid' => true,
                    'accountId' => 'acc-v08-003',
                    'employeeId' => 'EMP-003',
                    'roleCode' => 'EMPLOYEE',
                    'status' => 'active',
                ], 200)
                ->push([
                    'valid' => true,
                    'accountId' => 'acc-v08-004',
                    'employeeId' => 'EMP-004',
                    'roleCode' => 'SPECIALIST',
                    'status' => 'active',
                ], 200)
                ->push([
                    'valid' => true,
                    'accountId' => 'acc-v08-005',
                    'employeeId' => 'EMP-005',
                    'roleCode' => 'TW',
                    'status' => 'active',
                ], 200)
                ->push([
                    'valid' => true,
                    'accountId' => 'acc-v08-006',
                    'employeeId' => 'EMP-006',
                    'roleCode' => 'TL',
                    'status' => 'active',
                ], 200)
                ->push([
                    'valid' => false,
                ], 200)
                ->push([
                    'valid' => true,
                    'accountId' => 'acc-v08-007',
                    'employeeId' => 'EMP-007',
                    'roleCode' => 'AM',
                    'status' => 'inactive',
                ], 200),
        ]);

        $actorFallback = app(F1AuthService::class)->authenticate(
            Request::create('/', 'GET', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer v08-token-1'])
        );
        $this->assertInstanceOf(PayrollActor::class, $actorFallback);
        $this->assertSame('acc-v08-001', $actorFallback->id);
        $this->assertSame('EMP-001', $actorFallback->employeeId);
        $this->assertSame('petugas_payroll', $actorFallback->role);
        $this->assertSame('AM', $actorFallback->name);
        $this->assertSame('AM', $actorFallback->jobTitle);

        $actorWithDetails = app(F1AuthService::class)->authenticate(
            Request::create('/', 'GET', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer v08-token-2'])
        );
        $this->assertInstanceOf(PayrollActor::class, $actorWithDetails);
        $this->assertSame('petugas_keuangan', $actorWithDetails->role);
        $this->assertSame('Rina Keuangan', $actorWithDetails->name);
        $this->assertSame('Chief Financial Officer', $actorWithDetails->jobTitle);

        foreach ([
            'EMPLOYEE' => 'karyawan',
            'SPECIALIST' => 'tenaga_ahli',
            'TW' => 'karyawan',
            'TL' => 'karyawan',
        ] as $code => $expectedRole) {
            $mapped = app(F1AuthService::class)->authenticate(
                Request::create('/', 'GET', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer v08-'.$code])
            );
            $this->assertInstanceOf(PayrollActor::class, $mapped);
            $this->assertSame($expectedRole, $mapped->role, $code);
        }

        $invalidValidFalse = app(F1AuthService::class)->authenticate(
            Request::create('/', 'GET', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer v08-invalid'])
        );
        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $invalidValidFalse);
        $this->assertSame(401, $invalidValidFalse->status());

        $inactiveResponse = app(F1AuthService::class)->authenticate(
            Request::create('/', 'GET', [], [], [], ['HTTP_AUTHORIZATION' => 'Bearer v08-inactive'])
        );
        $this->assertInstanceOf(\Illuminate\Http\JsonResponse::class, $inactiveResponse);
        $this->assertSame(401, $inactiveResponse->status());

        Http::assertSent(static fn (ClientRequest $sent): bool => $sent->method() === 'POST'
            && $sent->url() === 'http://f1.test/auth/verify-token'
            && $sent->hasHeader('Authorization', 'Bearer v08-token-1'));
    }

    public function test_f2_live_mode_uses_sdm_path_and_accepts_jabatan_fallback(): void
    {
        config([
            'services.f2.sdm_mode' => 'live',
            'services.f2.base_url' => 'http://f2.test',
            'services.f2.sdm_path' => '/api/v1/sdm',
            'services.f2.token' => 'f2-v1-token',
        ]);

        Http::fake([
            'http://f2.test/api/v1/sdm' => Http::response([
                'data' => [
                    [
                        'employeeId' => 'EMP-001',
                        'nomorPegawai' => 'PEG-001',
                        'namaLengkap' => 'Karyawan Live F2',
                        'jabatanId' => 'JAB-010',
                        'jabatan' => 'Payroll Specialist',
                        'statusKerja' => 'AKTIF',
                    ],
                ],
            ], 200),
        ]);

        $this->withToken('mock-payroll')
            ->getJson('/api/payroll/v1/referensi-sdm')
            ->assertOk()
            ->assertJsonPath('source', 'f2')
            ->assertJsonPath('items.0.employeeId', 'EMP-001')
            ->assertJsonPath('items.0.namaJabatan', 'Payroll Specialist');

        Http::assertSent(static fn (ClientRequest $sent): bool => $sent->method() === 'GET'
            && $sent->url() === 'http://f2.test/api/v1/sdm'
            && $sent->hasHeader('Authorization', 'Bearer f2-v1-token'));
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

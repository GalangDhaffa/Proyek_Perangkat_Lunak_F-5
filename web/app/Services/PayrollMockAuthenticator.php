<?php

namespace App\Services;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PayrollMockAuthenticator
{
    private const IDENTITIES = [
        'mock-payroll' => ['test-payroll-officer-001', 'Akun Uji Petugas Payroll', 'petugas_payroll'],
        'mock-petugas-payroll' => ['test-payroll-officer-001', 'Akun Uji Petugas Payroll', 'petugas_payroll'],
        'mock-admin-payroll' => ['test-payroll-admin-001', 'Akun Uji Admin Payroll', 'admin_payroll'],
        'mock-manajemen' => ['test-management-001', 'Akun Uji Manajemen', 'manajemen'],
        'mock-keuangan' => ['test-finance-001', 'Akun Uji Keuangan', 'petugas_keuangan'],
        'mock-e2' => ['test-e2-service-001', 'Akun Uji Layanan E-2', 'layanan_e2'],
        'mock-approver' => ['test-payroll-approver-001', 'Akun Uji Approver Payroll', 'approver_payroll'],
        'mock-pm' => ['test-pm-001', 'Akun Uji Project Manager', 'pm'],
        'mock-project-manager' => ['test-pm-001', 'Akun Uji Project Manager', 'pm'],
        'mock-karyawan' => ['test-employee-001', 'Akun Uji Karyawan', 'karyawan', '01929b4a-5f10-7a22-9d44-3c8f1b2e7a92'],
        'mock-karyawan-2' => ['test-employee-002', 'Akun Uji Karyawan 2', 'karyawan', '01a1193d-2500-7a65-bdb4-5eae1e03177b'],
        'mock-tenaga-ahli' => ['test-expert-001', 'Akun Uji Tenaga Ahli', 'tenaga_ahli'],
    ];

    public function __construct(private readonly F1AuthService $f1AuthService) {}

    public function authenticate(Request $request): PayrollActor|JsonResponse
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            return $this->unauthorized();
        }

        $mode = config('services.f1.auth_mode', 'mock');
        $identity = self::IDENTITIES[$token] ?? null;

        if ($identity !== null && $token === 'mock-karyawan') {
            $identity[3] = (string) env('MOCK_EMPLOYEE_ID_1', '01929b4a-5f10-7a22-9d44-3c8f1b2e7a92');
        } elseif ($identity !== null && $token === 'mock-karyawan-2') {
            $identity[3] = (string) env('MOCK_EMPLOYEE_ID_2', '01a1193d-2500-7a65-bdb4-5eae1e03177b');
        }

        if ($mode === 'mock' || ($mode === 'hybrid' && $identity !== null)) {
            return $identity === null ? $this->unauthorized() : new PayrollActor(...$identity);
        }

        if (in_array($mode, ['hybrid', 'live'], true)) {
            return $this->f1AuthService->authenticate($request);
        }

        return response()->json([
            'code' => 'AUTH_CONFIGURATION_ERROR',
            'message' => 'F1_AUTH_MODE harus bernilai mock, hybrid, atau live.',
            'details' => [],
        ], 500);
    }

    private function unauthorized(): JsonResponse
    {
        return response()->json([
            'code' => 'UNAUTHORIZED',
            'message' => 'Token tidak tersedia atau tidak valid.',
            'details' => [],
        ], 401, [
            'WWW-Authenticate' => 'Bearer',
        ]);
    }
}
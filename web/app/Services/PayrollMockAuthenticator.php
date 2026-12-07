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
        'mock-pm' => ['test-pm-001', 'Akun Uji Project Manager', 'pm'],
        'mock-project-manager' => ['test-pm-001', 'Akun Uji Project Manager', 'pm'],
        'mock-karyawan' => ['test-employee-001', 'Akun Uji Karyawan', 'karyawan'],
        'mock-tenaga-ahli' => ['test-expert-001', 'Akun Uji Tenaga Ahli', 'tenaga_ahli'],
    ];

    public function authenticate(Request $request): PayrollActor|JsonResponse
    {
        $token = $request->bearerToken();
        $identity = $token === null ? null : (self::IDENTITIES[$token] ?? null);

        if ($identity === null) {
            return response()->json([
                'code' => 'UNAUTHORIZED',
                'message' => 'Token tidak tersedia atau tidak valid.',
                'details' => [],
            ], 401, [
                'WWW-Authenticate' => 'Bearer',
            ]);
        }

        return new PayrollActor(...$identity);
    }
}

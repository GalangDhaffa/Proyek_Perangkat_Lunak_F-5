<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class F1AuthService
{
    private const ROLE_MAP = [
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

    public function authenticate(Request $request): PayrollActor|JsonResponse
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            return $this->unauthorized();
        }

        $baseUrl = rtrim((string) config('services.f1.base_url', 'http://localhost:4100'), '/');
        $verifyPath = '/'.ltrim((string) config('services.f1.verify_path', '/api/v1/auth/me'), '/');
        $url = $baseUrl.$verifyPath;

        try {
            $response = Http::acceptJson()
                ->withToken($token)
                ->connectTimeout(3)
                ->timeout(5)
                ->get($url);
        } catch (ConnectionException) {
            Log::warning('Tidak dapat menghubungi layanan autentikasi F-1.', ['url' => $url]);

            return $this->upstreamUnavailable();
        }

        if ($response->status() === 401 || $response->status() === 403) {
            return $this->unauthorized();
        }

        if (! $response->successful()) {
            Log::warning('Layanan autentikasi F-1 mengembalikan status gagal.', [
                'http_status' => $response->status(),
            ]);

            return $response->serverError()
                ? $this->upstreamUnavailable()
                : $this->upstreamError();
        }

        $identity = $response->json('data');
        if (! $this->hasValidIdentityShape($identity)) {
            Log::warning('Layanan autentikasi F-1 mengembalikan payload yang tidak sesuai kontrak.');

            return $this->upstreamError();
        }

        if (strtoupper($identity['status']) !== 'AKTIF') {
            return $this->unauthorized();
        }

        $role = self::ROLE_MAP[strtoupper(trim($identity['kodePeran']))] ?? null;
        if ($role === null) {
            return response()->json([
                'code' => 'FORBIDDEN',
                'message' => 'Peran akun F-1 belum dipetakan ke peran payroll F-5.',
                'details' => [],
            ], 403);
        }

        return new PayrollActor(
            $identity['akunId'],
            $identity['nama'],
            $role,
            $identity['employeeId'],
            $identity['jabatan'],
        );
    }

    private function hasValidIdentityShape(mixed $identity): bool
    {
        if (! is_array($identity)) {
            return false;
        }

        foreach (['akunId', 'employeeId', 'nama', 'kodePeran', 'jabatan', 'status'] as $field) {
            if (! isset($identity[$field]) || ! is_string($identity[$field]) || trim($identity[$field]) === '') {
                return false;
            }
        }

        return true;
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

    private function upstreamError(): JsonResponse
    {
        return response()->json([
            'code' => 'F1_UPSTREAM_ERROR',
            'message' => 'Respons layanan autentikasi F-1 tidak dapat diproses.',
            'details' => [],
        ], 502);
    }

    private function upstreamUnavailable(): JsonResponse
    {
        return response()->json([
            'code' => 'F1_SERVICE_UNAVAILABLE',
            'message' => 'Layanan autentikasi F-1 tidak dapat dihubungi.',
            'details' => [],
        ], 503);
    }
}

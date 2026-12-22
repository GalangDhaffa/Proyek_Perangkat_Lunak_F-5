<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class F3AttendanceService
{
    private string $baseUrl;
    private string $token;
    private int $timeout;
    private int $connectTimeout;

    public function __construct()
    {
        $this->baseUrl = rtrim((string) config('services.f3.base_url', 'http://127.0.0.1:8084'), '/');
        $this->token = trim((string) config('services.f3.token', ''));
        $this->timeout = (int) config('services.f3.timeout', 5);
        $this->connectTimeout = (int) config('services.f3.connect_timeout', 3);
    }

    public function getAttendanceRecap(string $month, ?string $employeeId = null, ?string $bearerToken = null): array
    {
        $url = "{$this->baseUrl}/api/v1/attendance/recap";
        $query = ['month' => $month];
        if ($employeeId !== null && $employeeId !== '') {
            $query['employee_id'] = $employeeId;
        }

        // Di mode lokal F-3 (APP_ENV=local), kosongkan F3_TOKEN agar tidak ditolak verifyJwt().
        // Saat terhubung F-1 live, isi F3_TOKEN dengan JWT F-1 atau kirim JWT di header.
        $tokenToUse = $this->token !== '' ? $this->token : trim((string) $bearerToken);
        $headers = ['Accept' => 'application/json'];
        if ($tokenToUse !== '' && ! str_starts_with($tokenToUse, 'mock-')) {
            $headers['Authorization'] = 'Bearer ' . $tokenToUse;
        }

        try {
            $response = Http::withHeaders($headers)
                ->connectTimeout($this->connectTimeout)
                ->timeout($this->timeout)
                ->get($url, $query);

            Log::info('Pemanggilan API F-3 attendance/recap', [
                'month' => $month,
                'employee_id' => $employeeId,
                'status_http' => $response->status(),
            ]);

            if ($response->successful()) {
                $payload = $response->json('data') ?? [];
                return [
                    'ok' => true,
                    'status' => 200,
                    'data' => [
                        'month' => $payload['month'] ?? $month,
                        'workingDays' => (int) ($payload['working_days'] ?? 0),
                        'present' => (int) ($payload['present'] ?? 0),
                        'late' => (int) ($payload['late'] ?? 0),
                        'absent' => (int) ($payload['absent'] ?? 0),
                        'records' => $payload['records'] ?? [],
                    ],
                ];
            }

            return [
                'ok' => false,
                'status' => $response->status(),
                'code' => $response->status() === 401 ? 'F3_UNAUTHORIZED' : 'F3_UPSTREAM_ERROR',
                'message' => $response->json('message') ?? 'Gagal mengambil rekap presensi dari F-3.',
            ];
        } catch (ConnectionException) {
            return [
                'ok' => false,
                'status' => 503,
                'code' => 'F3_UNAVAILABLE',
                'message' => 'Layanan presensi F-3 tidak dapat dihubungi pada ' . $this->baseUrl,
            ];
        }
    }
}
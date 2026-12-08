<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

final class F2SdmService
{
    private const SDM_FIELDS = [
        'employeeId',
        'nomorPegawai',
        'namaLengkap',
        'jabatanId',
        'namaJabatan',
        'statusKerja',
    ];

    public function getReference(): array|JsonResponse
    {
        $mode = config('services.f2.sdm_mode', 'mock');
        if ($mode === 'mock') {
            return [
                'source' => 'seed_mock',
                'items' => $this->mockItems(),
            ];
        }

        if ($mode !== 'live') {
            return response()->json([
                'code' => 'SDM_CONFIGURATION_ERROR',
                'message' => 'F2_SDM_MODE harus bernilai mock atau live.',
                'details' => [],
            ], 500);
        }

        return $this->fetchLiveReference();
    }

    private function fetchLiveReference(): array|JsonResponse
    {
        $baseUrl = rtrim((string) config('services.f2.base_url', 'http://localhost:8080'), '/');
        $sdmPath = '/'.ltrim((string) config('services.f2.sdm_path', '/api/v1/sdm'), '/');
        $url = $baseUrl.$sdmPath;
        $token = (string) config('services.f2.token', '');

        try {
            $request = Http::acceptJson()
                ->connectTimeout(3)
                ->timeout(5);

            if ($token !== '') {
                $request = $request->withToken($token);
            }

            $response = $request->get($url);
        } catch (ConnectionException) {
            Log::warning('Tidak dapat menghubungi layanan referensi SDM F-2.', ['url' => $url]);

            return $this->serviceUnavailable();
        }

        if (! $response->successful()) {
            Log::warning('Layanan referensi SDM F-2 mengembalikan status gagal.', [
                'http_status' => $response->status(),
            ]);

            return $response->serverError()
                ? $this->serviceUnavailable()
                : $this->upstreamError();
        }

        $body = $response->json();
        $items = is_array($body) ? ($body['data'] ?? $body['items'] ?? null) : null;
        $normalized = $this->normalizeItems($items);
        if ($normalized === null) {
            Log::warning('Layanan referensi SDM F-2 mengembalikan payload yang tidak sesuai kontrak.');

            return $this->upstreamError();
        }

        return [
            'source' => 'f2',
            'items' => $normalized,
        ];
    }

    private function normalizeItems(mixed $items): ?array
    {
        if (! is_array($items) || ! array_is_list($items)) {
            return null;
        }

        $normalized = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                return null;
            }

            $row = [];
            foreach (self::SDM_FIELDS as $field) {
                $value = $field === 'namaJabatan'
                    ? ($item['namaJabatan'] ?? $item['jabatan'] ?? null)
                    : ($item[$field] ?? null);

                if (! is_string($value) || trim($value) === '') {
                    return null;
                }
                $row[$field] = $value;
            }

            $normalized[] = $row;
        }

        return $normalized;
    }

    private function mockItems(): array
    {
        return [
            [
                'employeeId' => '01a1193d-2500-7a65-bdb4-5eae1e03176a',
                'nomorPegawai' => 'PEG-001',
                'namaLengkap' => 'Karyawan Demo 1',
                'jabatanId' => 'JAB-001',
                'namaJabatan' => 'Staf Operasional',
                'statusKerja' => 'AKTIF',
            ],
            [
                'employeeId' => '01a1193d-2500-7a65-bdb4-5eae1e03177b',
                'nomorPegawai' => 'PEG-002',
                'namaLengkap' => 'Karyawan Demo 2',
                'jabatanId' => 'JAB-002',
                'namaJabatan' => 'Staf Payroll',
                'statusKerja' => 'AKTIF',
            ],
        ];
    }

    private function upstreamError(): JsonResponse
    {
        return response()->json([
            'code' => 'F2_UPSTREAM_ERROR',
            'message' => 'Respons layanan referensi SDM F-2 tidak dapat diproses.',
            'details' => [],
        ], 502);
    }

    private function serviceUnavailable(): JsonResponse
    {
        return response()->json([
            'code' => 'F2_SERVICE_UNAVAILABLE',
            'message' => 'Layanan referensi SDM F-2 tidak dapat dihubungi.',
            'details' => [],
        ], 503);
    }
}

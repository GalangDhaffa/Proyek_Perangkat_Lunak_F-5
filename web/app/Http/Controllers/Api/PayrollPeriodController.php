<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PayrollPeriod;
use App\Services\F4LeaveService;
use App\Services\F3AttendanceService;
use App\Services\PayrollAuditLogger;
use App\Services\PayrollMockAuthenticator;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PayrollPeriodController extends Controller
{

    public function getAttendanceRecap(Request $request, string $periodeId, F3AttendanceService $f3Service)
    {
        $period = PayrollPeriod::find($periodeId);
        if (! $period) {
            return response()->json([
                'code' => 'PERIODE_NOT_FOUND',
                'message' => 'Periode payroll tidak ditemukan.',
                'details' => [],
            ], 404);
        }

        $month = $period->tanggal_mulai?->format('Y-m') ?? now()->format('Y-m');
        $employeeId = $request->query('employeeId') ?? $request->query('employee_id');
        $result = $f3Service->getAttendanceRecap($month, $employeeId, $request->bearerToken());

        if (! $result['ok']) {
            return response()->json([
                'code' => $result['code'],
                'message' => $result['message'],
                'details' => [],
            ], $result['status'] >= 400 ? $result['status'] : 503);
        }

        return response()->json([
            'status' => 'success',
            'periodeId' => $period->id,
            'namaPeriode' => $period->nama_periode,
            'sumber' => 'F-3',
            'data' => $result['data'],
        ], 200);
    }

    public function __construct(
        private readonly PayrollMockAuthenticator $authenticator,
        private readonly PayrollAuditLogger $auditLogger,
    ) {}

    private const ALLOWED_READ_ROLES = [
        'petugas_payroll',
        'admin_payroll',
        'approver_payroll',
        'manajemen',
        'petugas_keuangan',
        'layanan_e2',
    ];

    private const ALLOWED_WRITE_ROLES = [
        'petugas_payroll',
        'admin_payroll',
    ];

    private const LOCKED_PERIOD_STATUSES = [
        'Menunggu Persetujuan',
        'Disetujui',
    ];

    private const CANONICAL_FIELDS = [
        'tanggalMulai',
        'tanggalAkhir',
        'tanggalPembayaran',
    ];

    /**
     * GET /api/payroll/v1/periode
     * Mengambil daftar periode payroll dari database.
     */
    public function index(Request $request): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::ALLOWED_READ_ROLES, true)) {
            return $this->forbidden('Pemanggil tidak memiliki izin membaca daftar periode payroll.');
        }

        $periods = PayrollPeriod::orderBy('tanggal_mulai', 'desc')->get();

        return response()->json([
            'data' => $periods->map->toResponseArray()->values()->all(),
            'total' => $periods->count(),
        ], 200);
    }

    /**
     * GET /api/payroll/v1/periode/{periodeId}
     * Membaca detail record periode payroll dari database berdasarkan UUID.
     */
    public function show(Request $request, string $periodeId): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::ALLOWED_READ_ROLES, true)) {
            return $this->forbidden('Pemanggil tidak memiliki izin membaca detail periode payroll.');
        }

        if (! $this->isValidUuid($periodeId)) {
            return $this->invalidPeriodId();
        }

        $period = $this->findPeriod($periodeId);
        if ($period === null) {
            return $this->periodNotFound();
        }

        return response()->json($period->toResponseArray(), 200);
    }

    /**
     * POST /api/payroll/v1/periode
     * Membuat periode payroll baru ke database. Ketiga tanggal wajib diisi.
     */
    public function store(Request $request): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::ALLOWED_WRITE_ROLES, true)) {
            return $this->forbidden('Hanya petugas atau admin payroll yang memiliki izin membuat periode payroll.');
        }

        $rawInput = $request->all();

        // Tolak field tambahan di luar skema kanonikal
        $extraKeys = array_diff(array_keys($rawInput), self::CANONICAL_FIELDS);
        if (! empty($extraKeys)) {
            return $this->validationError(array_map(fn ($k) => [
                'field' => (string) $k,
                'message' => "Field '$k' tidak diizinkan.",
            ], array_values($extraKeys)));
        }

        $errors = $this->validateStorePayload($rawInput);
        if (! empty($errors)) {
            return $this->validationError($errors);
        }

        $mulai = (string) $rawInput['tanggalMulai'];
        $akhir = (string) $rawInput['tanggalAkhir'];
        $bayar = (string) $rawInput['tanggalPembayaran'];

        $uuid = (string) Str::uuid();

        $period = DB::transaction(function () use ($uuid, $mulai, $akhir, $bayar) {
            return PayrollPeriod::create([
                'id' => $uuid,
                'uuid' => $uuid,
                'nama_periode' => PayrollPeriod::generateNamaPeriode($mulai),
                'tanggal_mulai' => $mulai,
                'tanggal_akhir' => $akhir,
                'tanggal_pembayaran' => $bayar,
                'status' => 'Draf',
            ]);
        });

        return response()->json($period->fresh()->toResponseArray(), 201);
    }

    /**
     * PUT /api/payroll/v1/periode/{periodeId}
     * Memperbarui seluruh field tanggal pada record yang sama (idempotent replace).
     */
    public function updateFull(Request $request, string $periodeId): JsonResponse
    {
        return $this->handleUpdate($request, $periodeId, false);
    }

    /**
     * PATCH /api/payroll/v1/periode/{periodeId}
     * Memperbarui record periode payroll (pembaruan parsial).
     */
    public function updatePartial(Request $request, string $periodeId): JsonResponse
    {
        return $this->handleUpdate($request, $periodeId, true);
    }

    /**
     * Handler update untuk PUT (seluruh field wajib) dan PATCH (parsial dengan validasi keadaan akhir).
     */
    private function handleUpdate(Request $request, string $periodeId, bool $isPatch): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::ALLOWED_WRITE_ROLES, true)) {
            return $this->forbidden('Hanya petugas atau admin payroll yang memiliki izin mengubah periode payroll.');
        }

        if (! $this->isValidUuid($periodeId)) {
            return $this->invalidPeriodId();
        }

        $period = $this->findPeriod($periodeId);
        if ($period === null) {
            return $this->periodNotFound();
        }

        if (in_array($period->status, self::LOCKED_PERIOD_STATUSES, true)) {
            return $this->periodLocked($period);
        }

        $rawInput = $request->all();

        // Tolak field tambahan di luar skema kanonikal
        $extraKeys = array_diff(array_keys($rawInput), self::CANONICAL_FIELDS);
        if (! empty($extraKeys)) {
            return $this->validationError(array_map(fn ($k) => [
                'field' => (string) $k,
                'message' => "Field '$k' tidak diizinkan.",
            ], array_values($extraKeys)));
        }

        if ($isPatch) {
            // PATCH wajib mengirim minimal satu field kanonikal
            $providedKeys = array_intersect(array_keys($rawInput), self::CANONICAL_FIELDS);
            if (empty($providedKeys)) {
                return $this->validationError([
                    [
                        'field' => 'form',
                        'message' => 'Minimal satu field tanggal (tanggalMulai, tanggalAkhir, atau tanggalPembayaran) harus disertakan.',
                    ],
                ]);
            }
            $errors = $this->validatePatchPayload($rawInput, $period);
        } else {
            // PUT mewajibkan ketiga tanggal
            $errors = $this->validateStorePayload($rawInput);
        }

        if (! empty($errors)) {
            return $this->validationError($errors);
        }

        $existingMulai = $period->tanggal_mulai ? Carbon::parse($period->tanggal_mulai)->format('Y-m-d') : null;
        $existingAkhir = $period->tanggal_akhir ? Carbon::parse($period->tanggal_akhir)->format('Y-m-d') : null;
        $existingBayar = $period->tanggal_pembayaran ? Carbon::parse($period->tanggal_pembayaran)->format('Y-m-d') : null;

        $mulai = array_key_exists('tanggalMulai', $rawInput) ? (string) $rawInput['tanggalMulai'] : $existingMulai;
        $akhir = array_key_exists('tanggalAkhir', $rawInput) ? (string) $rawInput['tanggalAkhir'] : $existingAkhir;
        $bayar = array_key_exists('tanggalPembayaran', $rawInput) ? (string) $rawInput['tanggalPembayaran'] : $existingBayar;

        [$period, $requestId] = DB::transaction(function () use ($period, $mulai, $akhir, $bayar, $request, $actor): array {
            $period = PayrollPeriod::query()
                ->whereKey($period->getKey())
                ->lockForUpdate()
                ->firstOrFail();
            $before = $this->periodDateValues($period);
            $period->fill([
                'tanggal_mulai' => $mulai,
                'tanggal_akhir' => $akhir,
                'tanggal_pembayaran' => $bayar,
                'nama_periode' => PayrollPeriod::generateNamaPeriode($mulai),
            ]);
            $after = $this->periodDateValues($period);
            $requestId = null;

            if ($before !== $after) {
                $period->save();
                $requestId = $this->auditLogger->record(
                    $request,
                    $actor,
                    'periode.tanggal_diperbarui',
                    'PeriodePayroll',
                    $period->uuid ?: $period->id,
                    $before,
                    $after,
                );
            }

            return [$period, $requestId];
        });

        $headers = $requestId === null ? [] : ['X-Request-Id' => $requestId];

        return response()->json($period->fresh()->toResponseArray(), 200, $headers);
    }

    /**
     * GET /api/payroll/v1/periode/{periodeId}/cuti?employeeId=EMP-001
     * Mengambil data cuti karyawan pada periode payroll tersimpan dari layanan F-4.
     */
    public function getLeaveStatus(Request $request, string $periodeId, F4LeaveService $leaveService): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::ALLOWED_WRITE_ROLES, true)) {
            return $this->forbidden('Hanya petugas atau admin payroll yang memiliki izin mengambil data cuti karyawan.');
        }

        if (! $this->isValidUuid($periodeId)) {
            return $this->invalidPeriodId();
        }

        $period = $this->findPeriod($periodeId);
        if ($period === null) {
            return $this->periodNotFound();
        }

        $employeeId = $request->query('employeeId');
        if ($employeeId === null || trim((string) $employeeId) === '') {
            return response()->json([
                'code' => 'VALIDATION_ERROR',
                'message' => 'Parameter employeeId wajib diisi.',
                'details' => [
                    [
                        'field' => 'employeeId',
                        'message' => 'ID karyawan wajib diisi (contoh: EMP-001).',
                    ],
                ],
            ], 400);
        }

        $employeeId = trim((string) $employeeId);
        if (! preg_match('/^[A-Za-z0-9-]+$/', $employeeId) || strlen($employeeId) > 64) {
            return response()->json([
                'code' => 'INVALID_EMPLOYEE_ID',
                'message' => 'employeeId tidak valid. Gunakan format ID referensi karyawan yang benar, contoh EMP-001.',
                'details' => [
                    [
                        'field' => 'employeeId',
                        'message' => 'Format employeeId hanya boleh berisi huruf, angka, dan tanda hubung maksimal 64 karakter.',
                    ],
                ],
            ], 400);
        }

        $from = $period->tanggal_mulai ? Carbon::parse($period->tanggal_mulai)->format('Y-m-d') : null;
        $to = $period->tanggal_akhir ? Carbon::parse($period->tanggal_akhir)->format('Y-m-d') : null;

        if (empty($from) || empty($to)) {
            return response()->json([
                'code' => 'INVALID_PERIODE_DATES',
                'message' => 'Tanggal periode belum lengkap pada database.',
                'details' => [],
            ], 400);
        }

        if ($to < $from) {
            return response()->json([
                'code' => 'INVALID_DATE_RANGE',
                'message' => 'Tanggal akhir periode tidak boleh sebelum tanggal mulai.',
                'details' => [],
            ], 400);
        }

        $startDate = Carbon::parse($from);
        $endDate = Carbon::parse($to);
        $diffDaysInclusive = $startDate->diffInDays($endDate) + 1;

        if ($diffDaysInclusive > 31) {
            return response()->json([
                'code' => 'RANGE_TOO_LONG',
                'message' => "Rentang tanggal periode ({$diffDaysInclusive} hari) melebihi batas maksimal 31 hari inklusif layanan F-4.",
                'details' => [
                    [
                        'field' => 'rentangTanggal',
                        'message' => 'Layanan F-4 membatasi rentang tanggal status cuti maksimal 31 hari inklusif.',
                    ],
                ],
            ], 400);
        }

        $result = $leaveService->getLeaveStatus($employeeId, $from, $to);

        if (! $result['success']) {
            return response()->json([
                'code' => $result['code'] ?? 'UPSTREAM_ERROR',
                'message' => $result['message'] ?? 'Gagal mengambil data cuti dari layanan F-4.',
                'details' => [],
            ], $result['status'] ?? 503);
        }

        $items = $result['data']['items'] ?? [];
        $totalHariCuti = array_sum(array_column($items, 'workingDaysInRange'));

        return response()->json([
            'periodeId' => (string) ($period->uuid ?: $period->id),
            'namaPeriode' => $period->nama_periode ?: PayrollPeriod::generateNamaPeriode($period->tanggal_mulai),
            'tanggalMulai' => $from,
            'tanggalAkhir' => $to,
            'employeeId' => $employeeId,
            'from' => $from,
            'to' => $to,
            'items' => $items,
            'totalCuti' => count($items),
            'totalHariCuti' => (int) $totalHariCuti,
        ], 200);
    }

    /**
     * Validasi pembuatan periode (POST) atau update penuh (PUT).
     */
    private function validateStorePayload(array $input): array
    {
        $details = [];

        // 1. Tanggal mulai
        $mulaiErr = $this->validateDateField($input, 'tanggalMulai', 'Tanggal mulai', true);
        if ($mulaiErr !== null) {
            $details[] = $mulaiErr;
        }

        // 2. Tanggal akhir
        $akhirErr = $this->validateDateField($input, 'tanggalAkhir', 'Tanggal akhir', true);
        if ($akhirErr !== null) {
            $details[] = $akhirErr;
        }

        // 3. Tanggal pembayaran
        $bayarErr = $this->validateDateField($input, 'tanggalPembayaran', 'Tanggal pembayaran', true);
        if ($bayarErr !== null) {
            $details[] = $bayarErr;
        }

        // 4. Urutan tanggal (tanggal akhir tidak boleh sebelum tanggal mulai)
        $hasMulaiErr = collect($details)->contains('field', 'tanggalMulai');
        $hasAkhirErr = collect($details)->contains('field', 'tanggalAkhir');

        if (! $hasMulaiErr && ! $hasAkhirErr) {
            $mulai = (string) $input['tanggalMulai'];
            $akhir = (string) $input['tanggalAkhir'];
            if ($akhir < $mulai) {
                $details[] = [
                    'field' => 'tanggalAkhir',
                    'message' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
                ];
            }
        }

        return $details;
    }

    /**
     * Validasi pembaruan parsial periode (PATCH).
     */
    private function validatePatchPayload(array $input, PayrollPeriod $current): array
    {
        $details = [];

        $existingMulai = $current->tanggal_mulai ? Carbon::parse($current->tanggal_mulai)->format('Y-m-d') : null;
        $existingAkhir = $current->tanggal_akhir ? Carbon::parse($current->tanggal_akhir)->format('Y-m-d') : null;

        $finalMulai = $existingMulai;
        $finalAkhir = $existingAkhir;

        if (array_key_exists('tanggalMulai', $input)) {
            $err = $this->validateDateField($input, 'tanggalMulai', 'Tanggal mulai', false);
            if ($err !== null) {
                $details[] = $err;
            } else {
                $finalMulai = (string) $input['tanggalMulai'];
            }
        }

        if (array_key_exists('tanggalAkhir', $input)) {
            $err = $this->validateDateField($input, 'tanggalAkhir', 'Tanggal akhir', false);
            if ($err !== null) {
                $details[] = $err;
            } else {
                $finalAkhir = (string) $input['tanggalAkhir'];
            }
        }

        if (array_key_exists('tanggalPembayaran', $input)) {
            $err = $this->validateDateField($input, 'tanggalPembayaran', 'Tanggal pembayaran', false);
            if ($err !== null) {
                $details[] = $err;
            }
        }

        // Validasi keadaan akhir
        $hasMulaiErr = collect($details)->contains('field', 'tanggalMulai');
        $hasAkhirErr = collect($details)->contains('field', 'tanggalAkhir');

        if (! $hasMulaiErr && ! $hasAkhirErr && $finalAkhir !== null && $finalMulai !== null && $finalAkhir < $finalMulai) {
            $details[] = [
                'field' => 'tanggalAkhir',
                'message' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.',
            ];
        }

        return $details;
    }

    /**
     * Validasi tipe data dan kalender untuk field tanggal.
     */
    private function validateDateField(array $input, string $field, string $label, bool $required): ?array
    {
        if (! array_key_exists($field, $input)) {
            return $required ? [
                'field' => $field,
                'message' => "$label wajib diisi.",
            ] : null;
        }

        $raw = $input[$field];

        // Harus berupa string, bukan array/object/boolean/angka/null
        if (! is_string($raw)) {
            return [
                'field' => $field,
                'message' => "$label tidak valid. Gunakan format string YYYY-MM-DD.",
            ];
        }

        $val = trim($raw);

        if ($val === '') {
            return [
                'field' => $field,
                'message' => "$label wajib diisi.",
            ];
        }

        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $val)) {
            return [
                'field' => $field,
                'message' => "$label tidak valid. Gunakan format YYYY-MM-DD.",
            ];
        }

        [$y, $m, $d] = explode('-', $val);
        if (! checkdate((int) $m, (int) $d, (int) $y)) {
            return [
                'field' => $field,
                'message' => "$label tidak valid.",
            ];
        }

        return null;
    }

    private function isValidUuid(string $val): bool
    {
        return preg_match('/^[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}$/', $val) === 1;
    }

    private function findPeriod(string $id): ?PayrollPeriod
    {
        $normalized = strtolower($id);

        return PayrollPeriod::whereRaw('LOWER(id) = ?', [$normalized])
            ->orWhereRaw('LOWER(uuid) = ?', [$normalized])
            ->first();
    }

    private function periodDateValues(PayrollPeriod $period): array
    {
        return [
            'tanggalMulai' => $period->tanggal_mulai ? Carbon::parse($period->tanggal_mulai)->format('Y-m-d') : null,
            'tanggalAkhir' => $period->tanggal_akhir ? Carbon::parse($period->tanggal_akhir)->format('Y-m-d') : null,
            'tanggalPembayaran' => $period->tanggal_pembayaran ? Carbon::parse($period->tanggal_pembayaran)->format('Y-m-d') : null,
        ];
    }

    private function forbidden(string $message = 'Pemanggil tidak memiliki izin untuk operasi ini.'): JsonResponse
    {
        return response()->json([
            'code' => 'FORBIDDEN',
            'message' => $message,
            'details' => [],
        ], 403);
    }

    private function invalidPeriodId(): JsonResponse
    {
        return response()->json([
            'code' => 'INVALID_PERIODE_ID',
            'message' => 'ID periode tidak valid. Gunakan format UUID yang benar.',
            'details' => [
                [
                    'field' => 'periodeId',
                    'message' => 'Gunakan satu UUID dalam format 8-4-4-4-12.',
                ],
            ],
        ], 400);
    }

    private function periodNotFound(): JsonResponse
    {
        return response()->json([
            'code' => 'PERIODE_NOT_FOUND',
            'message' => 'Periode payroll tidak ditemukan.',
            'details' => [
                [
                    'field' => 'periodeId',
                    'message' => 'UUID periode tidak dikenal di database.',
                ],
            ],
        ], 404);
    }

    private function periodLocked(PayrollPeriod $period): JsonResponse
    {
        return response()->json([
            'code' => 'PERIODE_LOCKED',
            'message' => "Tanggal periode tidak dapat diubah karena periode berstatus '{$period->status}'.",
            'details' => [
                [
                    'field' => 'status',
                    'message' => 'Perubahan tanggal hanya diizinkan sebelum periode diajukan atau disetujui.',
                ],
            ],
        ], 409);
    }

    private function validationError(array $details): JsonResponse
    {
        return response()->json([
            'code' => 'VALIDATION_ERROR',
            'message' => 'Data periode yang dikirimkan tidak valid.',
            'details' => $details,
        ], 422);
    }
}

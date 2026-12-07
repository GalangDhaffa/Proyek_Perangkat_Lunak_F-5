<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PayrollComponent;
use App\Models\PayrollPeriod;
use App\Models\PayrollSlip;
use App\Models\PayrollSlipVersion;
use App\Services\PayrollActor;
use App\Services\PayrollAuditLogger;
use App\Services\PayrollCalculationService;
use App\Services\PayrollMockAuthenticator;
use App\Services\SimpleSlipPdfGenerator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use LogicException;

class PayrollSlipController extends Controller
{
    private const PAYROLL_ROLES = ['petugas_payroll', 'admin_payroll'];

    private const READ_ROLES = [
        'karyawan',
        'petugas_payroll',
        'admin_payroll',
        'approver_payroll',
        'manajemen',
        'petugas_keuangan',
    ];

    public function __construct(
        private readonly PayrollMockAuthenticator $authenticator,
        private readonly PayrollAuditLogger $auditLogger,
        private readonly PayrollCalculationService $calculationService,
        private readonly SimpleSlipPdfGenerator $pdfGenerator,
    ) {}

    public function issue(Request $request, string $id): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::PAYROLL_ROLES, true)) {
            return $this->forbidden();
        }

        $period = $this->findPeriod($id);
        if ($period instanceof JsonResponse) {
            return $period;
        }

        $result = DB::transaction(function () use ($period, $request, $actor): array {
            $lockedPeriod = PayrollPeriod::query()->whereKey($period->id)->lockForUpdate()->firstOrFail();
            if ($lockedPeriod->status !== 'Disetujui') {
                return ['error' => $this->conflict('Slip hanya dapat diterbitkan untuk periode Disetujui.')];
            }

            if (PayrollSlip::query()->where('payroll_period_id', $lockedPeriod->id)->exists()) {
                return ['error' => response()->json([
                    'code' => 'SLIP_ALREADY_ISSUED',
                    'message' => 'Slip untuk periode ini sudah diterbitkan. Gunakan endpoint koreksi untuk membuat versi baru.',
                    'details' => [],
                ], 409)];
            }

            $components = PayrollComponent::query()
                ->where('payroll_period_id', $lockedPeriod->id)
                ->orderBy('employee_id')
                ->lockForUpdate()
                ->get();

            if ($components->isEmpty()) {
                return ['error' => response()->json([
                    'code' => 'PAYROLL_COMPONENTS_REQUIRED',
                    'message' => 'Periode belum memiliki komponen payroll untuk menerbitkan slip.',
                    'details' => [],
                ], 409)];
            }

            $createdSlips = [];
            foreach ($components as $component) {
                $slip = PayrollSlip::query()->create([
                    'payroll_period_id' => $lockedPeriod->id,
                    'employee_id' => $component->employee_id,
                    'current_version' => 1,
                ]);
                $version = $slip->versions()->create([
                    'version' => 1,
                    'status' => 'Aktif',
                    'snapshot_json' => $this->createSnapshot($lockedPeriod, $component),
                ]);
                $createdSlips[] = [$slip, $version];
            }

            $requestId = $this->auditLogger->record(
                $request,
                $actor,
                'payroll_slip.diterbitkan',
                'PeriodePayroll',
                $lockedPeriod->id,
                null,
                [
                    'jumlahSlip' => count($createdSlips),
                    'slipIds' => array_map(static fn (array $entry): string => (string) $entry[0]->id, $createdSlips),
                ],
            );

            return [
                'createdSlips' => $createdSlips,
                'requestId' => $requestId,
            ];
        });

        if (isset($result['error'])) {
            return $result['error'];
        }

        return response()->json([
            'data' => array_map(
                fn (array $entry): array => $this->payload($entry[0], $entry[1]),
                $result['createdSlips'],
            ),
            'total' => count($result['createdSlips']),
        ], 201, ['X-Request-Id' => $result['requestId']]);
    }

    public function correct(Request $request, string $slipId): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::PAYROLL_ROLES, true)) {
            return $this->forbidden();
        }

        $unknownFields = array_diff(array_keys($request->all()), ['alasanKoreksi']);
        if ($unknownFields !== []) {
            return $this->validationError(array_map(
                static fn (string $field): array => [
                    'field' => $field,
                    'message' => "Field '$field' tidak diizinkan.",
                ],
                array_values($unknownFields),
            ));
        }

        $validator = Validator::make($request->all(), [
            'alasanKoreksi' => ['required', 'string', 'max:2000'],
        ]);
        if ($validator->fails()) {
            return $this->validationError($this->validationDetails($validator->errors()->messages()));
        }

        $slip = PayrollSlip::query()->find($slipId);
        if ($slip === null) {
            return $this->notFound();
        }

        [$updatedSlip, $version, $requestId, $error] = DB::transaction(function () use ($slip, $validator, $request, $actor): array {
            $lockedSlip = PayrollSlip::query()->whereKey($slip->id)->lockForUpdate()->firstOrFail();
            $period = PayrollPeriod::query()->whereKey($lockedSlip->payroll_period_id)->lockForUpdate()->firstOrFail();
            if ($period->status !== 'Disetujui') {
                return [null, null, null, $this->conflict('Slip hanya dapat dikoreksi untuk periode Disetujui.')];
            }

            $component = PayrollComponent::query()
                ->where('payroll_period_id', $period->id)
                ->where('employee_id', $lockedSlip->employee_id)
                ->lockForUpdate()
                ->first();
            if ($component === null) {
                return [null, null, null, response()->json([
                    'code' => 'PAYROLL_COMPONENTS_REQUIRED',
                    'message' => 'Komponen payroll untuk slip ini tidak ditemukan.',
                    'details' => [],
                ], 409)];
            }

            $previousVersion = $lockedSlip->versions()
                ->where('version', $lockedSlip->current_version)
                ->lockForUpdate()
                ->first();
            if ($previousVersion === null) {
                throw new LogicException('Current payroll slip version is missing.');
            }

            $previousVersion->status = 'Digantikan';
            $previousVersion->save();
            $nextVersion = $lockedSlip->current_version + 1;
            $version = $lockedSlip->versions()->create([
                'version' => $nextVersion,
                'status' => 'Aktif',
                'snapshot_json' => $this->createSnapshot($period, $component),
                'alasan_koreksi' => $validator->validated()['alasanKoreksi'],
            ]);
            $lockedSlip->current_version = $nextVersion;
            $lockedSlip->save();

            $requestId = $this->auditLogger->record(
                $request,
                $actor,
                'payroll_slip.dikoreksi',
                'PayrollSlip',
                $lockedSlip->id,
                ['versi' => $previousVersion->version],
                [
                    'versi' => $nextVersion,
                    'alasanKoreksi' => $validator->validated()['alasanKoreksi'],
                ],
                ['periodeId' => (string) $period->id, 'employeeId' => $lockedSlip->employee_id],
            );

            return [$lockedSlip, $version, $requestId, null];
        });

        if ($error instanceof JsonResponse) {
            return $error;
        }

        return response()->json($this->payload($updatedSlip, $version), 200, ['X-Request-Id' => $requestId]);
    }

    public function index(Request $request): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::READ_ROLES, true)) {
            return $this->forbidden();
        }

        $query = PayrollSlip::query()
            ->with(['versions' => static fn ($builder) => $builder->where('status', 'Aktif')])
            ->orderByDesc('created_at');

        if ($actor->role === 'karyawan') {
            if ($actor->employeeId === null || trim($actor->employeeId) === '') {
                return $this->forbidden();
            }
            $query->where('employee_id', $actor->employeeId);
        }

        $slips = $query->get();

        return response()->json([
            'data' => $slips->map(function (PayrollSlip $slip): array {
                return $this->payload($slip, $this->currentVersion($slip));
            })->values()->all(),
            'total' => $slips->count(),
        ]);
    }

    public function show(Request $request, string $slipId): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        $slip = PayrollSlip::query()->with('versions')->find($slipId);
        if ($slip === null) {
            return $this->notFound();
        }

        $authorizationError = $this->authorizeRead($actor, $slip);
        if ($authorizationError !== null) {
            return $authorizationError;
        }

        return response()->json($this->payload($slip, $this->currentVersion($slip)));
    }

    public function pdf(Request $request, string $slipId)
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        $slip = PayrollSlip::query()->with('versions')->find($slipId);
        if ($slip === null) {
            return $this->notFound();
        }

        $authorizationError = $this->authorizeRead($actor, $slip);
        if ($authorizationError !== null) {
            return $authorizationError;
        }

        $version = $this->currentVersion($slip);
        $pdf = $this->pdfGenerator->generate($version->snapshot_json);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="slip-'.$slip->id.'.pdf"',
        ]);
    }

    private function createSnapshot(PayrollPeriod $period, PayrollComponent $component): array
    {
        return [
            'periodeId' => (string) ($period->uuid ?: $period->id),
            'namaPeriode' => $period->nama_periode ?: PayrollPeriod::generateNamaPeriode($period->tanggal_mulai),
            'tanggalMulai' => $period->tanggal_mulai?->format('Y-m-d'),
            'tanggalAkhir' => $period->tanggal_akhir?->format('Y-m-d'),
            ...$this->calculationService->calculate($component),
            'komponen' => $this->calculationService->activeComponents($component),
            'diterbitkanPada' => Carbon::now(config('app.timezone'))->toIso8601String(),
        ];
    }

    private function currentVersion(PayrollSlip $slip): PayrollSlipVersion
    {
        $slip->loadMissing('versions');
        $version = $slip->versions->firstWhere('version', $slip->current_version);
        if ($version === null) {
            throw new LogicException('Current payroll slip version is missing.');
        }

        return $version;
    }

    private function payload(PayrollSlip $slip, PayrollSlipVersion $version): array
    {
        return [
            'slipId' => (string) $slip->id,
            'periodeId' => (string) $slip->payroll_period_id,
            'employeeId' => $slip->employee_id,
            'versi' => $version->version,
            'status' => $version->status,
            'snapshot' => $version->snapshot_json,
            'alasanKoreksi' => $version->alasan_koreksi,
        ];
    }

    private function authorizeRead(PayrollActor $actor, PayrollSlip $slip): ?JsonResponse
    {
        if (! in_array($actor->role, self::READ_ROLES, true)) {
            return $this->forbidden();
        }

        if (
            $actor->role === 'karyawan'
            && ($actor->employeeId === null || ! hash_equals($slip->employee_id, $actor->employeeId))
        ) {
            return $this->forbidden();
        }

        return null;
    }

    private function findPeriod(string $id): PayrollPeriod|JsonResponse
    {
        if (preg_match('/^[0-9a-fA-F]{8}-(?:[0-9a-fA-F]{4}-){3}[0-9a-fA-F]{12}$/', $id) !== 1) {
            return response()->json([
                'code' => 'INVALID_PERIODE_ID',
                'message' => 'ID periode tidak valid. Gunakan format UUID yang benar.',
                'details' => [['field' => 'id', 'message' => 'Gunakan format UUID.']],
            ], 400);
        }

        $period = PayrollPeriod::query()
            ->whereRaw('LOWER(id) = ?', [strtolower($id)])
            ->orWhereRaw('LOWER(uuid) = ?', [strtolower($id)])
            ->first();

        if ($period === null) {
            return response()->json([
                'code' => 'PERIODE_NOT_FOUND',
                'message' => 'Periode payroll tidak ditemukan.',
                'details' => [],
            ], 404);
        }

        return $period;
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'code' => 'FORBIDDEN',
            'message' => 'Peran tidak memiliki izin untuk mengakses slip payroll ini.',
            'details' => [],
        ], 403);
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'code' => 'SLIP_NOT_FOUND',
            'message' => 'Slip payroll tidak ditemukan.',
            'details' => [],
        ], 404);
    }

    private function conflict(string $message): JsonResponse
    {
        return response()->json([
            'code' => 'PAYROLL_STATUS_CONFLICT',
            'message' => $message,
            'details' => [],
        ], 409);
    }

    private function validationError(array $details): JsonResponse
    {
        return response()->json([
            'code' => 'VALIDATION_ERROR',
            'message' => 'Data koreksi slip tidak valid.',
            'details' => $details,
        ], 422);
    }

    private function validationDetails(array $errors): array
    {
        $details = [];
        foreach ($errors as $field => $messages) {
            $details[] = [
                'field' => $field,
                'message' => $messages[0],
            ];
        }

        return $details;
    }
}

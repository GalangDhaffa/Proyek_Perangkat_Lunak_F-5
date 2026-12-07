<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PayrollComponent;
use App\Models\PayrollDecision;
use App\Models\PayrollPeriod;
use App\Services\PayrollAuditLogger;
use App\Services\PayrollCalculationService;
use App\Services\PayrollMockAuthenticator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class PayrollApprovalController extends Controller
{
    private const APPROVAL_ROLES = ['approver_payroll', 'admin_payroll'];

    private const PAYROLL_ROLES = ['petugas_payroll', 'admin_payroll'];

    private const HISTORY_ROLES = [
        'petugas_payroll',
        'admin_payroll',
        'approver_payroll',
        'manajemen',
    ];

    public function __construct(
        private readonly PayrollMockAuthenticator $authenticator,
        private readonly PayrollAuditLogger $auditLogger,
        private readonly PayrollCalculationService $calculationService,
    ) {}

    public function calculate(Request $request, string $id): JsonResponse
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
            if (! in_array($lockedPeriod->status, ['Draf', 'Dihitung'], true)) {
                return ['error' => $this->statusConflict('Periode hanya dapat dihitung saat berstatus Draf atau Dihitung.')];
            }

            $components = PayrollComponent::query()
                ->where('payroll_period_id', $lockedPeriod->id)
                ->orderBy('employee_id')
                ->lockForUpdate()
                ->get();

            if ($components->isEmpty()) {
                return ['error' => response()->json([
                    'code' => 'PAYROLL_COMPONENTS_REQUIRED',
                    'message' => 'Periode belum memiliki komponen payroll untuk dihitung.',
                    'details' => [],
                ], 409)];
            }

            $before = ['status' => $lockedPeriod->status];
            $lockedPeriod->status = 'Dihitung';
            $lockedPeriod->save();
            $after = [
                'status' => $lockedPeriod->status,
                'jumlahKaryawan' => $components->count(),
            ];
            $requestId = $this->auditLogger->record(
                $request,
                $actor,
                'payroll.dihitung',
                'PeriodePayroll',
                $lockedPeriod->id,
                $before,
                $after,
            );

            return [
                'periodId' => (string) ($lockedPeriod->uuid ?: $lockedPeriod->id),
                'status' => $lockedPeriod->status,
                'data' => $components->map(
                    fn (PayrollComponent $component): array => $this->calculationService->calculate($component),
                )->values()->all(),
                'total' => $components->count(),
                'requestId' => $requestId,
            ];
        });

        if (isset($result['error'])) {
            return $result['error'];
        }

        return response()->json([
            'periodeId' => $result['periodId'],
            'status' => $result['status'],
            'data' => $result['data'],
            'total' => $result['total'],
        ], 200, ['X-Request-Id' => $result['requestId']]);
    }

    public function submit(Request $request, string $id): JsonResponse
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

        [$updatedPeriod, $requestId, $error] = DB::transaction(function () use ($period, $request, $actor): array {
            $lockedPeriod = PayrollPeriod::query()->whereKey($period->id)->lockForUpdate()->firstOrFail();
            if ($lockedPeriod->status !== 'Dihitung') {
                return [null, null, $this->statusConflict('Periode hanya dapat diajukan saat berstatus Dihitung.')];
            }

            $before = ['status' => $lockedPeriod->status];
            $lockedPeriod->status = 'Menunggu Persetujuan';
            $lockedPeriod->save();
            $requestId = $this->auditLogger->record(
                $request,
                $actor,
                'payroll.diajukan',
                'PeriodePayroll',
                $lockedPeriod->id,
                $before,
                ['status' => $lockedPeriod->status],
            );

            return [$lockedPeriod, $requestId, null];
        });

        if ($error instanceof JsonResponse) {
            return $error;
        }

        return response()->json([
            'periodeId' => (string) ($updatedPeriod->uuid ?: $updatedPeriod->id),
            'status' => $updatedPeriod->status,
        ], 200, ['X-Request-Id' => $requestId]);
    }

    public function decide(Request $request, string $id): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::APPROVAL_ROLES, true)) {
            return $this->forbidden();
        }

        $unknownFields = array_diff(array_keys($request->all()), ['keputusan', 'catatan']);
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
            'keputusan' => ['required', 'string', Rule::in(['Setuju', 'Tolak'])],
            'catatan' => ['nullable', 'string', 'max:2000', 'required_if:keputusan,Tolak'],
        ]);
        if ($validator->fails()) {
            return $this->validationError($this->validationDetails($validator->errors()->messages()));
        }

        $period = $this->findPeriod($id);
        if ($period instanceof JsonResponse) {
            return $period;
        }

        [$decision, $requestId, $error] = DB::transaction(function () use ($period, $validator, $request, $actor): array {
            $lockedPeriod = PayrollPeriod::query()->whereKey($period->id)->lockForUpdate()->firstOrFail();
            if ($lockedPeriod->status !== 'Menunggu Persetujuan') {
                return [null, null, $this->statusConflict('Keputusan hanya dapat dicatat saat menunggu persetujuan.')];
            }

            $keputusan = $validator->validated()['keputusan'];
            $catatan = $validator->validated()['catatan'] ?? null;
            $newStatus = $keputusan === 'Setuju' ? 'Disetujui' : 'Dihitung';
            $before = ['status' => $lockedPeriod->status];
            $lockedPeriod->status = $newStatus;
            $lockedPeriod->save();

            $requestId = $this->auditLogger->record(
                $request,
                $actor,
                'payroll.keputusan_diberikan',
                'PeriodePayroll',
                $lockedPeriod->id,
                $before,
                [
                    'status' => $newStatus,
                    'keputusan' => $keputusan,
                    'catatan' => $catatan,
                ],
            );

            $decision = PayrollDecision::query()->create([
                'payroll_period_id' => $lockedPeriod->id,
                'keputusan' => $keputusan,
                'catatan' => $catatan,
                'actor_id' => $actor->id,
                'actor_name' => $actor->name,
                'actor_role' => $actor->role,
                'request_id' => $requestId,
            ]);

            return [$decision, $requestId, null];
        });

        if ($error instanceof JsonResponse) {
            return $error;
        }

        return response()->json($decision->toResponseArray(), 200, ['X-Request-Id' => $requestId]);
    }

    public function history(Request $request, string $id): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::HISTORY_ROLES, true)) {
            return $this->forbidden();
        }

        $period = $this->findPeriod($id);
        if ($period instanceof JsonResponse) {
            return $period;
        }

        $decisions = $period->decisions()->orderByDesc('created_at')->get();

        return response()->json([
            'data' => $decisions->map(
                static fn (PayrollDecision $decision): array => $decision->toResponseArray(),
            )->values()->all(),
            'total' => $decisions->count(),
        ]);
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
            'message' => 'Peran tidak memiliki izin untuk operasi persetujuan payroll ini.',
            'details' => [],
        ], 403);
    }

    private function statusConflict(string $message): JsonResponse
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
            'message' => 'Data keputusan payroll tidak valid.',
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

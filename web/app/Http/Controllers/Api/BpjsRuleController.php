<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\BpjsRule;
use App\Models\BpjsRuleHistory;
use App\Services\PayrollAuditLogger;
use App\Services\PayrollMockAuthenticator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class BpjsRuleController extends Controller
{
    private const ALLOWED_READ_ROLES = [
        'petugas_payroll',
        'admin_payroll',
        'manajemen',
        'petugas_keuangan',
        'layanan_e2',
    ];

    public function __construct(
        private readonly PayrollMockAuthenticator $authenticator,
        private readonly PayrollAuditLogger $auditLogger,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::ALLOWED_READ_ROLES, true)) {
            return $this->forbidden();
        }

        $rules = BpjsRule::query()->orderBy('kode_program')->get();

        return response()->json([
            'data' => $rules->map->toResponseArray()->values()->all(),
            'total' => $rules->count(),
        ]);
    }

    public function update(Request $request, string $ruleId): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if ($actor->role !== 'admin_payroll') {
            return $this->forbidden();
        }

        $allowedFields = ['tarifKaryawan', 'tarifPerusahaan'];
        $unknownFields = array_diff(array_keys($request->all()), $allowedFields);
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
            'tarifKaryawan' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
            'tarifPerusahaan' => ['required', 'numeric', 'min:0', 'max:100', 'decimal:0,2'],
        ]);

        if ($validator->fails()) {
            $details = [];
            foreach ($validator->errors()->messages() as $field => $messages) {
                $details[] = [
                    'field' => $field,
                    'message' => $messages[0],
                ];
            }

            return $this->validationError($details);
        }

        [$rule, $requestId] = DB::transaction(function () use ($ruleId, $validator, $request, $actor): array {
            $rule = BpjsRule::query()->lockForUpdate()->find($ruleId);
            if ($rule === null) {
                return [null, null];
            }

            $oldEmployeeRate = number_format((float) $rule->tarif_karyawan, 2, '.', '');
            $oldEmployerRate = number_format((float) $rule->tarif_perusahaan, 2, '.', '');
            $newEmployeeRate = number_format((float) $validator->validated()['tarifKaryawan'], 2, '.', '');
            $newEmployerRate = number_format((float) $validator->validated()['tarifPerusahaan'], 2, '.', '');

            if ($oldEmployeeRate === $newEmployeeRate && $oldEmployerRate === $newEmployerRate) {
                return [$rule, null];
            }

            $rule->forceFill([
                'tarif_karyawan' => $newEmployeeRate,
                'tarif_perusahaan' => $newEmployerRate,
            ])->save();

            $before = [
                'tarifKaryawan' => (float) $oldEmployeeRate,
                'tarifPerusahaan' => (float) $oldEmployerRate,
            ];
            $after = [
                'tarifKaryawan' => (float) $newEmployeeRate,
                'tarifPerusahaan' => (float) $newEmployerRate,
            ];
            $requestId = $this->auditLogger->record(
                $request,
                $actor,
                'bpjs_rule.diperbarui',
                'BpjsRule',
                $rule->id,
                $before,
                $after,
                ['kodeProgram' => $rule->kode_program],
            );

            BpjsRuleHistory::query()->create([
                'bpjs_rule_id' => $rule->id,
                'tarif_karyawan_lama' => $oldEmployeeRate,
                'tarif_perusahaan_lama' => $oldEmployerRate,
                'tarif_karyawan_baru' => $newEmployeeRate,
                'tarif_perusahaan_baru' => $newEmployerRate,
                'diubah_oleh' => $actor->id,
                'request_id' => $requestId,
            ]);

            return [$rule, $requestId];
        });

        if ($rule === null) {
            return response()->json([
                'code' => 'BPJS_RULE_NOT_FOUND',
                'message' => 'Aturan BPJS tidak ditemukan.',
                'details' => [],
            ], 404);
        }

        $headers = $requestId === null ? [] : ['X-Request-Id' => $requestId];

        return response()->json($rule->toResponseArray(), 200, $headers);
    }

    public function history(Request $request): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::ALLOWED_READ_ROLES, true)) {
            return $this->forbidden();
        }

        $histories = BpjsRuleHistory::query()
            ->with('bpjsRule')
            ->orderByDesc('created_at')
            ->get();

        return response()->json([
            'data' => $histories->map(static function (BpjsRuleHistory $history): array {
                return [
                    'id' => (string) $history->id,
                    'ruleId' => (string) $history->bpjs_rule_id,
                    'kodeProgram' => $history->bpjsRule?->kode_program,
                    'namaProgram' => $history->bpjsRule?->nama_program,
                    'tarifKaryawanLama' => (float) $history->tarif_karyawan_lama,
                    'tarifPerusahaanLama' => (float) $history->tarif_perusahaan_lama,
                    'tarifKaryawanBaru' => (float) $history->tarif_karyawan_baru,
                    'tarifPerusahaanBaru' => (float) $history->tarif_perusahaan_baru,
                    'diubahOleh' => $history->diubah_oleh,
                    'requestId' => $history->request_id,
                    'diubahPada' => $history->created_at?->toIso8601String(),
                ];
            })->values()->all(),
            'total' => $histories->count(),
        ]);
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'code' => 'FORBIDDEN',
            'message' => 'Peran tidak memiliki izin untuk operasi aturan BPJS ini.',
            'details' => [],
        ], 403);
    }

    private function validationError(array $details): JsonResponse
    {
        return response()->json([
            'code' => 'VALIDATION_ERROR',
            'message' => 'Data tarif BPJS tidak valid.',
            'details' => $details,
        ], 422);
    }
}

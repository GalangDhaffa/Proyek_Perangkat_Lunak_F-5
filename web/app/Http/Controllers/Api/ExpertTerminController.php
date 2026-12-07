<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ExpertTermin;
use App\Services\PayrollActor;
use App\Services\PayrollAuditLogger;
use App\Services\PayrollMockAuthenticator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ExpertTerminController extends Controller
{
    private const READ_ROLES = [
        'tenaga_ahli',
        'pm',
        'petugas_payroll',
        'admin_payroll',
        'petugas_keuangan',
    ];

    private const WRITE_ROLES = [
        'tenaga_ahli',
        'pm',
        'petugas_payroll',
        'admin_payroll',
    ];

    private const INPUT_FIELDS = [
        'kodeTermin',
        'periodeId',
        'expertId',
        'namaTenagaAhli',
        'peran',
        'nomorKontrak',
        'projectId',
        'namaProyek',
        'namaTermin',
        'deliverable',
        'nominal',
        'tanggalJatuhTempo',
    ];

    public function __construct(
        private readonly PayrollMockAuthenticator $authenticator,
        private readonly PayrollAuditLogger $auditLogger,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $actor = $this->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::READ_ROLES, true)) {
            return $this->forbidden();
        }

        $filters = Validator::make($request->query(), [
            'periodeId' => ['sometimes', 'string'],
            'status' => ['sometimes', 'string'],
            'q' => ['sometimes', 'string', 'max:255'],
        ]);
        if ($filters->fails()) {
            return $this->validationError($filters->errors()->messages());
        }

        $query = ExpertTermin::query();

        if ($actor->role === 'tenaga_ahli') {
            $query->where('expert_id', $actor->id);
        }

        if ($request->filled('periodeId')) {
            $query->where('payroll_period_id', $request->query('periodeId'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->query('status'));
        }

        if ($request->filled('q')) {
            $term = '%'.$request->query('q').'%';
            $query->where(function ($builder) use ($term): void {
                $builder->where('kode_termin', 'like', $term)
                    ->orWhere('nama_tenaga_ahli', 'like', $term)
                    ->orWhere('nama_proyek', 'like', $term)
                    ->orWhere('nama_termin', 'like', $term)
                    ->orWhere('nomor_kontrak', 'like', $term);
            });
        }

        $items = $query->orderBy('kode_termin')->get();

        return response()->json([
            'data' => $items->map(fn (ExpertTermin $termin): array => $this->payload($termin))->values(),
            'total' => $items->count(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $actor = $this->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::WRITE_ROLES, true)) {
            return $this->forbidden();
        }

        $validation = $this->validateInput($request);
        if ($validation instanceof JsonResponse) {
            return $validation;
        }

        if ($actor->role === 'tenaga_ahli' && $validation['expertId'] !== $actor->id) {
            return $this->forbidden();
        }

        $termin = DB::transaction(function () use ($validation): ExpertTermin {
            $values = $this->databaseValues($validation);
            $values['kode_termin'] = $validation['kodeTermin'] ?? $this->nextKodeTermin();
            $values['status'] = 'Draf';

            return ExpertTermin::query()->create($values);
        });

        return response()->json($this->payload($termin), 201);
    }

    public function update(Request $request, string $terminId): JsonResponse
    {
        $actor = $this->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::WRITE_ROLES, true)) {
            return $this->forbidden();
        }

        $termin = $this->findTermin($terminId);
        if ($termin === null) {
            return $this->notFound();
        }

        if ($termin->status === 'Dibayar') {
            return $this->conflict('Termin yang sudah Dibayar tidak dapat diubah.');
        }

        if ($actor->role === 'tenaga_ahli' && $termin->expert_id !== $actor->id) {
            return $this->forbidden();
        }

        $validation = $this->validateInput($request, true);
        if ($validation instanceof JsonResponse) {
            return $validation;
        }

        if ($actor->role === 'tenaga_ahli' && $validation['expertId'] !== $actor->id) {
            return $this->forbidden();
        }

        $termin->fill($this->databaseValues($validation));
        $termin->status = 'Draf';
        $termin->catatan_verifikasi = null;
        $termin->verified_by = null;
        $termin->verified_at = null;
        $termin->save();

        return response()->json($this->payload($termin->fresh()));
    }

    public function verify(Request $request, string $terminId): JsonResponse
    {
        $actor = $this->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, ['pm', 'admin_payroll'], true)) {
            return $this->forbidden();
        }

        $termin = $this->findTermin($terminId);
        if ($termin === null) {
            return $this->notFound();
        }

        if (! in_array($termin->status, ['Draf', 'Ditolak'], true)) {
            return $this->conflict('Termin hanya dapat diverifikasi saat berstatus Draf atau Ditolak.');
        }

        $validator = Validator::make($request->all(), [
            'keputusan' => ['required', 'string', 'in:Setuju,Tolak'],
            'catatan' => ['required_if:keputusan,Tolak', 'nullable', 'string', 'max:2000'],
        ]);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->messages());
        }

        $data = $validator->validated();
        $before = [
            'status' => $termin->status,
            'catatanVerifikasi' => $termin->catatan_verifikasi,
            'verifiedBy' => $termin->verified_by,
            'verifiedAt' => $termin->verified_at?->toIso8601String(),
        ];

        [$termin, $requestId] = DB::transaction(function () use ($termin, $actor, $data, $request, $before): array {
            $termin->status = $data['keputusan'] === 'Setuju' ? 'Disetujui PM' : 'Ditolak';
            $termin->catatan_verifikasi = $data['catatan'] ?? null;
            $termin->verified_by = $actor->id;
            $termin->verified_at = now();
            $termin->save();

            $requestId = $this->auditLogger->record(
                $request,
                $actor,
                'termin.diverifikasi',
                'ExpertTermin',
                $termin->kode_termin,
                $before,
                [
                    'status' => $termin->status,
                    'catatanVerifikasi' => $termin->catatan_verifikasi,
                    'verifiedBy' => $termin->verified_by,
                    'verifiedAt' => $termin->verified_at->toIso8601String(),
                ],
            );

            return [$termin->fresh(), $requestId];
        });

        return response()->json($this->payload($termin), 200, ['X-Request-Id' => $requestId]);
    }

    public function pay(Request $request, string $terminId): JsonResponse
    {
        $actor = $this->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, ['petugas_keuangan', 'admin_payroll'], true)) {
            return $this->forbidden();
        }

        $termin = $this->findTermin($terminId);
        if ($termin === null) {
            return $this->notFound();
        }

        if ($termin->status !== 'Disetujui PM') {
            return $this->conflict('Termin hanya dapat dibayar setelah berstatus Disetujui PM.');
        }

        $validator = Validator::make($request->all(), [
            'tanggalBayar' => ['required', 'date_format:Y-m-d'],
        ]);
        if ($validator->fails()) {
            return $this->validationError($validator->errors()->messages());
        }

        $before = [
            'status' => $termin->status,
            'tanggalBayar' => $termin->tanggal_bayar?->format('Y-m-d'),
            'paidBy' => $termin->paid_by,
            'paidAt' => $termin->paid_at?->toIso8601String(),
        ];

        [$termin, $requestId] = DB::transaction(function () use ($termin, $actor, $request, $before): array {
            $termin->tanggal_bayar = $request->input('tanggalBayar');
            $termin->status = 'Dibayar';
            $termin->paid_by = $actor->id;
            $termin->paid_at = now();
            $termin->save();

            $requestId = $this->auditLogger->record(
                $request,
                $actor,
                'termin.dibayar',
                'ExpertTermin',
                $termin->kode_termin,
                $before,
                [
                    'status' => $termin->status,
                    'tanggalBayar' => $termin->tanggal_bayar->format('Y-m-d'),
                    'paidBy' => $termin->paid_by,
                    'paidAt' => $termin->paid_at->toIso8601String(),
                ],
            );

            return [$termin->fresh(), $requestId];
        });

        return response()->json($this->payload($termin), 200, ['X-Request-Id' => $requestId]);
    }

    public function destroy(Request $request, string $terminId): JsonResponse
    {
        $actor = $this->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::WRITE_ROLES, true)) {
            return $this->forbidden();
        }

        $termin = $this->findTermin($terminId);
        if ($termin === null) {
            return $this->notFound();
        }

        if ($actor->role === 'tenaga_ahli' && $termin->expert_id !== $actor->id) {
            return $this->forbidden();
        }

        if ($termin->status !== 'Draf') {
            return $this->conflict('Hanya termin berstatus Draf yang dapat dihapus.');
        }

        $termin->delete();

        return response()->json(['message' => 'Termin berhasil dihapus.']);
    }

    private function authenticate(Request $request): PayrollActor|JsonResponse
    {
        return $this->authenticator->authenticate($request);
    }

    private function validateInput(Request $request, bool $updating = false): array|JsonResponse
    {
        $allowedFields = $updating
            ? array_values(array_diff(self::INPUT_FIELDS, ['kodeTermin']))
            : self::INPUT_FIELDS;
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

        $rules = [
            'periodeId' => ['present', 'nullable', 'uuid', 'exists:payroll_periods,id'],
            'expertId' => ['required', 'string', 'max:64'],
            'namaTenagaAhli' => ['required', 'string', 'max:255'],
            'peran' => ['required', 'string', 'max:255'],
            'nomorKontrak' => ['required', 'string', 'max:100'],
            'projectId' => ['required', 'string', 'max:100'],
            'namaProyek' => ['required', 'string', 'max:255'],
            'namaTermin' => ['required', 'string', 'max:255'],
            'deliverable' => ['required', 'string', 'max:10000'],
            'nominal' => ['required', 'numeric', 'gt:0', 'max:9999999999999.99', 'decimal:0,2'],
            'tanggalJatuhTempo' => ['required', 'date_format:Y-m-d'],
        ];
        if (! $updating) {
            $rules['kodeTermin'] = ['sometimes', 'string', 'max:50', Rule::unique('expert_termins', 'kode_termin')];
        }

        $validator = Validator::make($request->all(), $rules);

        if ($validator->fails()) {
            return $this->validationError($validator->errors()->messages());
        }

        return $validator->validated();
    }

    private function databaseValues(array $data): array
    {
        return [
            'payroll_period_id' => $data['periodeId'],
            'expert_id' => $data['expertId'],
            'nama_tenaga_ahli' => $data['namaTenagaAhli'],
            'peran' => $data['peran'],
            'nomor_kontrak' => $data['nomorKontrak'],
            'project_id' => $data['projectId'],
            'nama_proyek' => $data['namaProyek'],
            'nama_termin' => $data['namaTermin'],
            'deliverable' => $data['deliverable'],
            'nominal' => $data['nominal'],
            'tanggal_jatuh_tempo' => $data['tanggalJatuhTempo'],
        ];
    }

    private function nextKodeTermin(): string
    {
        $year = now()->format('Y');
        $prefix = 'TRM-'.$year.'-';
        $max = ExpertTermin::query()
            ->where('kode_termin', 'like', $prefix.'%')
            ->pluck('kode_termin')
            ->map(static function (string $code) use ($prefix): int {
                $suffix = substr($code, strlen($prefix));

                return ctype_digit($suffix) ? (int) $suffix : 0;
            })
            ->max() ?? 0;

        return $prefix.str_pad((string) ($max + 1), 3, '0', STR_PAD_LEFT);
    }

    private function findTermin(string $terminId): ?ExpertTermin
    {
        return ExpertTermin::query()
            ->where('kode_termin', $terminId)
            ->orWhere('id', $terminId)
            ->first();
    }

    private function payload(ExpertTermin $termin): array
    {
        return [
            'id' => $termin->kode_termin,
            'kodeTermin' => $termin->kode_termin,
            'periodeId' => $termin->payroll_period_id,
            'expertId' => $termin->expert_id,
            'namaTenagaAhli' => $termin->nama_tenaga_ahli,
            'peran' => $termin->peran,
            'nomorKontrak' => $termin->nomor_kontrak,
            'projectId' => $termin->project_id,
            'namaProyek' => $termin->nama_proyek,
            'namaTermin' => $termin->nama_termin,
            'deliverable' => $termin->deliverable,
            'nominal' => (float) $termin->nominal,
            'tanggalJatuhTempo' => $termin->tanggal_jatuh_tempo->format('Y-m-d'),
            'tanggalBayar' => $termin->tanggal_bayar?->format('Y-m-d'),
            'status' => $termin->status,
            'catatanVerifikasi' => $termin->catatan_verifikasi,
            'verifiedBy' => $termin->verified_by,
            'verifiedAt' => $termin->verified_at?->timezone('+07:00')->toIso8601String(),
            'paidBy' => $termin->paid_by,
            'paidAt' => $termin->paid_at?->timezone('+07:00')->toIso8601String(),
        ];
    }

    private function forbidden(): JsonResponse
    {
        return response()->json([
            'code' => 'FORBIDDEN',
            'message' => 'Pemanggil tidak memiliki izin untuk operasi termin ini.',
            'details' => [],
        ], 403);
    }

    private function notFound(): JsonResponse
    {
        return response()->json([
            'code' => 'TERMIN_NOT_FOUND',
            'message' => 'Termin tenaga ahli tidak ditemukan.',
            'details' => [],
        ], 404);
    }

    private function conflict(string $message): JsonResponse
    {
        return response()->json([
            'code' => 'TERMIN_CONFLICT',
            'message' => $message,
            'details' => [],
        ], 409);
    }

    private function validationError(array $errors): JsonResponse
    {
        $details = [];
        foreach ($errors as $field => $messages) {
            if (is_int($field)) {
                $details[] = $messages;

                continue;
            }
            foreach ((array) $messages as $message) {
                $details[] = ['field' => $field, 'message' => $message];
            }
        }

        return response()->json([
            'code' => 'VALIDATION_ERROR',
            'message' => 'Data termin tidak valid.',
            'details' => $details,
        ], 422);
    }
}

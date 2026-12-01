<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PayrollAuditLog;
use App\Services\PayrollMockAuthenticator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PayrollAuditLogController extends Controller
{
    public function __construct(private readonly PayrollMockAuthenticator $authenticator) {}

    public function index(Request $request): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if ($actor->role !== 'admin_payroll') {
            return response()->json([
                'code' => 'FORBIDDEN',
                'message' => 'Hanya admin payroll yang memiliki izin membaca audit payroll.',
                'details' => [],
            ], 403);
        }

        $pageValue = $request->query('page', '1');
        $page = is_string($pageValue)
            ? filter_var($pageValue, FILTER_VALIDATE_INT, ['options' => [
                'min_range' => 1,
                'max_range' => intdiv(PHP_INT_MAX, 100),
            ]])
            : false;

        if ($page === false) {
            return response()->json([
                'code' => 'VALIDATION_ERROR',
                'message' => 'Parameter page harus berupa bilangan bulat positif.',
                'details' => [
                    [
                        'field' => 'page',
                        'message' => 'Gunakan nomor halaman bilangan bulat positif.',
                    ],
                ],
            ], 422);
        }

        $total = PayrollAuditLog::query()->count();
        $lastPage = max(1, (int) ceil($total / 100));
        $events = PayrollAuditLog::query()
            ->orderByDesc('sequence')
            ->offset(($page - 1) * 100)
            ->limit(100)
            ->get()
            ->map(static fn (PayrollAuditLog $event): array => $event->toResponseArray())
            ->values()
            ->all();

        return response()->json([
            'data' => $events,
            'total' => $total,
            'limit' => 100,
            'page' => $page,
            'lastPage' => $lastPage,
        ]);
    }
}

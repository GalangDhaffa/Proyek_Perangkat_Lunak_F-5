<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\F2SdmService;
use App\Services\PayrollMockAuthenticator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SdmReferenceController extends Controller
{
    private const ALLOWED_ROLES = [
        'petugas_payroll',
        'admin_payroll',
        'approver_payroll',
    ];

    public function __construct(
        private readonly PayrollMockAuthenticator $authenticator,
        private readonly F2SdmService $sdmService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $actor = $this->authenticator->authenticate($request);
        if ($actor instanceof JsonResponse) {
            return $actor;
        }

        if (! in_array($actor->role, self::ALLOWED_ROLES, true)) {
            return response()->json([
                'code' => 'FORBIDDEN',
                'message' => 'Peran tidak memiliki izin membaca referensi SDM.',
                'details' => [],
            ], 403);
        }

        $response = $this->sdmService->getReference();
        if ($response instanceof JsonResponse) {
            return $response;
        }

        return response()->json($response);
    }
}

<?php

namespace App\Services;

use App\Models\PayrollAuditLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class PayrollAuditLogger
{
    public function record(
        Request $request,
        PayrollActor $actor,
        string $action,
        string $objectType,
        string|int $objectId,
        ?array $before,
        array $after,
        ?array $objectContext = null,
    ): string {
        $requestId = $this->requestId($request);

        PayrollAuditLog::query()->create([
            'event_id' => (string) Str::uuid(),
            'occurred_at' => Carbon::now(config('app.timezone'))->toIso8601String(),
            'actor_id' => $actor->id,
            'actor_name' => $actor->name,
            'actor_role' => $actor->role,
            'action' => $action,
            'object_type' => $objectType,
            'object_id' => (string) $objectId,
            'object_context' => $objectContext,
            'before' => $before,
            'after' => $after,
            'result' => 'success',
            'request_id' => $requestId,
        ]);

        return $requestId;
    }

    private function requestId(Request $request): string
    {
        $requestId = $request->header('X-Request-Id');

        if (is_string($requestId) && preg_match('/^[A-Za-z0-9._:-]{1,128}$/D', $requestId) === 1) {
            return $requestId;
        }

        return (string) Str::uuid();
    }
}

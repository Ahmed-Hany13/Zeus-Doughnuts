<?php

namespace App\Services;

use App\Models\AdminAuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AdminAuditLogger
{
    /**
     * Keys that must never be persisted in audit log payloads.
     *
     * @var array<int, string>
     */
    private const SENSITIVE_KEYS = [
        'password',
        'password_confirmation',
        'current_password',
        'remember_token',
        'token',
        'secret',
        'api_key',
        'access_token',
        'refresh_token',
    ];

    /**
     * Record an administrative action with scrubbed before/after field diffs.
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after
     */
    public function log(
        string $action,
        Model|string $model,
        array $before = [],
        array $after = [],
        ?int $modelId = null,
        ?Request $request = null,
        ?int $actorId = null,
        ?string $actorRole = null,
    ): AdminAuditLog {
        $request ??= request();
        $modelType = $model instanceof Model ? class_basename($model) : class_basename($model);
        $resolvedId = $modelId ?? ($model instanceof Model ? $model->getKey() : null);

        $cleanBefore = $this->scrub($before);
        $cleanAfter = $this->scrub($after);

        if ($cleanBefore !== [] && $cleanAfter !== []) {
            $diffBefore = [];
            $diffAfter = [];
            $keys = array_unique(array_merge(array_keys($cleanBefore), array_keys($cleanAfter)));

            foreach ($keys as $key) {
                $oldVal = $cleanBefore[$key] ?? null;
                $newVal = $cleanAfter[$key] ?? null;

                if ($oldVal !== $newVal) {
                    $diffBefore[$key] = $oldVal;
                    $diffAfter[$key] = $newVal;
                }
            }

            $cleanBefore = $diffBefore;
            $cleanAfter = $diffAfter;
        }

        $user = $request->user();

        return AdminAuditLog::create([
            'admin_user_id' => $actorId ?? $user?->id,
            'actor_role' => $actorRole ?? $user?->role,
            'action' => $action,
            'model_type' => $modelType,
            'model_id' => $resolvedId,
            'changes' => [
                'before' => $cleanBefore,
                'after' => $cleanAfter,
            ],
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'created_at' => now(),
        ]);
    }

    /**
     * Recursively remove sensitive keys from logged attribute arrays.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function scrub(array $data): array
    {
        $result = [];

        foreach ($data as $key => $value) {
            if (is_string($key) && in_array(strtolower($key), self::SENSITIVE_KEYS, true)) {
                continue;
            }

            $result[$key] = is_array($value) ? $this->scrub($value) : $value;
        }

        return $result;
    }
}

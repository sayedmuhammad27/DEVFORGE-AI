<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditService
{
    public function recordUserAction(
        ?User $user,
        string $action,
        ?string $resourceType = null,
        ?int $resourceId = null,
        string $severity = 'info',
        array $changes = [],
        ?int $projectId = null,
        ?Request $request = null,
    ): AuditLog {
        $req = $request ?? (app()->bound('request') ? request() : null);

        return AuditLog::query()->create([
            'actor_type' => $user ? 'user' : 'system',
            'user_id' => $user?->id,
            'project_id' => $projectId,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'severity' => $severity,
            'ip_address' => $req?->ip(),
            'user_agent' => $req ? substr((string) $req->userAgent(), 0, 255) : null,
            'changes' => $this->redactSecrets($changes),
            'created_at' => now(),
        ]);
    }

    public function recordAgentAction(
        Agent $agent,
        string $action,
        ?string $resourceType = null,
        ?int $resourceId = null,
        string $severity = 'info',
        array $changes = [],
        ?int $projectId = null,
    ): AuditLog {
        return AuditLog::query()->create([
            'actor_type' => 'agent',
            'agent_id' => $agent->id,
            'project_id' => $projectId,
            'action' => $action,
            'resource_type' => $resourceType,
            'resource_id' => $resourceId,
            'severity' => $severity,
            'changes' => $this->redactSecrets($changes),
            'created_at' => now(),
        ]);
    }

    // Prevent API keys, tokens, or passwords from ever entering audit logs.
    private function redactSecrets(array $data): array
    {
        $sensitive = ['password', 'api_key', 'encrypted_api_key', 'secret', 'token', 'authorization', 'credential'];

        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->redactSecrets($value);
                continue;
            }

            $normalized = strtolower((string) $key);
            foreach ($sensitive as $needle) {
                if (str_contains($normalized, $needle)) {
                    $data[$key] = '[REDACTED]';
                    break;
                }
            }
        }

        return $data;
    }
}

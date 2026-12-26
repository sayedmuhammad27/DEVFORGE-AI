<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\AgentRun;
use App\Models\Project;
use App\Models\Task;

class ProgressEstimator
{
    /** @return array<int, float> Map of agent_id => average run duration in seconds */
    public function avgSecondsByAgent(): array
    {
        $rows = AgentRun::query()
            ->where('status', 'completed')
            ->whereNotNull('duration_ms')
            ->where('duration_ms', '>=', 500)
            ->selectRaw('agent_id, AVG(duration_ms) as avg_ms')
            ->groupBy('agent_id')
            ->get();

        $map = [];
        foreach ($rows as $row) {
            $map[(int) $row->agent_id] = max(6.0, round(((float) $row->avg_ms) / 1000.0, 1));
        }

        return $map;
    }

    public function globalAverageSeconds(?array $map = null): float
    {
        $map ??= $this->avgSecondsByAgent();
        if ($map === []) {
            return 25.0;
        }

        return max(8.0, round(array_sum($map) / count($map), 1));
    }

    /**
     * @param  array<int, float>|null  $avgMap
     * @return array{elapsed_seconds:int, estimated_total_seconds:int, eta_remaining_seconds:int, progress_pct:int, is_over_avg:bool}
     */
    public function forAgent(Agent $agent, ?array $avgMap = null, ?AgentRun $runningRun = null): array
    {
        $avgMap ??= $this->avgSecondsByAgent();
        $est = (int) ceil($avgMap[$agent->id] ?? $this->globalAverageSeconds($avgMap));

        $startedAt = $runningRun?->started_at ?? $agent->activeTask?->started_at;
        $statusVal = $agent->status instanceof \App\Enums\AgentStatus ? $agent->status->value : (string) $agent->status;
        $isActive = in_array($statusVal, ['WORKING', 'THINKING', 'REVIEWING', 'COMMUNICATING'], true);

        if (! $isActive || ! $startedAt) {
            return [
                'elapsed_seconds' => 0,
                'estimated_total_seconds' => $est,
                'eta_remaining_seconds' => $est,
                'progress_pct' => $statusVal === 'IDLE' ? 0 : 0,
                'is_over_avg' => false,
            ];
        }

        $elapsed = max(0, (int) $startedAt->diffInSeconds(now()));
        // Cap stale elapsed values at 600s when displaying live bars so crashed runs stay legible.
        $cappedElapsed = min($elapsed, 600);
        $remaining = max(0, $est - $elapsed);
        $overAvg = $elapsed > $est;
        $pct = $est > 0 ? min(95, max(8, (int) round(($cappedElapsed / $est) * 100))) : 50;

        return [
            'elapsed_seconds' => $elapsed,
            'estimated_total_seconds' => $est,
            'eta_remaining_seconds' => $remaining,
            'progress_pct' => $pct,
            'is_over_avg' => $overAvg,
        ];
    }

    /**
     * @param  array<int, float>|null  $avgMap
     * @return array{completed:int, total:int, progress_pct:int, eta_remaining_seconds:int}
     */
    public function forProject(Project $project, ?array $avgMap = null): array
    {
        $avgMap ??= $this->avgSecondsByAgent();
        $globalAvg = $this->globalAverageSeconds($avgMap);

        $tasks = Task::query()->where('project_id', $project->id)->get(['id', 'status', 'assigned_agent_id', 'started_at']);
        $total = $tasks->count();
        $completed = $tasks->where('status', 'completed')->count();
        $pct = $total > 0 ? (int) round(($completed / $total) * 100) : 0;

        $remainingSec = 0.0;
        foreach ($tasks as $t) {
            if ($t->status === 'completed') {
                continue;
            }
            $est = (float) ($avgMap[$t->assigned_agent_id] ?? $globalAvg);
            if ($t->status === 'in_progress' && $t->started_at) {
                $elapsed = max(0, $t->started_at->diffInSeconds(now()));
                $remainingSec += max(3.0, $est - $elapsed);
            } else {
                $remainingSec += $est;
            }
        }

        return [
            'completed' => $completed,
            'total' => $total,
            'progress_pct' => $pct,
            'eta_remaining_seconds' => (int) ceil($remainingSec),
        ];
    }

    public static function formatDuration(int $seconds): string
    {
        if ($seconds <= 0) {
            return 'sebentar lagi';
        }
        if ($seconds < 60) {
            return "{$seconds}s";
        }
        $mins = intdiv($seconds, 60);
        $rem = $seconds % 60;

        return $rem > 0 ? "{$mins}m {$rem}s" : "{$mins}m";
    }
}

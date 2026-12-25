<?php

namespace App\Services;

use App\Enums\ProjectPhase;
use App\Models\Agent;
use App\Models\Project;
use App\Models\SecurityReport;
use App\Models\Task;
use App\Models\TestReport;

class QualityGateService
{
    public function __construct(
        private readonly OrchestratorService $orchestrator,
    ) {}

    public function recordTestReport(
        Project $project,
        string $suiteName,
        string $status,
        int $passed,
        int $failed,
        int $skipped = 0,
        int $criticalFailures = 0,
        ?string $commandRun = null,
        ?string $outputExcerpt = null,
        ?int $durationMs = null,
        ?Task $task = null,
    ): TestReport {
        $qa = Agent::query()->where('slug', 'qa-engineer')->first();

        $report = TestReport::query()->create([
            'project_id' => $project->id,
            'task_id' => $task?->id,
            'agent_id' => $qa?->id,
            'suite_name' => $suiteName,
            'command_run' => $commandRun,
            'status' => $status,
            'passed_count' => $passed,
            'failed_count' => $failed,
            'skipped_count' => $skipped,
            'critical_failures' => $criticalFailures,
            'duration_ms' => $durationMs,
            'output_excerpt' => $outputExcerpt,
            'executed_at' => now(),
        ]);

        if ($failed > 0 || $criticalFailures > 0) {
            $backend = Agent::query()->where('slug', 'backend-developer')->first();
            $this->orchestrator->createTask(
                project: $project,
                title: "Fix {$failed} failing test(s) in {$suiteName}",
                description: "Generated from QA report #{$report->id}. Critical failures: {$criticalFailures}.",
                phase: ProjectPhase::QA->value,
                assignedAgent: $backend,
                createdByAgent: $qa,
                priority: $criticalFailures > 0 ? 'critical' : 'high',
            );
        }

        $this->orchestrator->logEvent(
            $project,
            ProjectPhase::QA->value,
            'qa.report_recorded',
            $criticalFailures > 0 ? 'error' : ($failed > 0 ? 'warning' : 'info'),
            "QA suite '{$suiteName}': {$passed} passed, {$failed} failed",
            $qa,
            null,
            $task,
        );

        return $report;
    }

    public function recordSecurityReport(
        Project $project,
        string $scanType,
        int $critical,
        int $high,
        int $medium,
        int $low,
        array $findings = [],
        ?string $summary = null,
        ?string $remediation = null,
        ?Task $task = null,
    ): SecurityReport {
        $sec = Agent::query()->where('slug', 'security-engineer')->first();
        $status = $critical > 0 ? 'critical_blocked' : (($high + $medium + $low) > 0 ? 'findings' : 'passed');

        $report = SecurityReport::query()->create([
            'project_id' => $project->id,
            'task_id' => $task?->id,
            'agent_id' => $sec?->id,
            'scan_type' => $scanType,
            'status' => $status,
            'critical_count' => $critical,
            'high_count' => $high,
            'medium_count' => $medium,
            'low_count' => $low,
            'findings' => $findings,
            'summary' => $summary,
            'remediation' => $remediation,
            'executed_at' => now(),
        ]);

        if ($critical > 0) {
            $project->forceFill(['status' => 'blocked'])->save();
        }

        $this->orchestrator->logEvent(
            $project,
            ProjectPhase::SECURITY->value,
            'security.report_recorded',
            $critical > 0 ? 'error' : ($high > 0 ? 'warning' : 'info'),
            "Security scan '{$scanType}': {$critical} critical, {$high} high, {$medium} medium",
            $sec,
            null,
            $task,
        );

        return $report;
    }
}

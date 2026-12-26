<?php

namespace App\Services;

use App\Enums\AgentStatus;
use App\Enums\ProjectPhase;
use App\Models\Agent;
use App\Models\Approval;
use App\Models\DesignFeedback;
use App\Models\DesignSketch;
use App\Models\OfficeMeeting;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OfficeActivityService
{
    public function __construct(
        private readonly OrchestratorService $orchestrator,
    ) {}

    /** @param array<int, string> $participantSlugs */
    public function startMeeting(
        array $participantSlugs,
        string $title,
        ?string $topic = null,
        ?Project $project = null,
        ?User $actor = null,
    ): OfficeMeeting {
        return DB::transaction(function () use ($participantSlugs, $title, $topic, $project, $actor): OfficeMeeting {
            $this->endMeeting(null, $actor);

            $agents = Agent::query()->whereIn('slug', array_values(array_unique($participantSlugs)))->get();
            if ($agents->isEmpty()) {
                $agents = Agent::query()->whereIn('slug', ['ceo', 'project-manager'])->get();
            }

            $slugs = $agents->pluck('slug')->values()->all();

            $meeting = OfficeMeeting::query()->create([
                'project_id' => $project?->id,
                'title' => trim($title),
                'topic' => $topic ? trim($topic) : null,
                'participant_slugs' => $slugs,
                'status' => 'active',
                'started_by_user_id' => $actor?->id,
                'started_at' => now(),
            ]);

            foreach ($agents as $agent) {
                $agent->forceFill([
                    'status' => AgentStatus::COMMUNICATING,
                    'is_online' => true,
                    'activity_location' => 'meeting_room',
                    'activity_note' => 'Meeting: '.mb_substr(trim($title), 0, 120),
                    'activity_until' => null,
                    'meeting_id' => $meeting->id,
                    'last_heartbeat_at' => now(),
                ])->save();
            }

            $this->orchestrator->logEvent(
                $project,
                $project?->phase,
                'meeting.started',
                'info',
                "Meeting started: {$meeting->title} (".implode(', ', $slugs).')',
                $agents->firstWhere('slug', 'project-manager') ?? $agents->first(),
                $actor,
                null,
                ['meeting_id' => $meeting->id, 'participants' => $slugs],
            );

            return $meeting;
        });
    }

    public function endMeeting(?OfficeMeeting $meeting = null, ?User $actor = null): ?OfficeMeeting
    {
        $active = $meeting
            ? OfficeMeeting::query()->whereKey($meeting->id)->where('status', 'active')->first()
            : OfficeMeeting::query()->where('status', 'active')->latest('started_at')->first();

        if (! $active) {
            return null;
        }

        $active->forceFill([
            'status' => 'ended',
            'ended_at' => now(),
        ])->save();

        Agent::query()
            ->where('meeting_id', $active->id)
            ->update([
                'activity_location' => 'desk',
                'activity_note' => null,
                'activity_until' => null,
                'meeting_id' => null,
                'status' => AgentStatus::IDLE->value,
                'last_heartbeat_at' => now(),
            ]);

        $this->orchestrator->logEvent(
            $active->project,
            $active->project?->phase,
            'meeting.ended',
            'info',
            "Meeting ended: {$active->title}",
            null,
            $actor,
            null,
            ['meeting_id' => $active->id],
        );

        return $active;
    }

    public function sendToServerRoom(Agent $agent, string $note, ?Project $project = null, int $seconds = 45): void
    {
        $agent->forceFill([
            'status' => AgentStatus::WORKING,
            'is_online' => true,
            'activity_location' => 'server_room',
            'activity_note' => mb_substr(trim($note), 0, 180),
            'activity_until' => now()->addSeconds(max(10, $seconds)),
            'meeting_id' => null,
            'last_heartbeat_at' => now(),
        ])->save();

        $this->orchestrator->logEvent(
            $project,
            $project?->phase,
            'server_room.saved',
            'info',
            "{$agent->name} went to Server Room: {$note}",
            $agent,
        );
    }

    public function sendToDesignBoard(Agent $agent, string $note, ?Project $project = null, int $seconds = 90): void
    {
        $agent->forceFill([
            'status' => AgentStatus::WORKING,
            'is_online' => true,
            'activity_location' => 'design_board',
            'activity_note' => mb_substr(trim($note), 0, 180),
            'activity_until' => now()->addSeconds(max(15, $seconds)),
            'meeting_id' => null,
            'last_heartbeat_at' => now(),
        ])->save();
    }

    public function createDesignSketch(
        ?Project $project,
        ?string $title = null,
        ?string $summary = null,
        ?string $figcraftRef = null,
        ?User $actor = null,
        bool $useLlm = false,
    ): DesignSketch {
        $designer = Agent::query()->where('slug', 'ui-ux-designer')->first();
        $sketchTitle = trim($title ?: ($project ? $project->name.' Initial Wireframe' : 'Initial Interface Wireframe'));
        $sketchSummary = trim($summary ?: ($project
            ? "Initial structural sketch derived from brief {$project->code}. Ready for Human Director critique."
            : 'Initial layout draft on Design Board ready for Director revision feedback.'));

        $version = DesignSketch::query()
            ->when($project, fn ($q) => $q->where('project_id', $project->id))
            ->where('title', $sketchTitle)
            ->count() + 1;

        $sourceMode = 'wireframe_draft';
        $canvasData = $this->buildWireframeBlueprint($sketchTitle, $project);

        if ($useLlm && $designer) {
            $generated = $this->generateLlmWireframeBlueprint($designer, $sketchTitle, $sketchSummary, $project);
            if ($generated !== null) {
                $canvasData = $generated['canvas_data'];
                $sketchSummary = $generated['summary'] !== '' ? $generated['summary'] : $sketchSummary;
                $sourceMode = 'llm_ui_ux_pro_max';
            } else {
                $sketchSummary .= ' (Fallback structural draft: AI wireframe output unavailable or invalid JSON.)';
            }
        }

        $canvasData['layout_source'] = $sourceMode;

        $sketch = DesignSketch::query()->create([
            'project_id' => $project?->id,
            'agent_id' => $designer?->id,
            'title' => $sketchTitle,
            'summary' => mb_substr($sketchSummary, 0, 2000),
            'canvas_data' => $canvasData,
            'source_mode' => $sourceMode,
            'figcraft_ref' => $figcraftRef ? trim($figcraftRef) : null,
            'version' => $version,
            'status' => 'draft',
        ]);

        if ($designer) {
            $figcraft = app(FigcraftService::class);
            if ($figcraft->cliBinaryPath() !== null) {
                $rendered = $figcraft->renderSketch($sketch);
                if ($rendered['ok'] && $rendered['figcraft_path']) {
                    $sketch->forceFill([
                        'figcraft_ref' => $rendered['figcraft_path'],
                        'source_mode' => $rendered['mode'],
                        'canvas_data' => array_merge($sketch->canvas_data ?? [], ['figcraft_png' => $rendered['png_rel']]),
                    ])->save();
                    $sourceMode = $rendered['mode'];
                }
            }

            $this->sendToDesignBoard($designer, "Drawing sketch v{$version}: {$sketchTitle}", $project, 120);
        }

        $this->orchestrator->logEvent(
            $project,
            ProjectPhase::DESIGN->value,
            'design.sketch_created',
            'info',
            "UI/UX Designer drafted sketch v{$version} ({$sourceMode}): {$sketchTitle}",
            $designer,
            $actor,
        );

        return $sketch;
    }

    public function submitDesignFeedback(
        DesignSketch $sketch,
        User $director,
        string $comment,
        string $actionRequested = 'revise',
    ): DesignFeedback {
        $feedback = DesignFeedback::query()->create([
            'design_sketch_id' => $sketch->id,
            'user_id' => $director->id,
            'author_type' => 'director',
            'author_name' => $director->name,
            'comment' => trim($comment),
            'action_requested' => $actionRequested,
        ]);

        $nextStatus = match ($actionRequested) {
            'approve' => 'approved',
            'revise' => 'revision_requested',
            default => $sketch->status,
        };

        $sketch->forceFill([
            'status' => $nextStatus,
            'version' => $actionRequested === 'revise' ? $sketch->version + 1 : $sketch->version,
        ])->save();

        $designer = Agent::query()->where('slug', 'ui-ux-designer')->first();
        if ($designer) {
            $this->orchestrator->sendMessage(
                senderType: 'user',
                senderUser: $director,
                senderAgent: null,
                recipientType: 'agent',
                recipientAgent: $designer,
                eventType: $actionRequested === 'revise' ? 'design_revision' : 'design_feedback',
                payload: [
                    'sketch_id' => $sketch->id,
                    'sketch_title' => $sketch->title,
                    'action' => $actionRequested,
                    'comment' => trim($comment),
                ],
                project: $sketch->project,
                priority: $actionRequested === 'revise' ? 'high' : 'normal',
            );

            if ($actionRequested === 'revise') {
                $this->sendToDesignBoard($designer, "Revising {$sketch->title} per Director feedback", $sketch->project, 120);
                if ($sketch->project) {
                    $this->orchestrator->createTask(
                        project: $sketch->project,
                        title: "Revise Design Board sketch: {$sketch->title}",
                        description: "Human Director revision request: ".trim($comment),
                        phase: ProjectPhase::DESIGN->value,
                        assignedAgent: $designer,
                        createdByUser: $director,
                        priority: 'high',
                    );
                }
            } else {
                $designer->forceFill([
                    'status' => AgentStatus::IDLE,
                    'activity_location' => 'desk',
                    'activity_note' => null,
                    'activity_until' => null,
                ])->save();
            }
        }

        return $feedback;
    }

    public function generateProjectReport(?Project $project = null, string $lang = 'en'): string
    {
        $meeting = OfficeMeeting::query()->where('status', 'active')->latest('started_at')->first();
        $pendingApprovals = Approval::query()->where('status', 'pending')->count();
        $agents = Agent::query()->orderBy('sort_order')->get();
        $activeAgents = $agents->filter(fn (Agent $a): bool => $a->status !== AgentStatus::OFFLINE)->count();
        $isId = $lang === 'id';

        if ($project) {
            $tasks = Task::query()->where('project_id', $project->id)->get();
            $done = $tasks->where('status', 'completed')->count();
            $blocked = $tasks->whereIn('status', ['blocked', 'failed'])->count();
            $review = $tasks->where('status', 'review')->count();
            $open = $tasks->whereIn('status', ['pending', 'queued', 'in_progress'])->count();
            $sketch = DesignSketch::query()->where('project_id', $project->id)->latest()->first();

            if ($isId) {
                return implode("\n", [
                    "Laporan PM: {$project->code} ({$project->name})",
                    "Fase: {$project->phase}/13 ({$project->phaseLabel()}) | Status: {$project->status} | Prioritas: {$project->priority}",
                    "Task: {$done} selesai, {$open} berjalan/antre, {$review} review, {$blocked} terblokir/gagal (total {$tasks->count()})",
                    'Gate Rilis: '.($project->hasCriticalReleaseBlocker() ? 'TERBLOKIR (ada temuan kritis QA/Security)' : 'Aman (belum ada blocker kritis)'),
                    'Sketsa Desain: '.($sketch ? "v{$sketch->version} {$sketch->status} ({$sketch->title})" : 'Belum dibuat'),
                    "Approval Tertunda (perusahaan): {$pendingApprovals}",
                    'Rapat Aktif: '.($meeting ? $meeting->title : 'Tidak ada'),
                ]);
            }

            $lines = [
                "PM Report: {$project->code} ({$project->name})",
                "Phase: {$project->phase}/13 ({$project->phaseLabel()}) | Status: {$project->status} | Priority: {$project->priority}",
                "Tasks: {$done} completed, {$open} open, {$review} in review, {$blocked} blocked/failed (total {$tasks->count()})",
                'Release Gate: '.($project->hasCriticalReleaseBlocker() ? 'BLOCKED (critical QA/Security finding)' : 'Clear (no critical blocker logged)'),
                'Design Sketch: '.($sketch ? "v{$sketch->version} {$sketch->status} ({$sketch->title})" : 'Not drafted yet'),
                "Pending Approvals (company): {$pendingApprovals}",
                'Active Meeting: '.($meeting ? $meeting->title : 'None'),
            ];

            return implode("\n", $lines);
        }

        $projects = Project::query()->whereNotIn('status', ['delivered', 'archived'])->get();
        if ($isId) {
            $lines = [
                'Laporan Status PM (DEVFORGE AI)',
                "Agent Aktif/Online: {$activeAgents}/{$agents->count()}",
                "Proyek Aktif: {$projects->count()}",
                "Approval Tertunda: {$pendingApprovals}",
                'Rapat Aktif: '.($meeting ? "{$meeting->title} (".implode(', ', $meeting->participant_slugs).')' : 'Tidak ada'),
            ];
            foreach ($projects->take(5) as $p) {
                $total = $p->tasks()->count();
                $done = $p->tasks()->where('status', 'completed')->count();
                $lines[] = "- {$p->code} {$p->name}: Fase {$p->phase}, {$done}/{$total} task selesai";
            }

            return implode("\n", $lines);
        }

        $lines = [
            'PM Status Report (DEVFORGE AI)',
            "Agents Online/Active: {$activeAgents}/{$agents->count()}",
            "Active Projects: {$projects->count()}",
            "Pending Approvals: {$pendingApprovals}",
            'Active Meeting: '.($meeting ? "{$meeting->title} (".implode(', ', $meeting->participant_slugs).')' : 'None'),
        ];

        foreach ($projects->take(5) as $p) {
            $total = $p->tasks()->count();
            $done = $p->tasks()->where('status', 'completed')->count();
            $lines[] = "- {$p->code} {$p->name}: Phase {$p->phase}, {$done}/{$total} tasks done";
        }

        return implode("\n", $lines);
    }

    /** @return array{canvas_data:array<string, mixed>, summary:string}|null */
    private function generateLlmWireframeBlueprint(Agent $designer, string $title, string $summary, ?Project $project): ?array
    {
        $gateway = app(ModelGateway::class);
        $briefText = $project ? mb_substr((string) $project->brief, 0, 1800) : $summary;

        $prompt = implode("\n\n", [
            "Design a wireframe layout for '{$title}' strictly following UI UX Pro Max rules:",
            '- Polarity matches project brief (dark obsidian default for dev/ops tools, clean light for consumer/editorial when requested).',
            '- WCAG AA contrast >= 4.5:1 between text and surfaces. Max 3 core neutrals + 1 deliberate accent color.',
            '- Clear hierarchy, responsive grid regions, readable font pairing (no generic clutter).',
            "Project Brief / Notes:\n{$briefText}",
            'Return STRICT JSON ONLY (no prose outside JSON) with exact structure:',
            '{"summary":"1-2 sentences describing layout & UX rationale","palette":{"bg":"#0B0C10","surface":"#161922","text":"#F4F4F5","muted":"#A1A1AA","accent":"#FB923C"},"typography":{"heading":"Plus Jakarta Sans","body":"Plus Jakarta Sans"},"components":["Top Bar","KPI Strip","Primary Form"],"blocks":[{"x":16,"y":16,"w":608,"h":42,"label":"Header + CTA","tone":"dark"}]}',
            'Rules for blocks: 4 to 8 rectangles fitting strictly inside canvas w=640, h=360 (0<=x, y; x+w<=640; y+h<=360; w>=40; h>=24). tone must be dark, panel, or accent.',
        ]);

        try {
            $res = $gateway->invoke($designer, $prompt, $project);
        } catch (\Throwable) {
            return null;
        }

        if (! $res['ok'] || ! filled($res['content'])) {
            return null;
        }

        $raw = trim((string) $res['content']);
        if (preg_match('/\{[\s\S]*\}/', $raw, $m)) {
            $raw = $m[0];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded) || ! isset($decoded['blocks']) || ! is_array($decoded['blocks'])) {
            return null;
        }

        $blocks = [];
        foreach (array_slice($decoded['blocks'], 0, 10) as $b) {
            if (! is_array($b)) {
                continue;
            }
            $x = max(0, min(600, (int) ($b['x'] ?? 0)));
            $y = max(0, min(336, (int) ($b['y'] ?? 0)));
            $w = max(40, min(640 - $x, (int) ($b['w'] ?? 120)));
            $h = max(24, min(360 - $y, (int) ($b['h'] ?? 40)));
            $tone = in_array($b['tone'] ?? 'panel', ['dark', 'panel', 'accent'], true) ? $b['tone'] : 'panel';
            $label = mb_substr(trim(strip_tags((string) ($b['label'] ?? 'Region'))), 0, 48);

            $blocks[] = ['x' => $x, 'y' => $y, 'w' => $w, 'h' => $h, 'label' => $label, 'tone' => $tone];
        }

        if (count($blocks) < 3) {
            return null;
        }

        $sanitizeHex = static function (mixed $val, string $fallback): string {
            $str = is_string($val) ? trim($val) : '';

            return preg_match('/^#[0-9a-fA-F]{6}$/', $str) ? strtoupper($str) : $fallback;
        };

        $pal = is_array($decoded['palette'] ?? null) ? $decoded['palette'] : [];
        $typo = is_array($decoded['typography'] ?? null) ? $decoded['typography'] : [];
        $components = [];
        foreach (array_slice((array) ($decoded['components'] ?? []), 0, 10) as $comp) {
            if (is_string($comp) && trim($comp) !== '') {
                $components[] = mb_substr(trim(strip_tags($comp)), 0, 40);
            }
        }

        return [
            'summary' => mb_substr(trim(strip_tags((string) ($decoded['summary'] ?? ''))), 0, 600),
            'canvas_data' => [
                'canvas' => ['w' => 640, 'h' => 360],
                'header' => [
                    'title' => mb_substr($title, 0, 42),
                    'subtitle' => $project ? "{$project->code} / UI UX Pro Max AI Wireframe" : 'UI UX Pro Max AI Wireframe',
                ],
                'palette' => [
                    'bg' => $sanitizeHex($pal['bg'] ?? null, '#0B0C10'),
                    'surface' => $sanitizeHex($pal['surface'] ?? null, '#161922'),
                    'text' => $sanitizeHex($pal['text'] ?? null, '#F4F4F5'),
                    'muted' => $sanitizeHex($pal['muted'] ?? null, '#A1A1AA'),
                    'accent' => $sanitizeHex($pal['accent'] ?? null, '#FB923C'),
                ],
                'typography' => [
                    'heading' => mb_substr(trim(strip_tags((string) ($typo['heading'] ?? 'Plus Jakarta Sans'))), 0, 40),
                    'body' => mb_substr(trim(strip_tags((string) ($typo['body'] ?? 'Plus Jakarta Sans'))), 0, 40),
                ],
                'components' => $components,
                'blocks' => $blocks,
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function buildWireframeBlueprint(string $title, ?Project $project): array
    {
        $subtitle = $project ? "{$project->code} / {$project->stack}" : 'DEVFORGE Layout Draft';

        return [
            'canvas' => ['w' => 640, 'h' => 360],
            'header' => ['title' => mb_substr($title, 0, 42), 'subtitle' => $subtitle],
            'blocks' => [
                ['x' => 16, 'y' => 16, 'w' => 608, 'h' => 42, 'label' => 'Header / Nav + Primary CTA', 'tone' => 'dark'],
                ['x' => 16, 'y' => 72, 'w' => 128, 'h' => 272, 'label' => 'Sidebar', 'tone' => 'panel'],
                ['x' => 160, 'y' => 72, 'w' => 300, 'h' => 148, 'label' => 'Primary Workspace', 'tone' => 'accent'],
                ['x' => 476, 'y' => 72, 'w' => 148, 'h' => 148, 'label' => 'Inspector', 'tone' => 'panel'],
                ['x' => 160, 'y' => 236, 'w' => 224, 'h' => 108, 'label' => 'Data List', 'tone' => 'panel'],
                ['x' => 400, 'y' => 236, 'w' => 224, 'h' => 108, 'label' => 'Actions / Review', 'tone' => 'panel'],
            ],
        ];
    }
}

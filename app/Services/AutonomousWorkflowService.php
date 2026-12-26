<?php

namespace App\Services;

use App\Enums\AgentStatus;
use App\Enums\ProjectPhase;
use App\Models\Agent;
use App\Models\AgentMemory;
use App\Models\Approval;
use App\Models\CompanySetting;
use App\Models\DesignSketch;
use App\Models\OfficeMeeting;
use App\Models\Project;
use App\Models\Task;
use App\Models\TaskComment;
use App\Models\User;
use Throwable;

class AutonomousWorkflowService
{
    public function __construct(
        private readonly OrchestratorService $orchestrator,
        private readonly ModelGateway $gateway,
        private readonly OfficeActivityService $activity,
        private readonly ApprovalEngine $approvals,
        private readonly DeploymentService $deployments,
        private readonly TelegramMessenger $messenger,
    ) {}

    /** @return array{ok:bool, status:string, message:string} */
    public function startAutonomousProject(Project $project, ?string $chatId = null, string $lang = 'id'): array
    {
        $isId = $lang === 'id';
        $targetChatId = $this->messenger->resolveDirectorChatId($chatId ?: $project->telegram_chat_id);

        $project->forceFill([
            'auto_mode' => true,
            'telegram_chat_id' => $targetChatId ?: $project->telegram_chat_id,
        ])->save();

        $ceo = Agent::query()->where('slug', 'ceo')->first();
        if (! $ceo) {
            $msg = $isId ? 'Agent CEO tidak ditemukan di database.' : 'CEO agent not found in database.';
            $this->notify($targetChatId, $msg);

            return ['ok' => false, 'status' => 'error', 'message' => $msg];
        }

        $intakeTask = $project->tasks()->where('assigned_agent_id', $ceo->id)->where('phase', ProjectPhase::INTAKE->value)->latest()->first();
        if ($intakeTask) {
            $intakeTask->forceFill(['status' => 'in_progress', 'started_at' => now()])->save();
        }

        $ceo->forceFill([
            'status' => AgentStatus::WORKING,
            'is_online' => true,
            'active_task_id' => $intakeTask?->id,
            'activity_location' => 'desk',
            'activity_note' => "Evaluating {$project->code}: {$project->name}",
            'last_heartbeat_at' => now(),
        ])->save();

        $langRule = $isId
            ? 'Balas dalam Bahasa Indonesia yang jujur, ringkas, dan tegas (tanpa basa-basi).'
            : 'Respond honestly, concisely, and directly in English (no fluff or sycophancy).';

        $prompt = implode("\n\n", [
            "Evaluate incoming project {$project->code} ({$project->name}). Stack: {$project->stack}. Priority: {$project->priority}.",
            "Brief:\n{$project->brief}",
            'Deliver: strategic assessment, main risks, recommended scope guardrails, and authorization decision.',
            'If there is a serious blocker, risk, or design/scope choice that genuinely requires the Human Director decision BEFORE planning starts, end with a dedicated line starting with `[PERLU KEPUTUSAN]: ` or `[SARAN]: ` followed by the exact concise question. Otherwise authorize directly without adding those tags.',
            $langRule,
        ]);

        try {
            $res = $this->gateway->invoke($ceo, $prompt, $project, $intakeTask, [
                'project_code' => $project->code,
                'stack' => $project->stack,
                'priority' => $project->priority,
            ]);
        } catch (Throwable $e) {
            $err = $isId
                ? "Proyek {$project->code} dibuat, tetapi evaluasi @ceo gagal: {$e->getMessage()}\nCoba kirim `lanjut` nanti."
                : "Project {$project->code} created, but @ceo evaluation failed: {$e->getMessage()}\nSend `continue` to retry.";
            if ($intakeTask) {
                $intakeTask->forceFill(['status' => 'failed'])->save();
            }
            $this->notify($targetChatId, $err);

            return ['ok' => false, 'status' => 'error', 'message' => $err];
        }

        if (! $res['ok']) {
            $err = $isId
                ? "Proyek {$project->code} dibuat, tetapi model @ceo gagal: {$res['error']}\nCoba periksa API key di Model Registry lalu kirim `lanjut`."
                : "Project {$project->code} created, but @ceo model failed: {$res['error']}\nCheck Model Registry API keys then send `continue`.";
            if ($intakeTask) {
                $intakeTask->forceFill(['status' => 'failed'])->save();
            }
            $this->notify($targetChatId, $err);

            return ['ok' => false, 'status' => 'error', 'message' => $err];
        }

        $content = (string) $res['content'];
        $this->orchestrator->submitArtifact(
            $project,
            $ceo,
            'executive_report',
            "CEO Evaluation: {$project->code}",
            $content,
            $intakeTask,
            'ceo-evaluation.md'
        );

        $project->forceFill([
            'executive_summary' => mb_substr($content, 0, 1200),
        ])->save();

        $question = $this->extractEscalationQuestion($content);
        if ($question !== null) {
            if ($intakeTask) {
                $intakeTask->forceFill(['status' => 'review'])->save();
            }
            $project->forceFill([
                'awaiting_director_input' => true,
                'pending_question' => $question,
                'pending_question_agent_id' => $ceo->id,
            ])->save();

            $ask = $this->formatDirectorQuestion($project, $ceo, $question, $content, $isId);
            $this->notify($targetChatId, $ask);

            return ['ok' => true, 'status' => 'awaiting_input', 'message' => $ask];
        }

        if ($intakeTask) {
            $intakeTask->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
        }
        $project->forceFill(['ceo_authorized_at' => now()])->save();

        $pm = Agent::query()->where('slug', 'project-manager')->first();
        $planCount = 0;
        if ($pm && $project->tasks()->where('phase', '>', ProjectPhase::INTAKE->value)->doesntExist()) {
            $created = $this->orchestrator->generateWorkflowPlanTasks($project, $pm, $project->creator);
            $planCount = count($created);
        }

        $nextTask = $this->findNextReadyTask($project);
        $nextLine = $nextTask
            ? ($isId
                ? "Tahap berikutnya: {$nextTask->assignedAgent?->name} ({$nextTask->code}: {$nextTask->title})."
                : "Next step: {$nextTask->assignedAgent?->name} ({$nextTask->code}: {$nextTask->title}).")
            : '';

        $summary = mb_substr($content, 0, 900);
        $message = $isId
            ? implode("\n", array_filter([
                "Proyek {$project->code} ({$project->name}) disetujui @ceo ({$res['model']}).",
                '',
                $summary,
                '',
                "@pm membuat {$planCount} task berurutan lintas divisi.",
                $nextLine,
                'Mode auto aktif: kirim `lanjut` untuk menjalankan langkah berikutnya sekarang, atau buka halaman proyek di web agar auto-step berjalan otomatis. Kirim `/aktif` kapan saja untuk melihat siapa sedang mengerjakan apa.',
            ]))
            : implode("\n", array_filter([
                "Project {$project->code} ({$project->name}) authorized by @ceo ({$res['model']}).",
                '',
                $summary,
                '',
                "@pm generated {$planCount} sequenced cross-department tasks.",
                $nextLine,
                'Auto mode is on: send `continue` to execute the next step now, or keep the project page open for auto-stepping. Send `/active` anytime to see what each agent is working on.',
            ]));

        $this->sendWorkPhoto($targetChatId, $project, $ceo, $intakeTask, 'AUTHORIZED', $summary, $message, $isId);

        return ['ok' => true, 'status' => 'planned', 'message' => $message];
    }

    /** @return array{ok:bool, status:string, message:string, task_code?:string} */
    public function advanceProject(Project $project, ?string $chatId = null, int $maxSteps = 1, string $lang = 'id', bool $retryFailed = false): array
    {
        $isId = $lang === 'id';
        $targetChatId = $this->messenger->resolveDirectorChatId($chatId ?: $project->telegram_chat_id);
        $lastMessage = '';

        for ($i = 0; $i < max(1, $maxSteps); $i++) {
            $project->refresh();

            if ($project->awaiting_director_input) {
                $asker = $project->pendingQuestionAgent?->name ?? 'Agent';
                $msg = $isId
                    ? "Proyek {$project->code} menunggu jawaban Anda untuk {$asker}:\n{$project->pending_question}"
                    : "Project {$project->code} is waiting for your reply to {$asker}:\n{$project->pending_question}";

                return ['ok' => true, 'status' => 'awaiting_input', 'message' => $msg];
            }

            $pendingApproval = $this->findPendingApproval($project);
            if ($pendingApproval) {
                $msg = $this->formatApprovalPrompt($pendingApproval, $isId);

                return ['ok' => true, 'status' => 'awaiting_approval', 'message' => $msg];
            }

            $nextTask = $this->findNextReadyTask($project, $retryFailed);
            if (! $nextTask) {
                $gateResult = $this->handleNoReadyTask($project, $targetChatId, $isId);

                return $gateResult;
            }

            $stepResult = $this->executeTaskStep($project, $nextTask, $targetChatId, $isId);
            $lastMessage = $stepResult['message'];

            if (! $stepResult['ok'] || $stepResult['status'] !== 'completed') {
                return $stepResult;
            }
        }

        return ['ok' => true, 'status' => 'stepped', 'message' => $lastMessage];
    }

    /** @return array{reply:string, project:?Project}|null */
    public function handleNaturalReply(User $director, string $chatId, string $text, string $lang = 'id'): ?array
    {
        $isId = $lang === 'id';
        $trimmed = trim($text);
        $lower = mb_strtolower($trimmed);

        // 1. Live active-work question.
        if (preg_match('/(lagi ngapain|sedang ngapain|sedang kerjakan|kerja apa|siapa yang aktif|status tim|progres|progress|what are (the )?agents doing|who is working|current work|active agents)/i', $lower)) {
            return ['reply' => $this->activeWorkReport($lang), 'project' => null];
        }

        // 2. Pending unexpired Approval (strict Level 3 guard!).
        $pendingApproval = $this->findPendingApproval(null);
        if ($pendingApproval) {
            $classification = $this->classifyApprovalReply($lower, $pendingApproval->authorization_level, $pendingApproval->action_type);

            if ($classification === 'approve') {
                try {
                    $this->approvals->decide($pendingApproval, $director, 'approved', "Approved via Telegram: {$trimmed}");
                } catch (Throwable $e) {
                    return ['reply' => ($isId ? 'Gagal memproses approval: ' : 'Approval error: ').$e->getMessage(), 'project' => $pendingApproval->project];
                }

                $reply = $isId
                    ? "Approval #{$pendingApproval->id} ({$pendingApproval->title}) DISETUJUI."
                    : "Approval #{$pendingApproval->id} ({$pendingApproval->title}) APPROVED.";

                if ($pendingApproval->project && $pendingApproval->project->auto_mode) {
                    $next = $this->advanceProject($pendingApproval->project, $chatId, 1, $lang);
                    $reply .= "\n\n".$next['message'];
                }

                return ['reply' => $reply, 'project' => $pendingApproval->project];
            }

            if ($classification === 'reject') {
                try {
                    $this->approvals->decide($pendingApproval, $director, 'rejected', "Rejected via Telegram: {$trimmed}");
                } catch (Throwable $e) {
                    return ['reply' => ($isId ? 'Gagal menolak approval: ' : 'Rejection error: ').$e->getMessage(), 'project' => $pendingApproval->project];
                }

                if ($pendingApproval->project) {
                    $pendingApproval->project->forceFill(['auto_mode' => false])->save();
                }

                $reply = $isId
                    ? "Approval #{$pendingApproval->id} ({$pendingApproval->title}) DITOLAK. Eksekusi ditahan dan mode auto dijedakan."
                    : "Approval #{$pendingApproval->id} ({$pendingApproval->title}) REJECTED. Action blocked and auto mode paused.";

                return ['reply' => $reply, 'project' => $pendingApproval->project];
            }

            // If user asks a question or gives ambiguous text while Approval is pending, DO NOT approve!
            if (str_contains($trimmed, '?') || mb_strlen($trimmed) <= 120) {
                $asker = $pendingApproval->requestedByAgent
                    ?? Agent::query()->where('slug', 'project-manager')->first();
                $answer = '';
                if ($asker) {
                    $prompt = ($isId ? "Jawab pertanyaan Human Director secara jujur dalam Bahasa Indonesia.\n" : "Answer the Human Director honestly in English.\n")
                        ."Pending approval #{$pendingApproval->id} (Level {$pendingApproval->authorization_level}): {$pendingApproval->title}\n"
                        ."Detail: {$pendingApproval->description}\n\n"
                        ."Director asked: {$trimmed}";
                    $res = $this->gateway->invoke($asker, $prompt, $pendingApproval->project);
                    $answer = $res['ok'] ? "\n\n{$asker->name}: ".mb_substr((string) $res['content'], 0, 700) : '';
                }

                $reminder = $isId
                    ? "Approval #{$pendingApproval->id} (Level {$pendingApproval->authorization_level}: {$pendingApproval->title}) masih MENUNGGU keputusan tegas.\nBalas `setuju`".($pendingApproval->authorization_level === 3 ? ' (atau `setuju deploy produksi`)' : '').' untuk menyetujui, atau `tolak` untuk membatalkan.'
                    : "Approval #{$pendingApproval->id} (Level {$pendingApproval->authorization_level}: {$pendingApproval->title}) is still PENDING.\nReply `approve`".($pendingApproval->authorization_level === 3 ? ' (or `approve production`)' : '').' to authorize, or `reject` to hold.';

                return ['reply' => trim($reminder.$answer), 'project' => $pendingApproval->project];
            }
        }

        // 3. Pending Director input / AI suggestion question.
        $waitingProject = Project::query()
            ->where('awaiting_director_input', true)
            ->latest('updated_at')
            ->first();

        if ($waitingProject && ! preg_match('/^\/[a-z]/', $lower)) {
            $asker = $waitingProject->pendingQuestionAgent;
            $reviewTask = $waitingProject->tasks()->whereIn('status', ['review', 'blocked'])->latest()->first();

            AgentMemory::query()->create([
                'project_id' => $waitingProject->id,
                'agent_id' => $asker?->id,
                'scope' => 'project',
                'memory_key' => 'director_answer:'.now()->timestamp,
                'content' => "Question: {$waitingProject->pending_question}\nDirector reply: {$trimmed}",
                'source_type' => 'user',
                'source_id' => $director->id,
            ]);

            if ($reviewTask) {
                TaskComment::query()->create([
                    'task_id' => $reviewTask->id,
                    'author_type' => 'user',
                    'user_id' => $director->id,
                    'comment_type' => 'director_reply',
                    'body' => $trimmed,
                ]);
            }

            $waitingProject->forceFill([
                'awaiting_director_input' => false,
                'pending_question' => null,
                'pending_question_agent_id' => null,
                'auto_mode' => true,
            ])->save();

            $isPureAccept = (bool) preg_match('/^(ok|oke|sip|setuju|acc|lanjut|lanjutkan|bagus|gas|yes|approve|approved|go ahead|looks good|fine)\b[.!]*$/i', $lower);

            if ($reviewTask) {
                if ($isPureAccept && $reviewTask->status !== 'blocked') {
                    $reviewTask->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
                    if ($reviewTask->phase === ProjectPhase::INTAKE->value && ! $waitingProject->ceo_authorized_at) {
                        $waitingProject->forceFill(['ceo_authorized_at' => now()])->save();
                        $pm = Agent::query()->where('slug', 'project-manager')->first();
                        if ($pm && $waitingProject->tasks()->where('phase', '>', ProjectPhase::INTAKE->value)->doesntExist()) {
                            $this->orchestrator->generateWorkflowPlanTasks($waitingProject, $pm, $director);
                        }
                    }
                } elseif ($reviewTask->iteration_count < $reviewTask->max_iterations) {
                    $reviewTask->forceFill([
                        'status' => 'queued',
                        'iteration_count' => $reviewTask->iteration_count + 1,
                    ])->save();
                } else {
                    $reviewTask->forceFill(['status' => 'completed', 'completed_at' => now()])->save();
                }
            }

            $next = $this->advanceProject($waitingProject, $chatId, 1, $lang);
            $ack = $isId
                ? "Arahan Anda untuk {$waitingProject->code} dicatat.\n\n{$next['message']}"
                : "Your direction for {$waitingProject->code} has been recorded.\n\n{$next['message']}";

            return ['reply' => $ack, 'project' => $waitingProject];
        }

        // 4. Short natural continue/next trigger.
        if (preg_match('/^(lanjut|lanjutkan|gas|teruskan|jalan|continue|next|resume|proceed)\b[.!]*$/i', $lower)) {
            $project = Project::query()
                ->whereNotIn('status', ['delivered', 'archived'])
                ->latest('updated_at')
                ->first();

            if (! $project) {
                return [
                    'reply' => $isId ? 'Belum ada proyek aktif. Kirim `/template` untuk melihat format brief.' : 'No active projects yet. Send `/template` for the brief format.',
                    'project' => null,
                ];
            }

            $project->forceFill(['auto_mode' => true, 'telegram_chat_id' => $chatId])->save();
            $result = $this->advanceProject($project, $chatId, 1, $lang, true);

            return ['reply' => $result['message'], 'project' => $project];
        }

        // 5. Design Board natural feedback (short targeted design comments only).
        $looksLikeNewBrief = (bool) preg_match('/^(aplikasi|sistem|website|web app|platform|buat(kan)? aplikasi|bikin aplikasi|proyek|projek|build an?|create an?|develop an?)\b/i', $trimmed);
        if (! $looksLikeNewBrief && mb_strlen($trimmed) <= 220 && preg_match('/\b(desain|sketsa|tampilan|warna|tombol|kontras|layout|sidebar|header|font|spacing|design|sketch|wireframe|color|button|contrast)\b/i', $lower)) {
            $sketch = DesignSketch::query()->whereIn('status', ['draft', 'revision_requested'])->latest()->first();
            if ($sketch) {
                $action = 'note';
                if (preg_match('/\b(setuju|acc|approve|ok|oke|bagus|sip)\b/i', $lower) && ! preg_match('/\b(ubah|ganti|revisi|kurang|tapi|change|revise|fix|but)\b/i', $lower)) {
                    $action = 'approve';
                } elseif (preg_match('/\b(ubah|ganti|revisi|perbaiki|kurang|besar|kecil|gelap|terang|tambah|hapus|tighten|increase|change|revise|fix|bigger|smaller|darker|lighter)\b/i', $lower)) {
                    $action = 'revise';
                }

                $this->activity->submitDesignFeedback($sketch, $director, $trimmed, $action);

                return [
                    'reply' => $isId
                        ? "Masukan desain disimpan di Design Board: {$sketch->title} v{$sketch->fresh()->version} (aksi: {$action})."
                        : "Design feedback saved on Design Board: {$sketch->title} v{$sketch->fresh()->version} (action: {$action}).",
                    'project' => $sketch->project,
                ];
            }
        }

        return null;
    }

    public function activeWorkReport(string $lang = 'id'): string
    {
        $isId = $lang === 'id';
        $agents = Agent::query()->with(['activeTask', 'modelConfig'])->orderBy('sort_order')->get();
        $estimator = app(ProgressEstimator::class);
        $avgMap = $estimator->avgSecondsByAgent();
        $meeting = OfficeMeeting::query()->where('status', 'active')->latest('started_at')->first();
        $pendingApprovals = Approval::query()->where('status', 'pending')->get();
        $waitingProjects = Project::query()->with('pendingQuestionAgent')->where('awaiting_director_input', true)->get();

        $locMap = $isId ? [
            'desk' => 'Meja',
            'meeting_room' => 'Ruang Rapat',
            'server_room' => 'Ruang Server',
            'design_board' => 'Design Board',
            'garden' => 'Taman',
        ] : [
            'desk' => 'Desk',
            'meeting_room' => 'Meeting Room',
            'server_room' => 'Server Room',
            'design_board' => 'Design Board',
            'garden' => 'Garden',
        ];

        $busy = $agents->filter(fn (Agent $a): bool => in_array($a->status, [AgentStatus::WORKING, AgentStatus::THINKING, AgentStatus::COMMUNICATING, AgentStatus::REVIEWING, AgentStatus::ERROR], true));
        $idleCount = $agents->filter(fn (Agent $a): bool => $a->status === AgentStatus::IDLE)->count();
        $offlineCount = $agents->filter(fn (Agent $a): bool => $a->status === AgentStatus::OFFLINE)->count();

        $lines = [
            $isId ? 'Aktivitas Tim DEVFORGE AI (Live DB & Progres):' : 'DEVFORGE AI Live Team Activity & Progress (DB):',
        ];

        if ($busy->isEmpty()) {
            $lines[] = $isId
                ? '- Tidak ada agent yang sedang aktif memproses task saat ini.'
                : '- No agent is actively executing a task right now.';
        } else {
            foreach ($busy as $agent) {
                $loc = $locMap[$agent->effectiveActivityLocation()] ?? $agent->room_label;
                $eta = $estimator->forAgent($agent, $avgMap);
                $etaLabel = $eta['is_over_avg']
                    ? ($isId ? "melewati rata-rata ({$eta['elapsed_seconds']}s)" : "over avg ({$eta['elapsed_seconds']}s)")
                    : "ETA ~".ProgressEstimator::formatDuration($eta['eta_remaining_seconds'])." ({$eta['progress_pct']}%)";
                $taskPart = $agent->activeTask ? " | {$agent->activeTask->code}: {$agent->activeTask->title}" : '';
                $notePart = $agent->activity_note ? " ({$agent->activity_note})" : '';
                $lines[] = "- {$agent->name} [{$agent->status->value} | {$etaLabel}] @ {$loc}{$taskPart}{$notePart}";
            }
        }

        $lines[] = $isId
            ? "Ringkasan lain: {$idleCount} idle, {$offlineCount} offline (total {$agents->count()} agent)."
            : "Other agents: {$idleCount} idle, {$offlineCount} offline ({$agents->count()} total).";

        if ($meeting) {
            $lines[] = ($isId ? 'Rapat aktif: ' : 'Active meeting: ').$meeting->title.' ('.implode(', ', $meeting->participant_slugs).')';
        }

        $recentMsgs = \App\Models\AgentMessage::query()
            ->with(['senderAgent', 'recipientAgent'])
            ->whereNotNull('sender_agent_id')
            ->whereNotNull('recipient_agent_id')
            ->latest('id')
            ->limit(3)
            ->get();
        if ($recentMsgs->isNotEmpty()) {
            $lines[] = $isId ? "\nKomunikasi antar-agent terbaru:" : "\nLatest team communication:";
            foreach ($recentMsgs as $rm) {
                $snippet = mb_substr(trim((string) ($rm->payload['summary'] ?? $rm->payload['text'] ?? $rm->event_type)), 0, 110);
                $lines[] = "- {$rm->senderAgent?->name} -> {$rm->recipientAgent?->name}: {$snippet}";
            }
        }

        if ($waitingProjects->isNotEmpty()) {
            $lines[] = $isId ? "\nPertanyaan/Saran menunggu jawaban Anda:" : "\nQuestions/Suggestions awaiting your reply:";
            foreach ($waitingProjects as $wp) {
                $lines[] = "- {$wp->code} ({$wp->pendingQuestionAgent?->name}): {$wp->pending_question}";
            }
        }

        if ($pendingApprovals->isNotEmpty()) {
            $lines[] = $isId ? "\nApproval tertunda:" : "\nPending approvals:";
            foreach ($pendingApprovals as $ap) {
                $lines[] = "- #{$ap->id} [L{$ap->authorization_level}] {$ap->title}";
            }
        }

        $latestProject = Project::query()->whereNotIn('status', ['delivered', 'archived'])->latest('updated_at')->first();
        if ($latestProject) {
            $nextTask = $this->findNextReadyTask($latestProject);
            $projStats = $estimator->forProject($latestProject, $avgMap);
            $etaStr = ProgressEstimator::formatDuration($projStats['eta_remaining_seconds']);
            $lines[] = $isId
                ? "\nProyek terakhir: {$latestProject->code} ({$latestProject->name}) | Fase {$latestProject->phase}/13 | Progres {$projStats['progress_pct']}% ({$projStats['completed']}/{$projStats['total']} task) | Estimasi sisa: ~{$etaStr}".($nextTask ? " | Berikutnya: {$nextTask->assignedAgent?->name}" : '')
                : "\nLatest project: {$latestProject->code} ({$latestProject->name}) | Phase {$latestProject->phase}/13 | Progress {$projStats['progress_pct']}% ({$projStats['completed']}/{$projStats['total']} tasks) | Est. remaining: ~{$etaStr}".($nextTask ? " | Next: {$nextTask->assignedAgent?->name}" : '');
        }

        return implode("\n", $lines);
    }

    public function briefTemplate(string $lang = 'id'): string
    {
        if ($lang !== 'id') {
            return implode("\n", [
                'Copy, fill in [...], and send to Telegram:',
                '',
                '/project [Project Name] |',
                '[GOAL - @ceo] Problem solved & success KPI',
                '[PRIORITY - @pm] low/normal/high/critical + milestone',
                '[USERS & FEATURES - @ba] Roles + core feature list',
                '[ARCH & INTEGRATIONS - @architect] Stack + external APIs',
                '[UI/UX - @uiux] Theme, palette preference, required screens',
                '[DATA - @db] Main entities, relationships, uniqueness rules',
                '[BACKEND - @backend] Business rules & required endpoints',
                '[FRONTEND - @frontend] Mobile/desktop + key interactions',
                '[TESTS - @qa] Must-pass flows & edge cases',
                '[SECURITY - @security] Sensitive data & RBAC permissions',
                '[REVIEW - @reviewer] Ponytail rules (minimal, honest defects)',
                '[DEPLOY - @devops] Target env & backup constraints',
                '[NON-GOALS] What must NOT be built now',
            ]);
        }

        return implode("\n", [
            'Salin template ini, isi bagian [...], lalu kirim ke bot:',
            '',
            '/proyek [Nama Proyek] |',
            '[TUJUAN BISNIS - @ceo] Masalah, hasil, dan KPI sukses',
            '[PRIORITAS & TARGET - @pm] low/normal/high/critical + deadline',
            '[PENGGUNA & FITUR - @ba] Role user + daftar fitur inti',
            '[ARSITEKTUR - @architect] Stack + integrasi luar / API',
            '[DESAIN UI/UX - @uiux] Tema, warna, halaman wajib, referensi',
            '[DATA - @db] Entitas utama, relasi, aturan unik/audit',
            '[BACKEND - @backend] Aturan bisnis & endpoint penting',
            '[FRONTEND - @frontend] Mobile/desktop + interaksi utama',
            '[UJI KRITIS - @qa] Alur wajib lulus & edge case',
            '[KEAMANAN - @security] Data sensitif & batas hak akses',
            '[REVIEW - @reviewer] Patuh Ponytail (ringkas, kritik jujur)',
            '[DEPLOY - @devops] Target server & kebutuhan backup',
            '[NON-GOALS] Yang TIDAK boleh dibuat pada tahap ini',
        ]);
    }

    /** @return array{ok:bool, status:string, message:string, task_code?:string} */
    private function executeTaskStep(Project $project, Task $task, ?string $chatId, bool $isId): array
    {
        $agent = $task->assignedAgent;
        if (! $agent) {
            $task->forceFill(['status' => 'completed', 'completed_at' => now()])->save();

            return ['ok' => true, 'status' => 'completed', 'message' => "Task {$task->code} skipped (no assigned agent).", 'task_code' => $task->code];
        }

        $isReviewerRole = in_array($agent->slug, ['qa-engineer', 'security-engineer', 'code-reviewer'], true);
        $task->forceFill(['status' => 'in_progress', 'started_at' => now()])->save();

        $agent->forceFill([
            'status' => $isReviewerRole ? AgentStatus::REVIEWING : AgentStatus::WORKING,
            'is_online' => true,
            'active_task_id' => $task->id,
            'activity_location' => $agent->slug === 'ui-ux-designer' ? 'design_board' : 'desk',
            'activity_note' => "{$task->code}: {$task->title}",
            'activity_until' => now()->addMinutes(5),
            'last_heartbeat_at' => now(),
        ])->save();

        if ($project->phase < $task->phase) {
            $project->forceFill([
                'phase' => $task->phase,
                'status' => ProjectPhase::tryFrom($task->phase)?->slug() ?? $project->status,
            ])->save();
        }

        $this->notify($chatId, $isId
            ? "Sedang bekerja: {$agent->name} menangani {$task->code} ({$task->title})."
            : "Now working: {$agent->name} started {$task->code} ({$task->title}).");

        $recentArtifacts = $project->artifacts()
            ->where('type', '!=', 'clarification_request')
            ->latest()
            ->limit(4)
            ->get()
            ->reverse();
        $artifactContext = [];
        foreach ($recentArtifacts as $art) {
            $cleanSummary = $this->stripEscalationMarkers((string) $art->summary);
            if (mb_strlen($cleanSummary) >= 20) {
                $artifactContext[] = "[{$art->type}] {$art->title}: ".mb_substr($cleanSummary, 0, 260);
            }
        }

        $directorAnswers = AgentMemory::query()
            ->where('project_id', $project->id)
            ->where('memory_key', 'like', 'director_answer:%')
            ->latest('id')
            ->limit(6)
            ->pluck('content')
            ->all();

        $langRule = $isId
            ? 'Balas dalam Bahasa Indonesia yang jelas, jujur, dan spesifik.'
            : 'Respond clearly, honestly, and specifically in English.';

        $promptParts = [
            "Project: {$project->code} ({$project->name}) | Stack: {$project->stack} | Phase: {$task->phase}",
            "Your assigned task ({$task->code}): {$task->title}",
        ];
        if ($directorAnswers !== []) {
            $promptParts[] = "FINAL DIRECTOR DECISIONS ALREADY ANSWERED (DO NOT re-ask these questions, follow them strictly):\n".implode("\n", $directorAnswers);
        }
        $promptParts[] = "Brief:\n".mb_substr((string) $project->brief, 0, 2200);
        if ($artifactContext !== []) {
            $promptParts[] = "Previous department summaries:\n".implode("\n", $artifactContext);
        }
        if ($agent->slug === 'database-engineer') {
            $promptParts[] = "CODE DELIVERABLE REQUIREMENT: Include a REAL runnable SQL schema inside a fenced block labeled exactly:\n```sql:database/schema.sql\n-- Complete CREATE TABLE, PK/FK, indexes, seed rows\n```\nPlus a brief Indonesian/English explanation of the tables.";
        } elseif ($agent->slug === 'backend-developer') {
            $promptParts[] = "CODE DELIVERABLE REQUIREMENT: Include REAL Laravel/PHP code inside fenced blocks labeled with exact paths, e.g.:\n```php:routes/web.php\n...\n```\n```php:app/Http/Controllers/AppController.php\n...\n```\nWrite clean, working code matching the project brief and DB schema (no placeholders).";
        } elseif ($agent->slug === 'frontend-developer') {
            $sketch = DesignSketch::query()->where('project_id', $project->id)->latest()->first();
            $palNote = $sketch && is_array(data_get($sketch->canvas_data, 'palette'))
                ? 'Use UI/UX Design Board palette tokens: '.json_encode(data_get($sketch->canvas_data, 'palette')).'. '
                : '';
            $promptParts[] = $palNote."RUNNABLE WEB APP REQUIREMENT: Build a REAL, complete, interactive, responsive web application that opens directly in a browser with zero build step and zero broken external CDN links. Output three fenced code blocks labeled EXACTLY:\n```html:index.html\n<!DOCTYPE html> ... linking ./styles.css and ./app.js ...\n```\n```css:styles.css\n/* Complete modern responsive styling */\n```\n```js:app.js\n// Real working interactions, form validation, calculations, and localStorage persistence\n```\nEvery feature requested in the brief must actually work in the browser.";
        }
        if ($isReviewerRole) {
            $promptParts[] = 'If you detect a CRITICAL defect or security vulnerability that MUST block release, include a dedicated line starting with `[CRITICAL_BLOCKER]: ` explaining the exact defect.';
        }
        $promptParts[] = 'Produce your concrete deliverable first. Only if a BRAND NEW trade-off not covered by the decisions above genuinely blocks work, add one line starting with `[PERLU KEPUTUSAN]: ` or `[SARAN]: `.';
        $promptParts[] = $langRule;

        $sketchNote = '';
        if ($agent->slug === 'ui-ux-designer') {
            $sketch = $this->activity->createDesignSketch(
                $project,
                $project->name.' Wireframe',
                "Initial AI wireframe for {$project->code} following UI UX Pro Max guidelines.",
                null,
                $project->creator,
                true,
            );
            $sketchNote = $isId
                ? "\nSketsa Design Board v{$sketch->version} ({$sketch->source_mode}) diperbarui di kantor 3D & /design-board. Balas dengan catatan desain kapan saja untuk revisi."
                : "\nDesign Board sketch v{$sketch->version} ({$sketch->source_mode}) updated in 3D office & /design-board. Reply with design notes anytime to revise.";

            if (data_get($sketch->canvas_data, 'layout_source') === 'llm_ui_ux_pro_max' || $sketch->source_mode === 'llm_ui_ux_pro_max') {
                $cd = $sketch->canvas_data ?? [];
                $palette = (array) ($cd['palette'] ?? []);
                $typo = (array) ($cd['typography'] ?? []);
                $comps = (array) ($cd['components'] ?? []);
                $specMd = implode("\n\n", [
                    "# UI/UX Design Spec & Wireframe: {$project->name}",
                    "Summary: {$sketch->summary}",
                    'Palette (WCAG AA checked target): '.json_encode($palette),
                    'Typography: '.json_encode($typo),
                    'Components: '.implode(', ', $comps),
                    'Layout regions: '.count((array) ($cd['blocks'] ?? [])).' blocks on 640x360 canvas.',
                    "View & revise at `/design-board` or reply directly on Telegram.",
                ]);
                $this->orchestrator->submitArtifact(
                    $project,
                    $agent,
                    'design_spec',
                    "{$task->code}: {$task->title}",
                    $specMd,
                    $task,
                    strtolower($task->code).'.md',
                );
                $task->forceFill(['status' => 'completed', 'completed_at' => now()])->save();

                $nextTask = $this->findNextReadyTask($project);
                $nextLine = $nextTask
                    ? ($isId
                        ? "Berikutnya: {$nextTask->assignedAgent?->name} ({$nextTask->code})."
                        : "Next: {$nextTask->assignedAgent?->name} ({$nextTask->code}).")
                    : '';

                $msg = ($isId
                    ? "Selesai: {$agent->name} membuat wireframe AI mengikuti aturan UI UX Pro Max ({$task->code}).\n\n{$sketch->summary}"
                    : "Completed: {$agent->name} drafted an AI wireframe following UI UX Pro Max rules ({$task->code}).\n\n{$sketch->summary}")
                    .$sketchNote
                    .($nextLine !== '' ? "\n\n{$nextLine}" : '');
                $this->sendWorkPhoto($chatId, $project, $agent, $task, 'COMPLETED', $sketch->summary."\nComponents: ".implode(', ', $comps), $msg, $isId, [], $sketch);

                return ['ok' => true, 'status' => 'completed', 'message' => $msg, 'task_code' => $task->code];
            }
        }

        $invokeContext = in_array($agent->slug, ['database-engineer', 'backend-developer', 'frontend-developer'], true)
            ? ['disable_web_tools' => true]
            : [];

        try {
            $res = $this->gateway->invoke($agent, implode("\n\n", $promptParts), $project, $task, $invokeContext);
        } catch (Throwable $e) {
            $task->forceFill(['status' => 'failed'])->save();
            $msg = $isId
                ? "Error pada {$agent->name} ({$task->code}): {$e->getMessage()}\nKirim `lanjut` untuk mengulang."
                : "Error on {$agent->name} ({$task->code}): {$e->getMessage()}\nSend `continue` to retry.";
            $this->notify($chatId, $msg);

            return ['ok' => false, 'status' => 'error', 'message' => $msg, 'task_code' => $task->code];
        }

        if (! $res['ok']) {
            $task->forceFill(['status' => 'failed'])->save();
            $msg = $isId
                ? "Gagal menjalankan {$agent->name} ({$task->code}): {$res['error']}\nKirim `lanjut` setelah diperbaiki."
                : "Failed running {$agent->name} ({$task->code}): {$res['error']}\nSend `continue` once resolved.";
            $this->notify($chatId, $msg);

            return ['ok' => false, 'status' => 'error', 'message' => $msg, 'task_code' => $task->code];
        }

        $content = (string) $res['content'];
        $cleanBody = $this->stripEscalationMarkers($content);
        $question = $this->extractEscalationQuestion($content);
        $isDuplicateQuestion = $question !== null && $this->isAlreadyAnsweredQuestion($project, $question);
        $isQuestionOnly = mb_strlen($cleanBody) < 40;

        $artifactType = ($question !== null && $isQuestionOnly) ? 'clarification_request' : match ($agent->slug) {
            'business-analyst' => 'srs_brd',
            'system-architect' => 'architecture',
            'ui-ux-designer' => 'design_spec',
            'database-engineer' => 'database_schema',
            'backend-developer' => 'backend_spec',
            'frontend-developer' => 'frontend_spec',
            'qa-engineer' => 'qa_report',
            'security-engineer' => 'security_review',
            'code-reviewer' => 'code_review',
            'devops-engineer' => 'deployment_plan',
            default => 'deliverable',
        };

        $this->orchestrator->submitArtifact(
            $project,
            $agent,
            $artifactType,
            "{$task->code}: {$task->title}",
            $isDuplicateQuestion && $cleanBody !== '' ? $cleanBody : $content,
            $task,
            strtolower($task->code).'.md',
        );

        if (in_array($agent->slug, ['backend-developer', 'database-engineer'], true) && ! $isQuestionOnly) {
            $this->activity->sendToServerRoom($agent, "Menyimpan {$task->code} ke Ruang Server", $project, 60);
        }

        // Write real generated source files into agent-workspaces/_projects/<slug>/ and sync Git/GitHub.
        $writtenFiles = [];
        $codeNote = '';
        if (in_array($agent->slug, ['database-engineer', 'backend-developer', 'frontend-developer'], true) && ! $isQuestionOnly) {
            $codeSvc = app(ProjectCodeService::class);
            $fallbackFile = $agent->slug === 'frontend-developer' ? 'index.html' : ($agent->slug === 'database-engineer' ? 'database/schema.sql' : null);
            $writtenFiles = $codeSvc->extractAndWriteFiles($project, $content, $fallbackFile);
            if ($writtenFiles !== []) {
                $this->orchestrator->logEvent(
                    $project,
                    $task->phase,
                    'code.files_written',
                    'info',
                    "{$agent->name} wrote ".count($writtenFiles).' code file(s): '.implode(', ', $writtenFiles),
                    $agent,
                    null,
                    $task,
                    ['files' => $writtenFiles],
                );
                $codeNote = ($isId ? "\nFile kode ditulis: " : "\nCode files written: ").implode(', ', $writtenFiles);
                if ($codeSvc->entryHtmlPath($project) !== null) {
                    $previewUrl = url("/projects/{$project->id}/preview");
                    $codeNote .= ($isId ? "\nLive Preview: " : "\nLive Preview: ").$previewUrl;
                }
            }
        }

        $repoNote = '';
        if (! app()->runningUnitTests() && in_array($agent->slug, ['database-engineer', 'backend-developer', 'frontend-developer', 'devops-engineer'], true) && ! $isQuestionOnly) {
            $ghCfg = app(GitHubService::class)->config();
            if ($ghCfg['auto_push'] || ! $ghCfg['configured']) {
                $sync = app(GitHubService::class)->syncAndPush($project, $project->creator, "feat({$project->code}): {$agent->name} completed {$task->code}");
                $repoNote = "\n".$sync['message'];
            }
        }

        // Check for critical blocker reported honestly by QA/Security/Reviewer.
        $blocker = $this->extractCriticalBlocker($content);
        if ($blocker !== null) {
            $task->forceFill(['status' => 'blocked'])->save();
            $project->forceFill([
                'awaiting_director_input' => true,
                'pending_question' => "CRITICAL BLOCKER: {$blocker}",
                'pending_question_agent_id' => $agent->id,
            ])->save();
            $this->orchestrator->logEvent($project, $task->phase, 'workflow.critical_blocker', 'critical', "{$agent->name} flagged blocker: {$blocker}", $agent, null, $task);

            $msg = $this->formatDirectorQuestion($project, $agent, "BLOCKER KRITIS: {$blocker}", $content, $isId);
            $this->sendWorkPhoto($chatId, $project, $agent, $task, 'BLOCKED', $content, $msg, $isId, $writtenFiles, $sketch ?? null);

            return ['ok' => true, 'status' => 'awaiting_input', 'message' => $msg, 'task_code' => $task->code];
        }

        // Check for genuine NEW AI question/suggestion needing Director input (suppress already-answered duplicates!).
        if ($question !== null && $isDuplicateQuestion) {
            $this->orchestrator->logEvent(
                $project,
                $task->phase,
                'workflow.duplicate_question_suppressed',
                'info',
                "{$agent->name} repeated an already-answered question on {$task->code}; suppressed using Director memory.",
                $agent,
                null,
                $task,
            );
            $content = $cleanBody !== ''
                ? $cleanBody
                : ($isId
                    ? "Catatan: {$agent->name} mengulang pertanyaan yang sudah pernah Anda jawab, sehingga keputusan sebelumnya tetap dipakai dan task dilanjutkan."
                    : "Note: {$agent->name} repeated an already-answered question, so your prior decision remains in effect and the task continued.");
        } elseif ($question !== null) {
            $task->forceFill(['status' => 'review'])->save();
            $project->forceFill([
                'awaiting_director_input' => true,
                'pending_question' => $question,
                'pending_question_agent_id' => $agent->id,
            ])->save();

            $msg = $this->formatDirectorQuestion($project, $agent, $question, $content, $isId).$sketchNote;
            $this->sendWorkPhoto($chatId, $project, $agent, $task, 'NEEDS INPUT', $content, $msg, $isId, $writtenFiles, $sketch ?? null);

            return ['ok' => true, 'status' => 'awaiting_input', 'message' => $msg, 'task_code' => $task->code];
        }

        $task->forceFill(['status' => 'completed', 'completed_at' => now()])->save();

        $nextTask = $this->findNextReadyTask($project);
        if ($nextTask && $nextTask->assignedAgent && $nextTask->assignedAgent->id !== $agent->id) {
            $this->orchestrator->sendMessage(
                senderType: 'agent',
                senderUser: null,
                senderAgent: $agent,
                recipientType: 'agent',
                recipientAgent: $nextTask->assignedAgent,
                eventType: 'task_handoff',
                payload: [
                    'from_task' => $task->code,
                    'to_task' => $nextTask->code,
                    'summary' => mb_substr($cleanBody !== '' ? $cleanBody : $content, 0, 260),
                ],
                project: $project,
                task: $nextTask,
                priority: $project->priority,
            );
            // Reset sender back to IDLE after dispatching the handoff so desks/beds reflect real state.
            $agent->forceFill([
                'status' => AgentStatus::IDLE,
                'active_task_id' => null,
                'activity_note' => null,
                'last_heartbeat_at' => now(),
            ])->save();
        }

        $nextLine = $nextTask
            ? ($isId
                ? "Berikutnya: {$nextTask->assignedAgent?->name} ({$nextTask->code})."
                : "Next: {$nextTask->assignedAgent?->name} ({$nextTask->code}).")
            : ($isId ? 'Semua task selesai, memeriksa gerbang deploy berikutnya.' : 'All tasks complete, checking next deployment gate.');

        $msg = ($isId
            ? "Selesai: {$agent->name} ({$res['model']}) menuntaskan {$task->code}.\n\n"
            : "Completed: {$agent->name} ({$res['model']}) finished {$task->code}.\n\n")
            .mb_substr($content, 0, 680)
            .$sketchNote
            .$codeNote
            .$repoNote
            ."\n\n{$nextLine}";

        $this->sendWorkPhoto($chatId, $project, $agent, $task, 'COMPLETED', $cleanBody !== '' ? $cleanBody : $content, $msg, $isId, $writtenFiles, $sketch ?? null);

        return ['ok' => true, 'status' => 'completed', 'message' => $msg, 'task_code' => $task->code];
    }

    /** @return array{ok:bool, status:string, message:string} */
    private function handleNoReadyTask(Project $project, ?string $chatId, bool $isId): array
    {
        // Auto-recover interrupted/stale in_progress tasks (> 4 min old without a recent run) so projects never freeze.
        $recovered = $this->recoverStaleInProgressTasks($project);
        if ($recovered > 0) {
            $nextAfterRecovery = $this->findNextReadyTask($project);
            if ($nextAfterRecovery) {
                return $this->executeTaskStep($project, $nextAfterRecovery, $chatId, $isId);
            }
        }

        $openCount = $project->tasks()->whereIn('status', ['pending', 'queued', 'in_progress', 'review', 'blocked', 'failed'])->count();
        if ($openCount > 0) {
            $firstOpen = $project->tasks()->whereIn('status', ['blocked', 'failed', 'review', 'in_progress'])->first();
            $msg = $firstOpen
                ? ($isId
                    ? "Belum bisa lanjut: {$firstOpen->code} berstatus `{$firstOpen->status}` ({$firstOpen->title})."
                    : "Cannot proceed: {$firstOpen->code} is `{$firstOpen->status}` ({$firstOpen->title}).")
                : ($isId ? 'Menunggu dependensi task selesai.' : 'Waiting on task dependencies.');

            return ['ok' => true, 'status' => 'waiting', 'message' => $msg];
        }

        $completedCount = $project->tasks()->where('status', 'completed')->count();
        if ($completedCount < 2) {
            return [
                'ok' => true,
                'status' => 'idle',
                'message' => $isId ? "Proyek {$project->code} belum punya rencana task lengkap." : "Project {$project->code} does not have a complete task plan yet.",
            ];
        }

        if ($project->hasCriticalReleaseBlocker()) {
            $msg = $isId
                ? "GERBANG RILIS TERBLOKIR pada {$project->code}: ada temuan kritis QA/Security yang belum diselesaikan."
                : "RELEASE GATE BLOCKED on {$project->code}: unresolved critical QA or security findings exist.";
            $this->notify($chatId, $msg);

            return ['ok' => false, 'status' => 'blocked', 'message' => $msg];
        }

        $staging = $project->environments()->where('name', 'staging')->first();
        if ($staging) {
            $stagingDeployed = $staging->deploymentLogs()->exists();
            if (! $stagingDeployed) {
                $stagingApproval = $this->approvals->hasValidApprovalForDeployment($project, $staging);
                if (! $stagingApproval) {
                    $approval = $this->deployments->requestEnvironmentApproval($project, $staging);
                    $msg = $this->formatApprovalPrompt($approval, $isId);
                    $this->notify($chatId, $msg);

                    return ['ok' => true, 'status' => 'awaiting_approval', 'message' => $msg];
                }

                $this->deployments->deploy($project, $staging, $project->creator, 'staging');
                $project->forceFill(['phase' => ProjectPhase::STAGING->value, 'status' => 'staging'])->save();
                $msg = $isId
                    ? "Deploy Staging untuk {$project->code} diotorisasi (Approval #{$stagingApproval->id}). Mengajukan gerbang Production berikutnya."
                    : "Staging deploy for {$project->code} authorized (Approval #{$stagingApproval->id}). Preparing Production gate next.";
                $this->notify($chatId, $msg);

                return ['ok' => true, 'status' => 'staging_authorized', 'message' => $msg];
            }
        }

        $production = $project->environments()->where('name', 'production')->first();
        if ($production) {
            $prodDeployed = $production->deploymentLogs()->exists();
            if (! $prodDeployed) {
                $prodApproval = $this->approvals->hasValidApprovalForDeployment($project, $production);
                if (! $prodApproval) {
                    $approval = $this->deployments->requestEnvironmentApproval($project, $production);
                    $msg = $this->formatApprovalPrompt($approval, $isId);
                    $this->notify($chatId, $msg);

                    return ['ok' => true, 'status' => 'awaiting_approval', 'message' => $msg];
                }

                $this->deployments->deploy($project, $production, $project->creator, 'main');
                $project->forceFill([
                    'phase' => ProjectPhase::DELIVERY->value,
                    'status' => 'delivered',
                    'auto_mode' => false,
                ])->save();

                $msg = $isId
                    ? "SELESAI: {$project->code} ({$project->name}) diotorisasi untuk Production (Approval #{$prodApproval->id}) dan masuk status Delivered. Semua artefak dan laporan tersedia di web DEVFORGE AI."
                    : "DELIVERED: {$project->code} ({$project->name}) authorized for Production (Approval #{$prodApproval->id}). All artifacts and reports are ready in the DEVFORGE AI web portal.";
                $this->notify($chatId, $msg);

                return ['ok' => true, 'status' => 'delivered', 'message' => $msg];
            }
        }

        $project->forceFill(['phase' => ProjectPhase::DELIVERY->value, 'status' => 'delivered', 'auto_mode' => false])->save();

        return [
            'ok' => true,
            'status' => 'delivered',
            'message' => $isId ? "Proyek {$project->code} selesai dan berstatus Delivered." : "Project {$project->code} is Delivered.",
        ];
    }

    private function recoverStaleInProgressTasks(Project $project, int $staleMinutes = 4): int
    {
        $cutoff = now()->subMinutes($staleMinutes);
        $stale = $project->tasks()
            ->where('status', 'in_progress')
            ->where(fn ($q) => $q->whereNull('started_at')->orWhere('started_at', '<', $cutoff))
            ->get();

        foreach ($stale as $task) {
            $task->forceFill(['status' => 'queued'])->save();
            $this->orchestrator->logEvent(
                $project,
                $task->phase,
                'task.stale_recovered',
                'warning',
                "Auto-recovered stale in_progress task {$task->code} back to queue after interruption.",
                $task->assignedAgent,
                null,
                $task,
            );
        }

        return $stale->count();
    }

    private function findNextReadyTask(Project $project, bool $includeFailed = false): ?Task
    {
        $this->recoverStaleInProgressTasks($project);
        $statuses = $includeFailed ? ['queued', 'pending', 'failed'] : ['queued', 'pending'];
        $candidates = $project->tasks()
            ->with(['assignedAgent', 'dependencies'])
            ->whereIn('status', $statuses)
            ->orderBy('phase')
            ->orderBy('id')
            ->get();

        foreach ($candidates as $task) {
            $allDepsDone = $task->dependencies->every(fn (Task $dep): bool => $dep->status === 'completed');
            if ($allDepsDone) {
                return $task;
            }
        }

        return null;
    }

    private function findPendingApproval(?Project $project): ?Approval
    {
        return Approval::query()
            ->with(['project', 'requestedByAgent', 'environment'])
            ->where('status', 'pending')
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->when($project, fn ($q) => $q->where('project_id', $project->id))
            ->latest()
            ->first();
    }

    private function extractEscalationQuestion(string $content): ?string
    {
        if (preg_match('/^\[(PERLU KEPUTUSAN|SARAN|APPROVAL|QUESTION)\]\s*:\s*(.+)$/im', $content, $m)) {
            return mb_substr(trim($m[2]), 0, 600);
        }

        return null;
    }

    private function stripEscalationMarkers(string $content): string
    {
        $lines = preg_split('/\r?\n/', $content) ?: [];
        $kept = [];
        foreach ($lines as $line) {
            if (preg_match('/^\s*\[(PERLU KEPUTUSAN|SARAN|APPROVAL|QUESTION|Incomplete output[^\]]*)\]/i', $line)) {
                continue;
            }
            $kept[] = $line;
        }

        return trim(implode("\n", $kept));
    }

    private function isAlreadyAnsweredQuestion(Project $project, string $question): bool
    {
        $normalize = static function (string $s): string {
            $lower = mb_strtolower($s);
            $stripped = preg_replace('/[^a-z0-9\s]+/u', ' ', $lower) ?? $lower;

            return trim(preg_replace('/\s+/', ' ', $stripped) ?? '');
        };

        $target = $normalize($question);
        if ($target === '') {
            return false;
        }

        $memories = AgentMemory::query()
            ->where('project_id', $project->id)
            ->where('memory_key', 'like', 'director_answer:%')
            ->pluck('content');

        foreach ($memories as $mem) {
            if (preg_match('/Question:\s*(.+?)(?:\r?\nDirector reply:|$)/is', (string) $mem, $m)) {
                $existing = $normalize($m[1]);
                if ($existing === '') {
                    continue;
                }
                if ($existing === $target) {
                    return true;
                }
                similar_text($existing, $target, $pct);
                if ($pct >= 72.0) {
                    return true;
                }
            }
        }

        return false;
    }

    private function extractCriticalBlocker(string $content): ?string
    {
        if (preg_match('/^\[CRITICAL_BLOCKER\]\s*:\s*(.+)$/im', $content, $m)) {
            return mb_substr(trim($m[1]), 0, 600);
        }

        return null;
    }

    private function classifyApprovalReply(string $lower, int $level, string $actionType): string
    {
        if (str_contains($lower, '?')) {
            return 'ambiguous';
        }

        if (preg_match('/\b(tolak|jangan|batal|batalkan|stop|tidak|reject|deny|cancel|no)\b/i', $lower)) {
            return 'reject';
        }

        if (preg_match('/\b(tapi|mungkin|kalau|ragu|belum|nanti|tunggu|tunda|but|maybe|perhaps|later|wait|hold|unsure)\b/i', $lower)) {
            return 'ambiguous';
        }

        if ($level >= 3) {
            if (preg_match('/^(setuju|acc|approve|approved|izinkan|konfirmasi|confirm)\b[.!]*$/i', $lower)) {
                return 'approve';
            }
            if ($actionType === 'deploy_production' && preg_match('/\b(setuju|acc|approve|approved|izinkan|konfirmasi|confirm)\b/i', $lower) && preg_match('/\b(produksi|production|prod|deploy|rilis|release)\b/i', $lower)) {
                return 'approve';
            }

            return 'ambiguous';
        }

        if (preg_match('/\b(setuju|acc|ok|oke|boleh|lanjut|lanjutkan|ya|iya|sip|gas|approve|approved|yes|go ahead|proceed)\b/i', $lower)) {
            return 'approve';
        }

        return 'ambiguous';
    }

    private function formatDirectorQuestion(Project $project, Agent $agent, string $question, string $fullContent, bool $isId): string
    {
        $excerpt = mb_substr($fullContent, 0, 500);

        return $isId
            ? implode("\n", [
                "[PERLU MASUKAN ANDA] {$project->code} dari {$agent->name}:",
                $question,
                '',
                "Konteks singkat:\n{$excerpt}",
                '',
                'Balas langsung dengan bahasa biasa (misal: "setuju", "ubah jadi ...", atau tanyakan dulu). Tim otomatis lanjut setelah Anda menjawab.',
            ])
            : implode("\n", [
                "[INPUT NEEDED] {$project->code} from {$agent->name}:",
                $question,
                '',
                "Short context:\n{$excerpt}",
                '',
                'Reply in plain language (for example: "approve", "change it to ...", or ask a follow-up). The team resumes after your answer.',
            ]);
    }

    private function formatApprovalPrompt(Approval $approval, bool $isId): string
    {
        $levelLabel = $approval->authorization_level >= 3
            ? ($isId ? 'LEVEL 3 (Kontrol Penuh Human Director)' : 'LEVEL 3 (Strict Human Director Control)')
            : ($isId ? 'LEVEL 2 (Perlu Persetujuan)' : 'LEVEL 2 (Approval Required)');

        return $isId
            ? implode("\n", [
                "[BUTUH APPROVAL] #{$approval->id} | {$levelLabel}",
                "Aksi: {$approval->title}",
                "Detail: {$approval->description}",
                '',
                $approval->authorization_level >= 3
                    ? 'Balas tegas `setuju deploy produksi` (atau `setuju`) untuk mengizinkan, atau `tolak` untuk menahan. Pertanyaan atau jawaban ragu tidak akan dieksekusi.'
                    : 'Balas `setuju`/`acc` untuk mengizinkan, `tolak` untuk menahan, atau tanya dulu jika perlu penjelasan.',
            ])
            : implode("\n", [
                "[APPROVAL REQUIRED] #{$approval->id} | {$levelLabel}",
                "Action: {$approval->title}",
                "Details: {$approval->description}",
                '',
                $approval->authorization_level >= 3
                    ? 'Reply explicitly `approve production` (or `approve`) to authorize, or `reject` to hold. Ambiguous replies will never trigger execution.'
                    : 'Reply `approve` to authorize, `reject` to hold, or ask a question first.',
            ]);
    }

    /** @param array<int, string> $writtenFiles */
    private function sendWorkPhoto(
        ?string $chatId,
        Project $project,
        Agent $agent,
        ?Task $task,
        string $statusLabel,
        string $bodyText,
        string $captionText,
        bool $isId,
        array $writtenFiles = [],
        ?DesignSketch $sketch = null,
    ): void {
        if (! $chatId) {
            return;
        }

        $previewSvc = app(WorkPreviewImageService::class);
        $tip = $previewSvc->buildReviewHint($agent->slug, $isId);
        $img = $previewSvc->createDeliverableImage(
            $project,
            $agent,
            $task,
            $statusLabel,
            $bodyText,
            $tip,
            $writtenFiles,
            $sketch,
        );

        if ($img['path'] !== null) {
            $sent = $this->messenger->sendPhoto($chatId, $img['path'], mb_substr($captionText, 0, 960));
            if ($sent) {
                return;
            }
        }

        $this->messenger->send($chatId, $captionText);
    }

    private function notify(?string $chatId, string $text): void
    {
        if (! $chatId) {
            return;
        }
        $this->messenger->send($chatId, $text);
    }
}

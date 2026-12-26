<?php

namespace App\Services;

use App\Enums\AgentStatus;
use App\Models\Agent;
use App\Models\Approval;
use App\Models\CompanySetting;
use App\Models\CrmConversation;
use App\Models\CrmMessage;
use App\Models\OfficeMeeting;
use App\Models\Project;
use App\Models\User;
use Throwable;

class CrmService
{
    public function __construct(
        private readonly ModelGateway $gateway,
        private readonly OrchestratorService $orchestrator,
        private readonly AutonomousWorkflowService $workflow,
        private readonly OfficeActivityService $activity,
    ) {}

    public function getOrCreateConversation(string $channel, string $chatId, ?string $customerName = null, ?User $user = null, string $lang = 'id'): CrmConversation
    {
        $conv = CrmConversation::query()
            ->where('channel', $channel)
            ->where('external_chat_id', $chatId)
            ->where('status', '!=', 'closed')
            ->latest('id')
            ->first();

        if (! $conv) {
            $conv = CrmConversation::query()->create([
                'channel' => $channel,
                'external_chat_id' => $chatId,
                'user_id' => $user?->id,
                'customer_name' => $customerName ?: ($user?->name ?? 'Customer'),
                'language' => $lang,
                'status' => 'discovery',
                'collected_requirements' => [],
                'last_message_at' => now(),
            ]);
        }

        return $conv;
    }

    public function startNewConversation(string $channel, string $chatId, ?string $customerName = null, ?User $user = null, string $lang = 'id'): CrmConversation
    {
        CrmConversation::query()
            ->where('channel', $channel)
            ->where('external_chat_id', $chatId)
            ->where('status', '!=', 'closed')
            ->update(['status' => 'closed']);

        return $this->getOrCreateConversation($channel, $chatId, $customerName, $user, $lang);
    }

    /**
     * Handle any natural-language message from a customer through the CRM AI Agent with persistent context.
     *
     * @return array{ok:bool, reply:string, conversation:CrmConversation, project:?Project}
     */
    public function handleCustomerMessage(
        string $channel,
        string $chatId,
        string $text,
        ?string $customerName = null,
        ?User $director = null,
        ?string $detectedLang = null,
    ): array {
        $trimmed = trim($text);
        $conv = $this->getOrCreateConversation($channel, $chatId, $customerName, $director, $detectedLang ?: 'id');

        if ($detectedLang && $this->hasStrongLanguageSignal($trimmed)) {
            $conv->forceFill(['language' => $detectedLang])->save();
        }
        $lang = $conv->language ?: ($detectedLang ?: 'id');
        $isId = $lang === 'id';

        CrmMessage::query()->create([
            'conversation_id' => $conv->id,
            'sender_type' => 'customer',
            'body' => $trimmed,
            'created_at' => now(),
        ]);
        $conv->forceFill(['last_message_at' => now()])->save();

        // 1. Deterministic safety gates first: never let an LLM bypass pending Approvals or Director clarifications.
        if ($director) {
            $hasPendingApproval = Approval::query()
                ->where('status', 'pending')
                ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                ->exists();
            $hasWaitingProject = Project::query()->where('awaiting_director_input', true)->exists();
            $isShortStatusOrContinue = (bool) preg_match('/^(lanjut|lanjutkan|gas|teruskan|jalan|continue|next|resume|proceed)\b[.!]*$/i', mb_strtolower($trimmed))
                || (bool) preg_match('/\b(progres|progress|sampai mana|sudah selesai|gimana kabar|status|update|lagi ngapain|sedang ngapain|sedang kerja|kerja apa|siapa yang aktif|lagi kerja|what are (the )?agents doing|who is working|current work)\b/i', mb_strtolower($trimmed));

            if ($hasPendingApproval || $hasWaitingProject || $isShortStatusOrContinue) {
                $handled = $this->workflow->handleNaturalReply($director, $chatId, $trimmed, $lang);
                if ($handled !== null) {
                    $this->storeCrmReply($conv, $handled['reply'], ['routed_via' => 'workflow_gate']);

                    return ['ok' => true, 'reply' => $handled['reply'], 'conversation' => $conv->fresh(), 'project' => $handled['project']];
                }
            }
        }

        // 2. Invoke the AI Customer Relations Manager (CRM) agent with full conversation memory & real DB snapshot.
        $crm = Agent::query()->where('slug', 'customer-relations-manager')->first();
        if (! $crm) {
            $fallback = $isId
                ? 'Maaf, agent Customer Relations Manager belum terdaftar. Jalankan seeder organisasi terlebih dahulu.'
                : 'Sorry, the Customer Relations Manager agent is not registered yet. Run the organization seeder first.';
            $this->storeCrmReply($conv, $fallback, ['error' => 'missing_crm_agent']);

            return ['ok' => false, 'reply' => $fallback, 'conversation' => $conv->fresh(), 'project' => $conv->project];
        }

        $crm->forceFill([
            'status' => AgentStatus::COMMUNICATING,
            'is_online' => true,
            'activity_location' => 'desk',
            'activity_note' => "Chatting with {$conv->customer_name} ({$channel})",
            'activity_until' => now()->addMinutes(3),
            'last_heartbeat_at' => now(),
        ])->save();

        $prompt = $this->buildCrmPrompt($conv, $trimmed, $lang);
        $autoLlm = $channel === 'web' || (bool) CompanySetting::getValue('telegram_auto_dispatch_llm', false);

        if (! $autoLlm) {
            $queuedMsg = $isId
                ? 'Halo! Pesan Anda sudah diterima di Front Office (CRM) dan disimpan dalam riwayat percakapan. Aktifkan opsi dispatch LLM di Settings agar CRM membalas otomatis dengan AI.'
                : 'Hello! Your message was received by Front Office (CRM) and saved in conversation history. Enable LLM auto-dispatch in Settings for live AI replies.';
            $this->storeCrmReply($conv, $queuedMsg, ['mode' => 'queued']);

            return ['ok' => true, 'reply' => $queuedMsg, 'conversation' => $conv->fresh(), 'project' => $conv->project];
        }

        try {
            $res = $this->gateway->invoke($crm, $prompt, $conv->project);
        } catch (Throwable $e) {
            $errMsg = $isId
                ? "Maaf, saya sedang mengalami gangguan teknis saat memproses pesan Anda ({$e->getMessage()}). Pesan Anda sudah saya catat dan tidak hilang."
                : "Sorry, I hit a technical issue while processing your message ({$e->getMessage()}). Your message has been saved.";
            $this->storeCrmReply($conv, $errMsg, ['error' => $e->getMessage()]);

            return ['ok' => false, 'reply' => $errMsg, 'conversation' => $conv->fresh(), 'project' => $conv->project];
        }

        if (! $res['ok']) {
            $errMsg = $isId
                ? "Maaf, model AI CRM belum bisa merespons saat ini: {$res['error']}. Pesan Anda tetap tersimpan di Front Office."
                : "Sorry, the CRM AI model could not respond right now: {$res['error']}. Your message is safely saved in Front Office.";
            $this->storeCrmReply($conv, $errMsg, ['error' => $res['error']]);

            return ['ok' => false, 'reply' => $errMsg, 'conversation' => $conv->fresh(), 'project' => $conv->project];
        }

        $parsed = $this->parseCrmOutput((string) $res['content'], $lang);
        $reqs = array_merge($conv->collected_requirements ?? [], array_filter($parsed['requirements_update'], fn ($v): bool => is_string($v) && trim($v) !== '' && strtolower(trim($v)) !== 'null'));

        $updates = [
            'collected_requirements' => $reqs,
            'last_question_key' => $parsed['last_question_key'] ?: $conv->last_question_key,
            'last_message_at' => now(),
        ];

        if ($parsed['draft_brief']) {
            $updates['draft_brief'] = $parsed['draft_brief'];
        }
        if ($parsed['ready_to_submit'] && $conv->status === 'discovery') {
            $updates['status'] = 'brief_ready';
        }
        $conv->forceFill($updates)->save();

        $reply = $parsed['reply'];
        $linkedProject = $conv->project;

        // 3. Handle meeting request via PM coordination.
        if ($parsed['intent'] === 'meeting_request' && $director && $parsed['meeting_topic']) {
            $meeting = $this->activity->startMeeting(
                ['ceo', 'project-manager', 'customer-relations-manager'],
                $parsed['meeting_topic'],
                "Requested by customer via CRM: {$trimmed}",
                $conv->project,
                $director,
            );
            $reply .= "\n\n".($isId
                ? "Saya sudah menjadwalkan rapat di Ruang Rapat: {$meeting->title}."
                : "I have opened a sync in the Meeting Room: {$meeting->title}.");
        }

        // 4. Route confirmed brief STRICTLY to CEO (never directly to specialist agents!).
        // Deterministic guard: never let a small local model turn a question or unconfirmed message into a project.
        $isQuestion = str_contains($trimmed, '?');
        $hasExplicitSubmitIntent = ! $isQuestion
            && (bool) preg_match('/\b(kirim(kan)?|submit|mulai|kerjakan|kerjain|gas|lanjutkan|setuju kirim|buat(kan|in)?|bikin(in)?|send to ceo|start (the )?project|go ahead|proceed|build (me|a|an|this)|make (me|a|an|this)|create (me|a|an|this))\b/i', $trimmed);
        $clearlyRequestsAppBuild = ! $isQuestion
            && mb_strlen($trimmed) >= 45
            && (bool) preg_match('/\b(buatin|bikinin|buatkan|langsung buat|langsung bikin|tolong buat|tolong bikin|make me|build me)\b/i', $trimmed)
            && (bool) preg_match('/\b(web|website|aplikasi|app|sistem|toko|kasir|pos|portal|dashboard|booking|inventori|inventory|landing|keuangan)\b/i', $trimmed);

        $shouldSubmit = ($parsed['intent'] === 'submit_brief' && $hasExplicitSubmitIntent) || $clearlyRequestsAppBuild;

        if ($shouldSubmit && $director && ! $conv->project_id) {
            $submitted = $this->submitConversationBriefToCeo($conv, $director, $chatId, $lang);
            if ($submitted['ok']) {
                $linkedProject = $submitted['project'];
                $reply .= "\n\n".$submitted['message'];
            } else {
                $reply .= "\n\n".$submitted['message'];
            }
        } elseif ($parsed['intent'] === 'submit_brief' && ! $hasExplicitSubmitIntent && ! $conv->project_id) {
            $conv->forceFill(['status' => 'brief_ready'])->save();
        }

        // 5. Relay revision request strictly through CEO -> PM.
        if ($parsed['intent'] === 'revision_request' && $conv->project) {
            $ceo = Agent::query()->where('slug', 'ceo')->first();
            if ($ceo) {
                $this->orchestrator->sendMessage(
                    senderType: 'agent',
                    senderUser: null,
                    senderAgent: $crm,
                    recipientType: 'agent',
                    recipientAgent: $ceo,
                    eventType: 'crm_revision_request',
                    payload: ['conversation_id' => $conv->id, 'customer_feedback' => $trimmed],
                    project: $conv->project,
                    priority: 'high',
                );
            }
            $this->orchestrator->logEvent($conv->project, $conv->project->phase, 'crm.revision_relayed', 'info', "CRM relayed customer revision request to CEO for {$conv->project->code}.", $crm, $director);
        }

        $this->storeCrmReply($conv, $reply, [
            'model' => $res['model'],
            'intent' => $parsed['intent'],
            'ready_to_submit' => $parsed['ready_to_submit'],
        ]);

        return [
            'ok' => true,
            'reply' => $reply,
            'conversation' => $conv->fresh(),
            'project' => $linkedProject,
        ];
    }

    /** @return array{ok:bool, project:?Project, message:string} */
    public function submitConversationBriefToCeo(CrmConversation $conv, User $director, ?string $chatId = null, string $lang = 'id'): array
    {
        $isId = $lang === 'id';
        $reqs = $conv->collected_requirements ?? [];
        $name = trim((string) ($reqs['project_name'] ?? ''));
        if ($name === '') {
            $name = $isId ? 'Proyek dari '.$conv->customer_name : 'Project from '.$conv->customer_name;
        }

        $brief = trim((string) $conv->draft_brief);
        if (mb_strlen($brief) < 20) {
            $brief = $this->compileStructuredBrief($name, $reqs, $conv);
        }

        if (mb_strlen($brief) < 20) {
            return [
                'ok' => false,
                'project' => null,
                'message' => $isId
                    ? 'Brief belum cukup lengkap untuk dikirim ke CEO. Ceritakan minimal tujuan dan fitur utama proyek terlebih dahulu.'
                    : 'The brief does not have enough detail yet for the CEO. Please share at least the main goal and core features first.',
            ];
        }

        $priority = strtolower(trim((string) ($reqs['priority'] ?? 'normal')));
        if (! in_array($priority, ['low', 'normal', 'high', 'critical'], true)) {
            $priority = 'normal';
        }

        $project = $this->orchestrator->createProjectFromBrief($director, mb_substr($name, 0, 120), $brief, $priority, 'laravel-livewire-tailwind');
        $project->forceFill([
            'auto_mode' => true,
            'telegram_chat_id' => $chatId ?: ($conv->channel === 'telegram' ? $conv->external_chat_id : null),
        ])->save();

        $conv->forceFill([
            'project_id' => $project->id,
            'draft_brief' => $brief,
            'status' => 'submitted_to_ceo',
        ])->save();

        $crm = Agent::query()->where('slug', 'customer-relations-manager')->first();
        $ceo = Agent::query()->where('slug', 'ceo')->first();
        if ($crm && $ceo) {
            $this->orchestrator->sendMessage(
                senderType: 'agent',
                senderUser: null,
                senderAgent: $crm,
                recipientType: 'agent',
                recipientAgent: $ceo,
                eventType: 'crm_brief_submission',
                payload: ['conversation_id' => $conv->id, 'project_code' => $project->code, 'requirements' => $reqs],
                project: $project,
                priority: $priority,
            );
        }

        $ceoNote = $isId
            ? "Brief sudah saya teruskan ke CEO sebagai proyek {$project->code} ({$project->name}). CEO akan meninjau terlebih dahulu lalu mengoordinasikan Project Manager."
            : "I have submitted the brief to the CEO as project {$project->code} ({$project->name}). The CEO will evaluate it first and coordinate with the Project Manager.";

        if ((bool) CompanySetting::getValue('telegram_auto_dispatch_llm', false) || $conv->channel === 'web') {
            $eval = $this->workflow->startAutonomousProject($project, $project->telegram_chat_id, $lang);
            if ($eval['ok']) {
                $conv->forceFill(['status' => 'active_project'])->save();
            }

            return ['ok' => $eval['ok'], 'project' => $project, 'message' => $ceoNote."\n\n".$eval['message']];
        }

        return ['ok' => true, 'project' => $project, 'message' => $ceoNote];
    }

    public function recordExternalProject(string $channel, string $chatId, Project $project, string $rawBrief, ?User $director = null, string $lang = 'id'): void
    {
        $conv = $this->getOrCreateConversation($channel, $chatId, $director?->name, $director, $lang);
        $conv->forceFill([
            'project_id' => $project->id,
            'draft_brief' => $rawBrief,
            'status' => 'active_project',
            'last_message_at' => now(),
        ])->save();

        CrmMessage::query()->create([
            'conversation_id' => $conv->id,
            'sender_type' => 'system',
            'body' => "Project {$project->code} ({$project->name}) created and routed to CEO.",
            'metadata' => ['project_id' => $project->id],
            'created_at' => now(),
        ]);
    }

    private function storeCrmReply(CrmConversation $conv, string $body, array $metadata = []): void
    {
        CrmMessage::query()->create([
            'conversation_id' => $conv->id,
            'sender_type' => 'crm',
            'body' => $body,
            'metadata' => $metadata,
            'created_at' => now(),
        ]);
        $conv->forceFill(['last_message_at' => now()])->save();
    }

    private function buildCrmPrompt(CrmConversation $conv, string $latestText, string $lang): string
    {
        $history = $conv->messages()->reorder('id', 'desc')->limit(12)->get()->reverse();
        $historyLines = [];
        foreach ($history as $m) {
            $role = $m->sender_type === 'customer' ? 'CUSTOMER' : ($m->sender_type === 'crm' ? 'CRM' : 'SYSTEM');
            $historyLines[] = "{$role}: ".mb_substr($m->body, 0, 500);
        }

        $projects = Project::query()->withCount([
            'tasks',
            'tasks as completed_tasks_count' => fn ($q) => $q->where('status', 'completed'),
        ])->latest('updated_at')->limit(5)->get();

        $projectLines = [];
        foreach ($projects as $p) {
            $projectLines[] = "- {$p->code} ({$p->name}): Phase {$p->phase}/13 ({$p->phaseLabel()}), status={$p->status}, tasks={$p->completed_tasks_count}/{$p->tasks_count} done, awaiting_input=".($p->awaiting_director_input ? 'yes' : 'no');
        }

        $meeting = OfficeMeeting::query()->where('status', 'active')->latest('started_at')->first();
        $pendingApprovals = Approval::query()->where('status', 'pending')->count();
        $reqsJson = json_encode($conv->collected_requirements ?? new \stdClass(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return implode("\n\n", [
            'LIVE COMPANY FACTS (NEVER invent facts outside this list):',
            'Projects: '.($projectLines !== [] ? "\n".implode("\n", $projectLines) : 'None yet'),
            'Active Meeting: '.($meeting ? $meeting->title.' ('.implode(', ', $meeting->participant_slugs).')' : 'None'),
            'Pending Approvals: '.$pendingApprovals,
            'Conversation Status: '.$conv->status,
            'Preferred Language: '.($lang === 'id' ? 'Bahasa Indonesia' : 'English'),
            'Already Collected Requirements (DO NOT re-ask these!): '.$reqsJson,
            "Recent Conversation History:\n".implode("\n", $historyLines),
            "Latest Customer Message:\n{$latestText}",
            'NON-CODER COMMUNICATION RULES: Assume the customer may NOT know programming terms (avoid PHP, Laravel, ERD, API, Git jargon unless they ask). Talk naturally like a helpful studio admin in everyday language. If they describe a website/app AND want it built right away (even in 1 message, e.g. "buatin web kasir kopi yang ada laporan harian"), set intent="submit_brief", summarize it cleanly in draft_brief, and warmly tell them the team is starting! If the idea is still vague or is a question, ask AT MOST 1 simple question and keep intent="gather_requirements" or "chat".',
            'RESPONSE CONTRACT: Reply strictly with a valid JSON object (no markdown fences, no extra commentary) using this schema:',
            '{"reply":"natural warm human response matching customer language, AT MOST 1 clarifying question if needed, no robotic filler, no invented numbers/dates","language":"id|en","intent":"chat|status_inquiry|gather_requirements|confirm_brief|submit_brief|revision_request|approval_inquiry|meeting_request","requirements_update":{"project_name":"","goal":"","features":"","target_users":"","budget":"","priority":"","deadline":"","constraints":""},"ready_to_submit":false,"draft_brief":"","last_question_key":"","meeting_topic":""}',
            'Use intent="submit_brief" ONLY when the customer clearly wants you to build/start/submit the project AND describes at least the main goal or features (never for questions).',
        ]);
    }

    /** @return array{reply:string, intent:string, requirements_update:array<string, string>, ready_to_submit:bool, draft_brief:?string, last_question_key:?string, meeting_topic:?string} */
    private function parseCrmOutput(string $raw, string $lang): array
    {
        $clean = trim(preg_replace('/<think>[\s\S]*?<\/think>/i', '', $raw) ?? $raw);
        $jsonCandidate = $clean;
        if (preg_match('/\{[\s\S]*\}/', $clean, $m)) {
            $jsonCandidate = $m[0];
        }

        $decoded = json_decode($jsonCandidate, true);
        if (is_array($decoded) && isset($decoded['reply']) && is_string($decoded['reply'])) {
            $reqs = [];
            foreach ((array) ($decoded['requirements_update'] ?? []) as $k => $v) {
                if (is_string($k) && is_string($v) && trim($v) !== '') {
                    $reqs[$k] = trim($v);
                }
            }

            return [
                'reply' => trim($decoded['reply']),
                'intent' => is_string($decoded['intent'] ?? null) ? $decoded['intent'] : 'chat',
                'requirements_update' => $reqs,
                'ready_to_submit' => (bool) ($decoded['ready_to_submit'] ?? false),
                'draft_brief' => filled($decoded['draft_brief'] ?? null) ? (string) $decoded['draft_brief'] : null,
                'last_question_key' => filled($decoded['last_question_key'] ?? null) ? mb_substr((string) $decoded['last_question_key'], 0, 60) : null,
                'meeting_topic' => filled($decoded['meeting_topic'] ?? null) ? mb_substr((string) $decoded['meeting_topic'], 0, 120) : null,
            ];
        }

        // Graceful fallback when a small local model returns plain natural prose instead of strict JSON.
        // Strip echoed transcript lines (e.g. "CUSTOMER: ... / CRM: ...") that 3B models sometimes mimic.
        $cleanedLines = [];
        foreach (preg_split('/\r?\n/', $clean) ?: [] as $ln) {
            if (preg_match('/^\s*(CUSTOMER|CRM|SYSTEM)\s*:/i', $ln)) {
                continue;
            }
            $cleanedLines[] = $ln;
        }
        $fallbackReply = trim(preg_replace('/^```[a-z]*\s*|\s*```$/i', '', implode("\n", $cleanedLines)) ?? '');
        if ($fallbackReply === '') {
            $fallbackReply = $lang === 'id'
                ? 'Halo! Boleh ceritakan sedikit tentang kebutuhan atau proyek yang ingin Anda diskusikan?'
                : 'Hi! Could you tell me a bit about the project or question you have in mind?';
        }

        return [
            'reply' => mb_substr($fallbackReply, 0, 1800),
            'intent' => 'chat',
            'requirements_update' => [],
            'ready_to_submit' => false,
            'draft_brief' => null,
            'last_question_key' => null,
            'meeting_topic' => null,
        ];
    }

    /** @param array<string, mixed> $reqs */
    private function compileStructuredBrief(string $name, array $reqs, CrmConversation $conv): string
    {
        $lines = ["Project: {$name}"];
        foreach ([
            'goal' => 'Business Goal',
            'target_users' => 'Target Users',
            'features' => 'Core Features',
            'budget' => 'Budget',
            'priority' => 'Priority',
            'deadline' => 'Target Deadline',
            'constraints' => 'Constraints',
        ] as $key => $label) {
            if (! empty($reqs[$key])) {
                $lines[] = "{$label}: {$reqs[$key]}";
            }
        }

        if (count($lines) <= 1) {
            $customerMsgs = $conv->messages()->where('sender_type', 'customer')->pluck('body')->all();
            $lines[] = "Customer Notes:\n".implode("\n", array_slice($customerMsgs, -6));
        }

        return implode("\n", $lines);
    }

    private function hasStrongLanguageSignal(string $text): bool
    {
        return (bool) preg_match('/\b(halo|hai|saya|aku|kamu|tolong|mau|ingin|buat|bikin|proyek|projek|gimana|bagaimana|apakah|sudah|belum|bisa|tidak|terima|kasih|hello|hi|please|want|need|build|project|status|how|what|thanks)\b/i', $text);
    }
}

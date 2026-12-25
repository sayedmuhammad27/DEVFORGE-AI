<?php

namespace App\Services;

use App\Models\Agent;
use App\Models\CompanySetting;
use App\Models\Project;
use App\Models\TelegramMessage;
use App\Models\User;
use Illuminate\Support\Facades\Http;
use Throwable;

class TelegramService
{
    public const TAG_ALIASES = [
        'ceo' => 'ceo',
        'pm' => 'project-manager',
        'manager' => 'project-manager',
        'project-manager' => 'project-manager',
        'ba' => 'business-analyst',
        'analyst' => 'business-analyst',
        'business-analyst' => 'business-analyst',
        'architect' => 'system-architect',
        'arch' => 'system-architect',
        'system-architect' => 'system-architect',
        'uiux' => 'ui-ux-designer',
        'ui' => 'ui-ux-designer',
        'ux' => 'ui-ux-designer',
        'designer' => 'ui-ux-designer',
        'ui-ux-designer' => 'ui-ux-designer',
        'frontend' => 'frontend-developer',
        'fe' => 'frontend-developer',
        'frontend-developer' => 'frontend-developer',
        'backend' => 'backend-developer',
        'be' => 'backend-developer',
        'backend-developer' => 'backend-developer',
        'database' => 'database-engineer',
        'db' => 'database-engineer',
        'database-engineer' => 'database-engineer',
        'qa' => 'qa-engineer',
        'tester' => 'qa-engineer',
        'qa-engineer' => 'qa-engineer',
        'security' => 'security-engineer',
        'sec' => 'security-engineer',
        'security-engineer' => 'security-engineer',
        'reviewer' => 'code-reviewer',
        'review' => 'code-reviewer',
        'ponytail' => 'code-reviewer',
        'code-reviewer' => 'code-reviewer',
        'devops' => 'devops-engineer',
        'infra' => 'devops-engineer',
        'devops-engineer' => 'devops-engineer',
    ];

    public function __construct(
        private readonly OrchestratorService $orchestrator,
        private readonly OfficeActivityService $activity,
        private readonly ModelGateway $gateway,
        private readonly AuditService $audit,
    ) {}

    /** @return array<int, string> */
    public function parseTaggedSlugs(string $text): array
    {
        if (! preg_match_all('/@([a-zA-Z0-9_-]+)/', $text, $matches)) {
            return [];
        }

        $slugs = [];
        foreach ($matches[1] as $raw) {
            $key = strtolower($raw);
            if ($key === 'all') {
                return Agent::query()->orderBy('sort_order')->pluck('slug')->all();
            }
            if (isset(self::TAG_ALIASES[$key])) {
                $slugs[] = self::TAG_ALIASES[$key];
            }
        }

        return array_values(array_unique($slugs));
    }

    /** @return array{ok:bool, status:string, reply:string} */
    public function handleIncomingUpdate(array $update, bool $sendOutbound = true): array
    {
        $updateId = isset($update['update_id']) ? (int) $update['update_id'] : null;
        if ($updateId !== null && TelegramMessage::query()->where('telegram_update_id', $updateId)->exists()) {
            return ['ok' => true, 'status' => 'duplicate', 'reply' => ''];
        }

        $msg = $update['message'] ?? $update['edited_message'] ?? null;
        if (! is_array($msg) || ! isset($msg['text'], $msg['chat']['id'])) {
            return ['ok' => true, 'status' => 'ignored', 'reply' => ''];
        }

        $chatId = (string) $msg['chat']['id'];
        $fromUserId = isset($msg['from']['id']) ? (string) $msg['from']['id'] : '';
        $text = trim((string) $msg['text']);
        $taggedSlugs = $this->parseTaggedSlugs($text);

        if (! $this->isAuthorizedUser($fromUserId)) {
            $reply = 'Access denied. Register your Telegram numeric user ID in DEVFORGE AI Settings.';
            TelegramMessage::query()->create([
                'telegram_update_id' => $updateId,
                'chat_id' => $chatId,
                'from_user_id' => $fromUserId ?: null,
                'direction' => 'in',
                'tagged_slugs' => $taggedSlugs,
                'raw_text' => $text,
                'reply_text' => $reply,
                'status' => 'rejected',
            ]);
            $this->audit->recordUserAction(null, 'telegram.unauthorized', 'telegram_message', null, 'warning', [
                'from_user_id' => $fromUserId,
                'chat_id' => $chatId,
            ]);
            if ($sendOutbound) {
                $this->sendReply($chatId, $reply);
            }

            return ['ok' => false, 'status' => 'rejected', 'reply' => $reply];
        }

        $director = User::query()->where('is_active', true)->orderBy('id')->first();
        $project = null;
        $reply = $this->processCommand($text, $taggedSlugs, $director, $project);

        TelegramMessage::query()->create([
            'telegram_update_id' => $updateId,
            'chat_id' => $chatId,
            'from_user_id' => $fromUserId ?: null,
            'direction' => 'in',
            'tagged_slugs' => $taggedSlugs,
            'raw_text' => $text,
            'reply_text' => $reply,
            'project_id' => $project?->id,
            'status' => 'processed',
        ]);

        if ($sendOutbound && $reply !== '') {
            $this->sendReply($chatId, $reply);
        }

        return ['ok' => true, 'status' => 'processed', 'reply' => $reply];
    }

    public function sendReply(string $chatId, string $text): bool
    {
        $token = CompanySetting::getSecret('telegram_bot_token');
        if (! $token) {
            return false;
        }

        try {
            $response = Http::timeout(15)->post("https://api.telegram.org/bot{$token}/sendMessage", [
                'chat_id' => $chatId,
                'text' => mb_substr($text, 0, 3900),
            ]);

            return $response->successful();
        } catch (Throwable) {
            return false;
        }
    }

    public function registerWebhook(string $webhookUrl): array
    {
        $token = CompanySetting::getSecret('telegram_bot_token');
        $secret = CompanySetting::getSecret('telegram_webhook_secret');
        if (! $token) {
            return ['ok' => false, 'error' => 'Telegram bot token is not configured.'];
        }

        $payload = ['url' => $webhookUrl];
        if ($secret) {
            $payload['secret_token'] = $secret;
        }

        $response = Http::timeout(15)->post("https://api.telegram.org/bot{$token}/setWebhook", $payload);
        if ($response->failed()) {
            return ['ok' => false, 'error' => 'HTTP '.$response->status().': '.mb_substr($response->body(), 0, 200)];
        }

        return ['ok' => (bool) data_get($response->json(), 'ok'), 'description' => (string) data_get($response->json(), 'description', '')];
    }

    public function isAuthorizedUser(string $fromUserId): bool
    {
        if ($fromUserId === '') {
            return false;
        }

        $raw = (string) CompanySetting::getValue('telegram_allowed_user_ids', '');
        $allowed = array_values(array_filter(array_map('trim', explode(',', $raw))));

        return in_array($fromUserId, $allowed, true);
    }

    /** @param array<int, string> $taggedSlugs */
    private function processCommand(string $text, array $taggedSlugs, ?User $director, ?Project &$project): string
    {
        $lower = strtolower($text);

        if ($lower === '/start' || $lower === '/help') {
            return implode("\n", [
                'DEVFORGE AI Telegram Control Ready.',
                'Commands:',
                '- /project Name | Detailed project brief',
                '- /status or /report (PM report from live DB)',
                '- /meeting @pm @backend Topic (gathers agents in Meeting Room)',
                '- /endmeeting (returns agents to desks)',
                '- @tag instruction (dispatch to specific agent)',
                'Tags: @ceo @pm @ba @architect @uiux @frontend @backend @database @qa @security @reviewer @devops @all',
            ]);
        }

        if ($lower === '/status' || $lower === '/report') {
            $project = Project::query()->latest()->first();

            return $this->activity->generateProjectReport($project);
        }

        if (str_starts_with($lower, '/endmeeting')) {
            $ended = $this->activity->endMeeting(null, $director);

            return $ended
                ? "Meeting ended: {$ended->title}. Agents returned to desks."
                : 'No active meeting running.';
        }

        if (str_starts_with($lower, '/meeting')) {
            $topic = trim(preg_replace('/^\/meeting\b/i', '', $text) ?? '');
            $topicClean = trim(preg_replace('/@[a-zA-Z0-9_-]+/', '', $topic) ?? '') ?: 'Team Sync';
            $participants = $taggedSlugs !== [] ? $taggedSlugs : ['ceo', 'project-manager', 'backend-developer', 'ui-ux-designer'];
            $project = Project::query()->latest()->first();
            $meeting = $this->activity->startMeeting($participants, $topicClean, $topic, $project, $director);

            return "Meeting started: {$meeting->title}\nParticipants gathered: ".implode(', ', $meeting->participant_slugs);
        }

        if (str_starts_with($lower, '/project')) {
            if (! $director) {
                return 'No active Human Director account exists yet. Complete /setup first.';
            }
            $body = trim(preg_replace('/^\/project\b/i', '', $text) ?? '');
            if (str_contains($body, '|')) {
                [$name, $brief] = array_map('trim', explode('|', $body, 2));
            } else {
                $name = mb_substr($body, 0, 50) ?: 'Telegram Project';
                $brief = $body;
            }
            if (mb_strlen($brief) < 10) {
                return 'Brief is too short. Use: /project Project Name | Describe goals and features.';
            }
            $project = $this->orchestrator->createProjectFromBrief($director, $name, $brief, 'normal', 'laravel-livewire-tailwind');

            return "Project {$project->code} ({$project->name}) created and submitted to @ceo.\nRun /report anytime for live PM status.";
        }

        if ($taggedSlugs !== []) {
            $agents = Agent::query()->whereIn('slug', $taggedSlugs)->get();
            $project = Project::query()->latest()->first();
            $autoLlm = (bool) CompanySetting::getValue('telegram_auto_dispatch_llm', false);
            $replies = [];

            foreach ($agents as $agent) {
                $this->orchestrator->sendMessage(
                    senderType: 'user',
                    senderUser: $director,
                    senderAgent: null,
                    recipientType: 'agent',
                    recipientAgent: $agent,
                    eventType: 'telegram_directive',
                    payload: ['text' => $text, 'source' => 'telegram'],
                    project: $project,
                    priority: 'normal',
                );

                if ($agent->slug === 'ui-ux-designer' && preg_match('/sketch|sketsa|wireframe|design board/i', $text)) {
                    $sketch = $this->activity->createDesignSketch($project, null, $text, null, $director);
                    $replies[] = "{$agent->name}: drafted Design Board sketch v{$sketch->version} ({$sketch->title}).";
                    continue;
                }

                if ($autoLlm) {
                    $res = $this->gateway->invoke($agent, $text, $project);
                    $replies[] = $res['ok']
                        ? "{$agent->name} ({$res['model']}): ".mb_substr((string) $res['content'], 0, 500)
                        : "{$agent->name} error: {$res['error']}";
                    if ($res['ok'] && in_array($agent->slug, ['backend-developer', 'database-engineer'], true)) {
                        $this->activity->sendToServerRoom($agent, 'Saving output to Server Room', $project, 45);
                    }
                } else {
                    $replies[] = "{$agent->name}: command queued on message bus.";
                }
            }

            return implode("\n\n", $replies);
        }

        if ($director && mb_strlen($text) >= 15) {
            $name = mb_substr(strtok($text, "\n") ?: $text, 0, 60);
            $project = $this->orchestrator->createProjectFromBrief($director, $name, $text, 'normal', 'laravel-livewire-tailwind');

            return "Brief received as project {$project->code} ({$project->name}) and routed to @ceo.\nTip: tag agents anytime with @pm, @uiux, @backend, @reviewer, etc.";
        }

        return 'Unrecognized message. Send /help to see commands and @agent tags.';
    }
}

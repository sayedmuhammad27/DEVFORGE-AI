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
        'crm' => 'customer-relations-manager',
        'admin' => 'customer-relations-manager',
        'cs' => 'customer-relations-manager',
        'resepsionis' => 'customer-relations-manager',
        'customer' => 'customer-relations-manager',
        'frontoffice' => 'customer-relations-manager',
        'customer-relations-manager' => 'customer-relations-manager',
        'ceo' => 'ceo',
        'pm' => 'project-manager',
        'manager' => 'project-manager',
        'manajer' => 'project-manager',
        'project-manager' => 'project-manager',
        'ba' => 'business-analyst',
        'analyst' => 'business-analyst',
        'analis' => 'business-analyst',
        'business-analyst' => 'business-analyst',
        'architect' => 'system-architect',
        'arch' => 'system-architect',
        'arsitek' => 'system-architect',
        'system-architect' => 'system-architect',
        'uiux' => 'ui-ux-designer',
        'ui' => 'ui-ux-designer',
        'ux' => 'ui-ux-designer',
        'designer' => 'ui-ux-designer',
        'desain' => 'ui-ux-designer',
        'desainer' => 'ui-ux-designer',
        'ui-ux-designer' => 'ui-ux-designer',
        'frontend' => 'frontend-developer',
        'fe' => 'frontend-developer',
        'tampilan' => 'frontend-developer',
        'frontend-developer' => 'frontend-developer',
        'backend' => 'backend-developer',
        'be' => 'backend-developer',
        'server' => 'backend-developer',
        'backend-developer' => 'backend-developer',
        'database' => 'database-engineer',
        'db' => 'database-engineer',
        'basisdata' => 'database-engineer',
        'database-engineer' => 'database-engineer',
        'qa' => 'qa-engineer',
        'tester' => 'qa-engineer',
        'penguji' => 'qa-engineer',
        'qa-engineer' => 'qa-engineer',
        'security' => 'security-engineer',
        'sec' => 'security-engineer',
        'keamanan' => 'security-engineer',
        'security-engineer' => 'security-engineer',
        'reviewer' => 'code-reviewer',
        'review' => 'code-reviewer',
        'peninjau' => 'code-reviewer',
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
        private readonly TelegramMessenger $messenger,
        private readonly AutonomousWorkflowService $workflow,
        private readonly CrmService $crm,
    ) {}

    public function detectLanguage(string $text): string
    {
        $lower = strtolower($text);
        if (preg_match('/^\/(bantuan|mulai|laporan|rapat|selesairapat|akhiri|proyek|projek|aktif|kerja|lanjut|templat)\b/', $lower)) {
            return 'id';
        }
        if (preg_match('/\b(buat|bikin|sketsa|desain|rapat|bantuan|laporan|proyek|projek|tolong|bisa|saya|kamu|anda|cek|revisi|perbaiki|tambah|hapus|mulai|akhiri|selesai|kirim|ubah|siapa|apa|kenapa|bagaimana|untuk|dengan|yang|dari|tidak|jangan|belum|sudah|dan|atau|sekarang|halo|hai|pagi|siang|malam|semua|peninjau|keamanan|manajer|analis|arsitek|penguji|tampilan|basisdata|setuju|tolak|lanjut|ngapain|progres|aktif|kerja)\b/', $lower)) {
            return 'id';
        }

        return 'en';
    }

    /** @return array<int, string> */
    public function parseTaggedSlugs(string $text): array
    {
        if (! preg_match_all('/@([a-zA-Z0-9_-]+)/', $text, $matches)) {
            return [];
        }

        $slugs = [];
        foreach ($matches[1] as $raw) {
            $key = strtolower($raw);
            if ($key === 'all' || $key === 'semua') {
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
        $customerName = trim((string) (data_get($msg, 'from.first_name', '').' '.data_get($msg, 'from.last_name', ''))) ?: 'Customer';
        $text = trim((string) $msg['text']);
        $taggedSlugs = $this->parseTaggedSlugs($text);

        if (! $this->isAuthorizedUser($fromUserId)) {
            $reply = "Akses ditolak. Daftarkan ID numerik Telegram Anda di Settings DEVFORGE AI.\nAccess denied. Register your numeric Telegram user ID in DEVFORGE AI Settings.";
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
        if ($chatId !== '') {
            CompanySetting::setValue('telegram_director_chat_id', $chatId, 'integrations', 'string', 'Last authorized Telegram chat ID for proactive autonomous notifications.');
        }

        $project = null;
        $reply = $this->processCommand($text, $taggedSlugs, $director, $chatId, $customerName, $project);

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
        return $this->messenger->send($chatId, $text);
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
    private function processCommand(string $text, array $taggedSlugs, ?User $director, string $chatId, string $customerName, ?Project &$project): string
    {
        $lower = strtolower($text);
        $lang = $this->detectLanguage($text);
        $isId = $lang === 'id';

        if (in_array($lower, ['/reset', '/newchat', '/percakapanbaru'], true)) {
            $this->crm->startNewConversation('telegram', $chatId, $customerName, $director, $lang);

            return $isId
                ? 'Percakapan CRM baru dimulai. Halo! Silakan ceritakan kebutuhan atau proyek yang ingin Anda diskusikan dengan bahasa biasa.'
                : 'Started a fresh CRM conversation. Hi! Tell me what project or question you would like to discuss in plain language.';
        }

        if (in_array($lower, ['/start', '/help', '/bantuan', '/mulai'], true)) {
            return implode("\n", [
                'DEVFORGE AI Front Office (CRM) Ready (ID / EN | Full Auto).',
                '',
                'Bicara langsung seperti chat dengan admin perusahaan (tanpa perlu slash command):',
                'CRM memahami kebutuhan Anda secara bertahap, menyusun Project Brief, lalu meneruskannya ke CEO -> PM -> tim spesialis.',
                '',
                'Bahasa Indonesia:',
                '- /template (template brief lengkap 12+ agent)',
                '- /proyek Nama | Brief lengkap (langsung kirim ke CEO)',
                '- /aktif atau /kerja (status live tiap agent)',
                '- /lanjut atau /auto (jalankan/ulangi langkah berikutnya)',
                '- /laporan atau /status (laporan PM dari database asli)',
                '- /rapat @pm @backend Topik | /selesairapat',
                '- /reset (mulai percakapan CRM baru)',
                '',
                'English:',
                '- Just chat naturally with our CRM agent, or use /project, /template, /active, /continue, /report, /meeting, /endmeeting, /reset.',
                '',
                'Tags (ID/EN): @crm/@admin/@cs @ceo @pm/@manajer @ba/@analis @architect/@arsitek @uiux/@desainer @frontend/@tampilan @backend/@server @database/@db/@basisdata @qa/@penguji @security/@keamanan @reviewer/@peninjau @devops @all/@semua',
            ]);
        }

        if (in_array($lower, ['/template', '/templat'], true)) {
            return $this->workflow->briefTemplate($lang);
        }

        if (in_array($lower, ['/aktif', '/kerja', '/active', '/working'], true)) {
            return $this->workflow->activeWorkReport($lang);
        }

        if (in_array($lower, ['/lanjut', '/auto', '/next', '/continue'], true)) {
            $project = Project::query()->whereNotIn('status', ['delivered', 'archived'])->latest('updated_at')->first();
            if (! $project) {
                return $isId
                    ? 'Belum ada proyek aktif. Kirim /template untuk menyusun brief baru.'
                    : 'No active project found. Send /template to prepare a new brief.';
            }
            $project->forceFill(['auto_mode' => true, 'telegram_chat_id' => $chatId])->save();

            return $this->workflow->advanceProject($project, $chatId, 1, $lang, true)['message'];
        }

        if (in_array($lower, ['/status', '/report', '/laporan'], true)) {
            $project = Project::query()->whereNotIn('status', ['delivered', 'archived'])->latest('updated_at')->first()
                ?? Project::query()->latest('updated_at')->first();

            return $this->activity->generateProjectReport($project, $lang);
        }

        if (preg_match('/^\/(endmeeting|selesairapat|akhiri)\b/', $lower)) {
            $ended = $this->activity->endMeeting(null, $director);

            if ($ended) {
                return $isId
                    ? "Rapat selesai: {$ended->title}. Semua agent kembali ke mejanya."
                    : "Meeting ended: {$ended->title}. Agents returned to desks.";
            }

            return $isId ? 'Tidak ada rapat yang sedang aktif.' : 'No active meeting running.';
        }

        if (preg_match('/^\/(meeting|rapat)\b/', $lower)) {
            $topic = trim(preg_replace('/^\/(meeting|rapat)\b/i', '', $text) ?? '');
            $topicClean = trim(preg_replace('/@[a-zA-Z0-9_-]+/', '', $topic) ?? '') ?: ($isId ? 'Rapat Tim' : 'Team Sync');
            $participants = $taggedSlugs !== [] ? $taggedSlugs : ['ceo', 'project-manager', 'backend-developer', 'ui-ux-designer'];
            $project = Project::query()->latest()->first();
            $meeting = $this->activity->startMeeting($participants, $topicClean, $topic, $project, $director);

            return $isId
                ? "Rapat dimulai: {$meeting->title}\nPeserta berkumpul: ".implode(', ', $meeting->participant_slugs)
                : "Meeting started: {$meeting->title}\nParticipants gathered: ".implode(', ', $meeting->participant_slugs);
        }

        if (preg_match('/^\/(project|proyek|projek)\b/', $lower)) {
            if (! $director) {
                return $isId
                    ? 'Akun Human Director belum aktif. Selesaikan /setup terlebih dahulu.'
                    : 'No active Human Director account exists yet. Complete /setup first.';
            }
            $body = trim(preg_replace('/^\/(project|proyek|projek)\b/i', '', $text) ?? '');
            if (str_contains($body, '|')) {
                [$name, $brief] = array_map('trim', explode('|', $body, 2));
                $name = trim(strtok($name, "\n") ?: $name);
            } else {
                $name = mb_substr(trim(strtok($body, "\n") ?: $body), 0, 60) ?: ($isId ? 'Proyek Telegram' : 'Telegram Project');
                $brief = $body;
            }
            if (mb_strlen($brief) < 10) {
                return $isId
                    ? 'Brief terlalu singkat. Format: /proyek Nama Proyek | Jelaskan tujuan dan fitur. Kirim /template untuk format lengkap.'
                    : 'Brief is too short. Use: /project Project Name | Describe goals and features. Send /template for full format.';
            }
            $project = $this->orchestrator->createProjectFromBrief($director, $name, $brief, 'normal', 'laravel-livewire-tailwind');
            $project->forceFill(['auto_mode' => true, 'telegram_chat_id' => $chatId])->save();
            $this->crm->recordExternalProject('telegram', $chatId, $project, $brief, $director, $lang);

            if ((bool) CompanySetting::getValue('telegram_auto_dispatch_llm', false)) {
                return $this->workflow->startAutonomousProject($project, $chatId, $lang)['message'];
            }

            return $isId
                ? "Proyek {$project->code} ({$project->name}) dibuat dan diteruskan ke @ceo.\nKirim /laporan kapan saja untuk status PM terbaru."
                : "Project {$project->code} ({$project->name}) created and submitted to @ceo.\nRun /report anytime for live PM status.";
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
                    payload: ['text' => $text, 'source' => 'telegram', 'language' => $lang],
                    project: $project,
                    priority: 'normal',
                );

                if ($agent->slug === 'ui-ux-designer' && preg_match('/sketch|sketsa|wireframe|design board|papan desain|rancang|desain awal/i', $text)) {
                    $sketch = $this->activity->createDesignSketch($project, null, $text, null, $director, $autoLlm);
                    $replies[] = $isId
                        ? "{$agent->name}: sketsa Design Board v{$sketch->version} dibuat ({$sketch->title}, mode: {$sketch->source_mode})."
                        : "{$agent->name}: drafted Design Board sketch v{$sketch->version} ({$sketch->title}, mode: {$sketch->source_mode}).";
                    continue;
                }

                if ($autoLlm) {
                    $langHint = $isId
                        ? "\n\n[Balas langsung dalam Bahasa Indonesia yang jelas dan jujur.]"
                        : "\n\n[Respond directly and honestly in English.]";
                    $res = $this->gateway->invoke($agent, $text.$langHint, $project);
                    $replies[] = $res['ok']
                        ? "{$agent->name} ({$res['model']}): ".mb_substr((string) $res['content'], 0, 500)
                        : "{$agent->name} error: {$res['error']}";
                    if ($res['ok'] && in_array($agent->slug, ['backend-developer', 'database-engineer'], true)) {
                        $this->activity->sendToServerRoom($agent, $isId ? 'Menyimpan output ke Ruang Server' : 'Saving output to Server Room', $project, 45);
                    }
                } else {
                    $replies[] = $isId
                        ? "{$agent->name}: perintah masuk antrean message bus."
                        : "{$agent->name}: command queued on message bus.";
                }
            }

            return implode("\n\n", $replies);
        }

        // Route ALL natural human messages through the AI Customer Relations Manager (CRM) with persistent conversation context!
        if ($director && ! str_starts_with($text, '/')) {
            $crmRes = $this->crm->handleCustomerMessage('telegram', $chatId, $text, $customerName, $director, $lang);
            $project = $crmRes['project'];

            return $crmRes['reply'];
        }

        return $isId
            ? 'Perintah tidak dikenali. Kirim /bantuan atau langsung chat dengan bahasa biasa kepada CRM kami.'
            : 'Command not recognized. Send /help or just chat naturally with our CRM agent.';
    }
}

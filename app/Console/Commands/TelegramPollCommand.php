<?php

namespace App\Console\Commands;

use App\Models\Approval;
use App\Models\CompanySetting;
use App\Models\Project;
use App\Services\AutonomousWorkflowService;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TelegramPollCommand extends Command
{
    protected $signature = 'telegram:poll {--once : Process one batch and exit} {--no-auto : Disable automatic project stepping between polls}';

    protected $description = 'Poll Telegram Bot API getUpdates locally and automatically advance active full-auto projects';

    public function handle(TelegramService $telegram, AutonomousWorkflowService $workflow): int
    {
        $token = CompanySetting::getSecret('telegram_bot_token');
        if (! $token) {
            $this->error('Telegram bot token is not set. Save it in Settings first.');

            return self::FAILURE;
        }

        $offset = 0;
        $lastTickAt = 0;
        $backoff = [];
        $this->info('Polling Telegram updates (full-auto stepping enabled)... Press Ctrl+C to stop.');

        do {
            try {
                $response = Http::connectTimeout(8)->timeout(15)->get("https://api.telegram.org/bot{$token}/getUpdates", [
                    'offset' => $offset,
                    'timeout' => $this->option('once') ? 1 : 4,
                ]);
            } catch (\Throwable $e) {
                $safeMsg = str_replace($token, '[REDACTED]', $e->getMessage());
                $this->warn('Telegram network glitch (retrying in 4s): '.mb_substr($safeMsg, 0, 180));
                if ($this->option('once')) {
                    return self::FAILURE;
                }
                sleep(4);
                continue;
            }

            if ($response->failed()) {
                $this->error('Telegram API error HTTP '.$response->status());
                if ($this->option('once')) {
                    return self::FAILURE;
                }
                sleep(3);
                continue;
            }

            foreach ((array) data_get($response->json(), 'result', []) as $update) {
                $updateId = (int) ($update['update_id'] ?? 0);
                $offset = max($offset, $updateId + 1);
                try {
                    $result = $telegram->handleIncomingUpdate($update, true);
                    $this->line("[{$updateId}] {$result['status']}");
                } catch (\Throwable $e) {
                    $safeMsg = str_replace($token, '[REDACTED]', $e->getMessage());
                    $this->error("[{$updateId}] Handler error: ".mb_substr($safeMsg, 0, 180));
                }
            }

            if (! $this->option('no-auto') && ! $this->option('once') && (time() - $lastTickAt) >= 4) {
                $lastTickAt = time();
                $hasPendingApproval = Approval::query()
                    ->where('status', 'pending')
                    ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
                    ->exists();

                if (! $hasPendingApproval) {
                    $project = Project::query()
                        ->where('auto_mode', true)
                        ->where('awaiting_director_input', false)
                        ->whereNotIn('status', ['delivered', 'archived', 'blocked'])
                        ->latest('updated_at')
                        ->get()
                        ->first(fn (Project $p): bool => ($backoff[$p->id] ?? 0) <= time());

                    if ($project) {
                        $this->line("[auto] Advancing {$project->code}...");
                        $step = $workflow->advanceProject($project, $project->telegram_chat_id, 1, 'id');
                        $this->line("[auto] {$project->code} => {$step['status']}");
                        if (! $step['ok'] || in_array($step['status'], ['error', 'waiting', 'idle', 'blocked'], true)) {
                            $backoff[$project->id] = time() + 60;
                        }
                    }
                }
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }
}

<?php

namespace App\Console\Commands;

use App\Models\CompanySetting;
use App\Services\TelegramService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;

class TelegramPollCommand extends Command
{
    protected $signature = 'telegram:poll {--once : Process one batch and exit}';

    protected $description = 'Poll Telegram Bot API getUpdates locally without requiring public HTTPS webhooks';

    public function handle(TelegramService $telegram): int
    {
        $token = CompanySetting::getSecret('telegram_bot_token');
        if (! $token) {
            $this->error('Telegram bot token is not set. Save it in Settings first.');

            return self::FAILURE;
        }

        $offset = 0;
        $this->info('Polling Telegram updates... Press Ctrl+C to stop.');

        do {
            $response = Http::timeout(35)->get("https://api.telegram.org/bot{$token}/getUpdates", [
                'offset' => $offset,
                'timeout' => $this->option('once') ? 1 : 25,
            ]);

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
                $result = $telegram->handleIncomingUpdate($update, true);
                $this->line("[{$updateId}] {$result['status']}");
            }
        } while (! $this->option('once'));

        return self::SUCCESS;
    }
}
